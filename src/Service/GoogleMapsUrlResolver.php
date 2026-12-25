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
        $input = trim($input);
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

        // 2. Intentar extraer directo si ya es URL larga de Google Maps
        $direct = $this->extractFromString($input);
        if ($direct !== null) {
            return [...$direct, 'resolved_url' => $input];
        }

        // 3. Seguir redirecciones salto a salto (max_redirects = 0) para capturar la URL exacta antes de páginas genéricas
        if (preg_match('#^https?://#i', $input)) {
            $currentUrl = $input;

            for ($hop = 0; $hop < 6; ++$hop) {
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
                        $fromLoc = $this->extractFromString($nextUrl);
                        if ($fromLoc !== null) {
                            return [...$fromLoc, 'resolved_url' => $nextUrl];
                        }
                        $currentUrl = $nextUrl;
                        continue;
                    }

                    // Sin más redirecciones: revisar URL actual y luego HTML
                    $fromUrl = $this->extractFromString($currentUrl);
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
        $decoded = urldecode($text);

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
            '/[?&](?:q|ll|query|center)=(-?\d{1,2}\.\d+)[,\s\+]+(-?\d{1,3}\.\d+)/',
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
     * @return array{lat: float, lng: float}|null
     */
    private function extractFromHtml(string $html): ?array
    {
        $fromDirect = $this->extractFromString($html);
        if ($fromDirect !== null) {
            return $fromDirect;
        }

        if (preg_match('/center=(-?\d{1,2}\.\d+)(?:%2C|,)(-?\d{1,3}\.\d+)/i', $html, $m)) {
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
