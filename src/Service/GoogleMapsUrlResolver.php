<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class GoogleMapsUrlResolver
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    /**
     * Acepta coordenadas directas ("5.6365, -73.5234"), URLs completas o URLs acortadas de Google Maps.
     *
     * @return array{lat: float, lng: float, resolved_url: string}|null
     */
    public function resolve(string $input): ?array
    {
        $input = $this->normalizarSignos(trim($input));
        if ($input === '') {
            return null;
        }

        // 1. Coordenadas directas: "5.5353, -73.3678"
        if (preg_match('/^\s*(-?\d{1,2}\.\d+)\s*[,;\s]\s*(-?\d{1,3}\.\d+)\s*$/', $input, $m)) {
            $lat = (float) $m[1];
            $lng = (float) $m[2];
            if ($this->isValidCoord($lat, $lng)) {
                return ['lat' => round($lat, 7), 'lng' => round($lng, 7), 'resolved_url' => $input];
            }
        }

        // 2. Intentar extraer directo si ya es URL larga (incluso dentro de continue=/q=/url=)
        $direct = $this->extractFromUrlOrParams($input);
        if ($direct !== null) {
            return [...$direct, 'resolved_url' => $input];
        }

        // 3. Seguir redirecciones salto a salto (max_redirects = 0) para capturar la URL exacta antes de páginas genéricas
        if (preg_match('#^https?://#i', $input)) {
            $currentUrl = $input;

            for ($hop = 0; $hop < 8; ++$hop) {
                try {
                    $response = $this->httpClient->request('GET', $currentUrl, [
                        'max_redirects' => 0,
                        'timeout' => 12,
                        'headers' => [
                            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
                            'Accept-Language' => 'es-CO,es;q=0.9',
                        ],
                    ]);

                    $status = $response->getStatusCode();
                    $headers = $response->getHeaders(false);
                    $location = $headers['location'][0] ?? null;

                    if ($status >= 300 && $status < 400 && $location !== null) {
                        $nextUrl = $this->resolveRelativeUrl($currentUrl, $location);
                        $fromLoc = $this->extractFromUrlOrParams($nextUrl);
                        if ($fromLoc !== null) {
                            return [...$fromLoc, 'resolved_url' => $nextUrl];
                        }

                        // Si Google redirige a consent.google.com/m?continue=..., saltar directo al destino real
                        $continueUrl = $this->extraerParametroDestino($nextUrl);
                        if ($continueUrl !== null && $continueUrl !== $nextUrl) {
                            $fromContinue = $this->extractFromUrlOrParams($continueUrl);
                            if ($fromContinue !== null) {
                                return [...$fromContinue, 'resolved_url' => $continueUrl];
                            }
                            $currentUrl = $continueUrl;
                            continue;
                        }

                        $currentUrl = $nextUrl;
                        continue;
                    }

                    // Sin más redirecciones: revisar URL actual y luego metadatos confiables del HTML
                    $fromUrl = $this->extractFromUrlOrParams($currentUrl);
                    if ($fromUrl !== null) {
                        return [...$fromUrl, 'resolved_url' => $currentUrl];
                    }

                    $body = $response->getContent(false);
                    $fromBody = $this->extractFromHtml($body);
                    if ($fromBody !== null) {
                        return [...$fromBody, 'resolved_url' => $currentUrl];
                    }

                    break;
                } catch (\Throwable) {
                    break;
                }
            }
        }

        return null;
    }

    private function normalizarSignos(string $text): string
    {
        // Convertir signo menos Unicode (U+2212 / U+2013) a guión ASCII estándar
        return str_replace(["\u{2212}", "\u{2013}", '−'], '-', $text);
    }

    private function multiDecode(string $text): string
    {
        $decoded = $text;
        for ($i = 0; $i < 3; ++$i) {
            $next = urldecode($decoded);
            if ($next === $decoded) {
                break;
            }
            $decoded = $next;
        }

        return $this->normalizarSignos($decoded);
    }

    private function extraerParametroDestino(string $url): ?string
    {
        $query = parse_url($url, PHP_URL_QUERY);
        if (!is_string($query) || $query === '') {
            return null;
        }

        parse_str($query, $params);
        foreach (['continue', 'url', 'q', 'link'] as $key) {
            if (!empty($params[$key]) && is_string($params[$key]) && preg_match('#^https?://#i', $params[$key])) {
                return $params[$key];
            }
        }

        return null;
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    private function extractFromUrlOrParams(string $url): ?array
    {
        $nested = $this->extraerParametroDestino($url);
        if ($nested !== null && $nested !== $url) {
            $fromNested = $this->extractFromString($nested);
            if ($fromNested !== null) {
                return $fromNested;
            }
        }

        return $this->extractFromString($url);
    }

    private function resolveRelativeUrl(string $baseUrl, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $parts = parse_url($baseUrl);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';

        if (str_starts_with($location, '//')) {
            return $scheme . ':' . $location;
        }

        return $scheme . '://' . $host . '/' . ltrim($location, '/');
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    private function extractFromString(string $text): ?array
    {
        $decoded = $this->multiDecode($text);

        // Prioridad 1: pin exacto !3dLAT!4dLNG (más preciso que el centro @lat,lng de la cámara)
        if (preg_match('/!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/', $decoded, $m)) {
            $lat = (float) $m[1];
            $lng = (float) $m[2];
            if ($this->isValidCoord($lat, $lng)) {
                return ['lat' => round($lat, 7), 'lng' => round($lng, 7)];
            }
        }

        // Prioridad 2: ?q=LAT,LNG, /place/LAT,LNG, /search/LAT,LNG o @LAT,LNG
        $patterns = [
            '/[?&](?:q|ll|query)=(-?\d{1,2}\.\d+)[,\s\+]+(-?\d{1,3}\.\d+)/',
            '#/place/(-?\d{1,2}\.\d+)[,\s\+]+(-?\d{1,3}\.\d+)#',
            '#/search/(-?\d{1,2}\.\d+)[,\s\+]+(-?\d{1,3}\.\d+)#',
            '/@(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $decoded, $m)) {
                $lat = (float) $m[1];
                $lng = (float) $m[2];
                if ($this->isValidCoord($lat, $lng)) {
                    return ['lat' => round($lat, 7), 'lng' => round($lng, 7)];
                }
            }
        }

        // Prioridad 3: formato DMS en URL (/place/5°32'12.3"N+73°22'04.5"W)
        if (preg_match('/(\d{1,2})°(\d{1,2})\'([\d\.]+)"([NS])[+\s,]+(\d{1,3})°(\d{1,2})\'([\d\.]+)"([EW])/', $decoded, $m)) {
            $lat = ((float) $m[1]) + ((float) $m[2] / 60) + ((float) $m[3] / 3600);
            if ($m[4] === 'S') {
                $lat *= -1;
            }
            $lng = ((float) $m[5]) + ((float) $m[6] / 60) + ((float) $m[7] / 3600);
            if ($m[8] === 'W') {
                $lng *= -1;
            }
            if ($this->isValidCoord($lat, $lng)) {
                return ['lat' => round($lat, 7), 'lng' => round($lng, 7)];
            }
        }

        return null;
    }

    /**
     * Extrae únicamente coordenadas explícitas del destino en el HTML (canonical, og:url, markers, !3d!4d).
     * NO usa "center=" genérico porque Google rellena center= con la geolocalización IP del servidor (ej. EE. UU. en Hostinger).
     *
     * @return array{lat: float, lng: float}|null
     */
    private function extractFromHtml(string $html): ?array
    {
        // 1. Meta canonical / og:url / refresh con la URL real del lugar
        $metaPatterns = [
            '/<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']+)["\']/i',
            '/<meta[^>]+property=["\']og:url["\'][^>]+content=["\']([^"\']+)["\']/i',
            '/<meta[^>]+http-equiv=["\']refresh["\'][^>]+content=["\'][^"\']*url=([^"\']+)["\']/i',
        ];

        foreach ($metaPatterns as $pattern) {
            if (preg_match($pattern, $html, $m)) {
                $candidateUrl = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $coords = $this->extractFromUrlOrParams($candidateUrl);
                if ($coords !== null) {
                    return $coords;
                }
            }
        }

        // 2. Pin exacto !3dLAT!4dLNG dentro del payload del lugar
        $decoded = $this->multiDecode(html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (preg_match('/!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/', $decoded, $m)) {
            $lat = (float) $m[1];
            $lng = (float) $m[2];
            if ($this->isValidCoord($lat, $lng)) {
                return ['lat' => round($lat, 7), 'lng' => round($lng, 7)];
            }
        }

        // 3. Parámetro markers=LAT,LNG de staticmap (marca el pin real, no la cámara/IP)
        if (preg_match('/markers=(?:[^&"\']*%7C|\|)*(-?\d{1,2}\.\d+)(?:%2C|,)(-?\d{1,3}\.\d+)/i', $decoded, $m)) {
            $lat = (float) $m[1];
            $lng = (float) $m[2];
            if ($this->isValidCoord($lat, $lng)) {
                return ['lat' => round($lat, 7), 'lng' => round($lng, 7)];
            }
        }

        // 4. URLs explícitas /maps/search/LAT,LNG o /maps/place/LAT,LNG dentro del HTML
        if (preg_match('#maps/(?:search|place)/(-?\d{1,2}\.\d+)[,\s\+]+(-?\d{1,3}\.\d+)#', $decoded, $m)) {
            $lat = (float) $m[1];
            $lng = (float) $m[2];
            if ($this->isValidCoord($lat, $lng)) {
                return ['lat' => round($lat, 7), 'lng' => round($lng, 7)];
            }
        }

        return null;
    }

    private function isValidCoord(float $lat, float $lng): bool
    {
        return $lat >= -90.0 && $lat <= 90.0 && $lng >= -180.0 && $lng <= 180.0 && !($lat === 0.0 && $lng === 0.0);
    }
}
