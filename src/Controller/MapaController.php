<?php

namespace App\Controller;

use App\Entity\Siembra;
use App\Repository\FotoGaleriaRepository;
use App\Repository\SiembraRepository;
use App\Service\GoogleMapsUrlResolver;
use App\Service\ImageOptimizer;
use App\Service\NotificacionMailer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class MapaController extends AbstractController
{
    public const ESPECIES_FORMULARIO = [
        'Roble andino',
        'Suculentas',
        'Frutal',
        'Bosque mixto',
        'Otro',
    ];

    #[Route('/mapa', name: 'app_mapa')]
    public function index(SiembraRepository $siembraRepository): Response
    {
        $resumen = $siembraRepository->obtenerResumenImpacto();

        return $this->render('mapa/index.html.twig', [
            'resumen' => $resumen,
        ]);
    }

    #[Route('/mapa/registrar-siembra', name: 'app_mapa_registrar', methods: ['GET', 'POST'])]
    public function registrar(
        Request $request,
        GoogleMapsUrlResolver $mapsResolver,
        ImageOptimizer $imageOptimizer,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        NotificacionMailer $notificacionMailer,
        CacheItemPoolInterface $cache,
        #[Autowire('%kernel.project_dir%')]
        string $projectDir,
    ): Response {
        $errores = [];
        $enviado = false;
        $codigoDescuento = null;
        $resumenEnviado = null;

        $valores = [
            'reportado_por_nombre' => '',
            'reportado_por_email' => '',
            'nombre_lugar' => '',
            'municipio' => '',
            'url_google_maps' => '',
            'latitud' => '5.5352800',
            'longitud' => '-73.3677800',
            'ubicacion_confirmada' => '0',
            'fecha_siembra' => (new \DateTimeImmutable('today'))->format('Y-m-d'),
            'numero_plantas' => '1',
            'especie_opcion' => 'Roble andino',
            'especie_otra' => '',
            'descripcion' => '',
            'video_youtube' => '',
        ];

        if ($request->isMethod('POST')) {
            // 1. Honeypot anti-bot (si un bot rellena el campo oculto, descartar silenciosamente)
            if (trim((string) $request->request->get('sitio_web', '')) !== '') {
                return $this->render('mapa/registrar.html.twig', [
                    'especies' => self::ESPECIES_FORMULARIO,
                    'valores' => $valores,
                    'errores' => [],
                    'enviado' => true,
                    'codigo_descuento' => null,
                    'resumen_enviado' => null,
                    'form_ts' => time(),
                ]);
            }

            $valores = [
                'reportado_por_nombre' => trim((string) $request->request->get('reportado_por_nombre', '')),
                'reportado_por_email' => mb_strtolower(trim((string) $request->request->get('reportado_por_email', ''))),
                'nombre_lugar' => trim((string) $request->request->get('nombre_lugar', '')),
                'municipio' => trim((string) $request->request->get('municipio', '')),
                'url_google_maps' => trim((string) $request->request->get('url_google_maps', '')),
                'latitud' => trim((string) $request->request->get('latitud', '5.5352800')),
                'longitud' => trim((string) $request->request->get('longitud', '-73.3677800')),
                'ubicacion_confirmada' => (string) $request->request->get('ubicacion_confirmada', '0'),
                'fecha_siembra' => trim((string) $request->request->get('fecha_siembra', '')),
                'numero_plantas' => trim((string) $request->request->get('numero_plantas', '1')),
                'especie_opcion' => trim((string) $request->request->get('especie_opcion', 'Roble andino')),
                'especie_otra' => trim((string) $request->request->get('especie_otra', '')),
                'descripcion' => trim((string) $request->request->get('descripcion', '')),
                'video_youtube' => trim((string) $request->request->get('video_youtube', '')),
            ];

            // 2. Validar CSRF
            if (!$this->isCsrfTokenValid('registrar_siembra_publica', (string) $request->request->get('_token'))) {
                $errores[] = 'El formulario expiró por seguridad. Por favor envíalo nuevamente.';
            }

            // 3. Tiempo mínimo anti-bot (2 segundos)
            $formTs = (int) $request->request->get('form_ts', 0);
            if ($errores === [] && ($formTs <= 0 || (time() - $formTs) < 2)) {
                $errores[] = 'Por favor tómate un momento para verificar los datos antes de enviar.';
            }

            // 4. Límite de envíos por IP (máx. 5 por hora)
            $rateKey = 'rate_siembra_pub_' . sha1((string) ($request->getClientIp() ?? 'unknown'));
            $rateItem = $cache->getItem($rateKey);
            $intentos = $rateItem->isHit() ? (int) $rateItem->get() : 0;
            if ($errores === [] && $intentos >= 5) {
                $errores[] = 'Has alcanzado el límite de envíos por hora desde esta conexión. Intenta nuevamente más tarde.';
            }

            // 5. Validaciones de negocio
            if ($valores['reportado_por_nombre'] === '') {
                $errores[] = 'Por favor indícanos tu nombre para mostrarlo junto a tu árbol en el mapa.';
            }
            if ($valores['reportado_por_email'] === '' || !filter_var($valores['reportado_por_email'], FILTER_VALIDATE_EMAIL)) {
                $errores[] = 'Ingresa un correo electrónico válido para enviarte tu código del 10% de descuento.';
            }
            if ($valores['nombre_lugar'] === '') {
                $errores[] = 'El nombre del lugar donde se sembraron las plantas es obligatorio.';
            }

            $fechaSiembra = \DateTimeImmutable::createFromFormat('!Y-m-d', $valores['fecha_siembra']);
            if ($fechaSiembra === false) {
                $errores[] = 'Selecciona una fecha de siembra válida.';
            }

            $numeroPlantas = (int) $valores['numero_plantas'];
            if ($numeroPlantas < 1 || $numeroPlantas > 50000) {
                $errores[] = 'El número de plantas sembradas debe estar entre 1 y 50.000.';
            }

            $especieFinal = $valores['especie_opcion'] === 'Otro'
                ? $valores['especie_otra']
                : $valores['especie_opcion'];

            if (!in_array($valores['especie_opcion'], self::ESPECIES_FORMULARIO, true) || trim($especieFinal) === '') {
                $errores[] = 'Selecciona la especie principal (si eliges "Otro", especifica cuál).';
            }

            // 6. Resolver ubicación: enlace de Google Maps O pin/GPS confirmado en el mapa
            $lat = null;
            $lng = null;
            $urlGoogleMaps = $valores['url_google_maps'] !== '' ? $valores['url_google_maps'] : null;

            if ($valores['ubicacion_confirmada'] === '1' && is_numeric($valores['latitud']) && is_numeric($valores['longitud'])) {
                $latCand = (float) $valores['latitud'];
                $lngCand = (float) $valores['longitud'];
                if ($latCand >= -90 && $latCand <= 90 && $lngCand >= -180 && $lngCand <= 180 && !($latCand === 0.0 && $lngCand === 0.0)) {
                    $lat = $latCand;
                    $lng = $lngCand;
                }
            }

            if ($urlGoogleMaps !== null) {
                if (!$this->esEntradaUbicacionPermitida($urlGoogleMaps)) {
                    $errores[] = 'El enlace de ubicación debe ser un enlace válido de Google Maps (maps.app.goo.gl o google.com/maps) o coordenadas latitud, longitud.';
                } elseif ($lat === null || $lng === null) {
                    $resuelto = $mapsResolver->resolve($urlGoogleMaps);
                    if ($resuelto !== null) {
                        $lat = $resuelto['lat'];
                        $lng = $resuelto['lng'];
                        $valores['latitud'] = number_format($lat, 7, '.', '');
                        $valores['longitud'] = number_format($lng, 7, '.', '');
                        $valores['ubicacion_confirmada'] = '1';
                    }
                }
            }

            if ($lat === null || $lng === null) {
                $errores[] = 'Indica la ubicación de tus plantas pegando el enlace de Google Maps, usando el botón GPS o haciendo clic en el mapa interactivo.';
            }

            // 7. Validar video YouTube opcional
            $videoYoutube = null;
            if ($valores['video_youtube'] !== '') {
                if (preg_match('#^https?://(?:www\.)?(?:youtube\.com|youtu\.be)/[^\s]+$#i', $valores['video_youtube'])) {
                    $videoYoutube = $valores['video_youtube'];
                } else {
                    $errores[] = 'El enlace de video debe corresponder a YouTube (youtube.com o youtu.be).';
                }
            }

            // 8. Validar fotografía opcional (JPG/PNG/WebP hasta 8 MB, optimizada a WebP)
            $fotoSubida = $request->files->get('foto');
            $nombreArchivoImagen = null;
            if ($fotoSubida instanceof UploadedFile) {
                if (!$fotoSubida->isValid()) {
                    $errores[] = 'No se pudo cargar la fotografía. Verifica que no supere los 8 MB.';
                } elseif ($fotoSubida->getSize() > 8 * 1024 * 1024) {
                    $errores[] = 'La fotografía supera el límite de 8 MB.';
                } else {
                    $imgInfo = @getimagesize($fotoSubida->getPathname());
                    $mimeReal = $imgInfo['mime'] ?? '';
                    if ($imgInfo === false || !in_array($mimeReal, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                        $errores[] = 'El archivo de fotografía debe ser una imagen válida en formato JPG, PNG o WebP.';
                    }
                }
            }

            if ($errores === [] && $fechaSiembra !== false && $lat !== null && $lng !== null) {
                if ($fotoSubida instanceof UploadedFile && $fotoSubida->isValid()) {
                    $destDir = $projectDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'siembras';
                    $baseName = 'comunidad-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3));
                    $nombreArchivoImagen = $imageOptimizer->convertToWebp($fotoSubida->getPathname(), $destDir, $baseName, 1600, 82);
                }

                $codigoDescuento = $this->generarCodigoDescuento();

                $siembra = (new Siembra())
                    ->setNombreLugar($valores['nombre_lugar'])
                    ->setMunicipio($valores['municipio'] !== '' ? $valores['municipio'] : null)
                    ->setFechaSiembra($fechaSiembra)
                    ->setNumeroPlantas($numeroPlantas)
                    ->setEspeciePrincipal($especieFinal)
                    ->setUrlGoogleMapsOriginal($urlGoogleMaps)
                    ->setLatitud($lat)
                    ->setLongitud($lng)
                    ->setDescripcion($valores['descripcion'] !== '' ? $valores['descripcion'] : null)
                    ->setVideosYoutube($videoYoutube)
                    ->setImagenPrincipal($nombreArchivoImagen)
                    ->setReportadoPorNombre($valores['reportado_por_nombre'])
                    ->setReportadoPorEmail($valores['reportado_por_email'])
                    ->setCodigoDescuentoEnviado($codigoDescuento)
                    ->setPublicado(false) // Moderación obligatoria antes de aparecer en el mapa
                    ->setActualizadoEn(new \DateTimeImmutable());

                $violations = $validator->validate($siembra);
                if (count($violations) > 0) {
                    foreach ($violations as $v) {
                        $errores[] = $v->getMessage();
                    }
                } else {
                    $entityManager->persist($siembra);
                    $entityManager->flush();

                    $rateItem->set($intentos + 1);
                    $rateItem->expiresAfter(3600);
                    $cache->save($rateItem);

                    $notificacionMailer->notificarSiembraComunitaria($siembra);

                    $enviado = true;
                    $resumenEnviado = [
                        'lugar' => $siembra->getNombreLugar(),
                        'plantas' => $siembra->getNumeroPlantas(),
                        'especie' => $siembra->getEspeciePrincipal(),
                        'nombre' => $siembra->getReportadoPorNombre(),
                        'email' => $siembra->getReportadoPorEmail(),
                    ];
                }
            }
        }

        return $this->render('mapa/registrar.html.twig', [
            'especies' => self::ESPECIES_FORMULARIO,
            'valores' => $valores,
            'errores' => $errores,
            'enviado' => $enviado,
            'codigo_descuento' => $codigoDescuento,
            'resumen_enviado' => $resumenEnviado,
            'form_ts' => time(),
        ]);
    }

    #[Route('/mapa/resolver-ubicacion', name: 'app_mapa_resolver_ubicacion', methods: ['POST'])]
    public function resolverUbicacionPublica(
        Request $request,
        GoogleMapsUrlResolver $mapsResolver,
        CacheItemPoolInterface $cache,
    ): JsonResponse {
        $payload = json_decode((string) $request->getContent(), true);
        if (!is_array($payload)) {
            return $this->json(['ok' => false, 'error' => 'Solicitud inválida.'], 400);
        }

        if (!$this->isCsrfTokenValid('registrar_siembra_publica', (string) ($payload['_token'] ?? ''))) {
            return $this->json(['ok' => false, 'error' => 'Sesión expirada. Recarga la página.'], 403);
        }

        $rateKey = 'rate_maps_lookup_' . sha1((string) ($request->getClientIp() ?? 'unknown'));
        $rateItem = $cache->getItem($rateKey);
        $consultas = $rateItem->isHit() ? (int) $rateItem->get() : 0;
        if ($consultas >= 30) {
            return $this->json(['ok' => false, 'error' => 'Demasiadas consultas seguidas. Intenta en unos minutos.'], 429);
        }

        $input = trim((string) ($payload['url'] ?? ''));
        if ($input === '' || !$this->esEntradaUbicacionPermitida($input)) {
            return $this->json([
                'ok' => false,
                'error' => 'Pega un enlace válido de Google Maps (ej. https://maps.app.goo.gl/...) o coordenadas (ej. 5.5353, -73.3678).',
            ], 400);
        }

        $rateItem->set($consultas + 1);
        $rateItem->expiresAfter(3600);
        $cache->save($rateItem);

        $res = $mapsResolver->resolve($input);
        if ($res === null) {
            return $this->json([
                'ok' => false,
                'error' => 'No pudimos extraer las coordenadas automáticamente de ese enlace. Puedes ubicar el pin directamente en el mapa o usar el botón de GPS.',
            ], 422);
        }

        return $this->json([
            'ok' => true,
            'lat' => $res['lat'],
            'lng' => $res['lng'],
        ]);
    }

    #[Route('/mapa/siembra/{id}', name: 'app_mapa_detalle', requirements: ['id' => '\d+'])]
    public function detalle(Siembra $siembra, FotoGaleriaRepository $fotoRepository): Response
    {
        if (!$siembra->isPublicado() && !$this->isGranted('ROLE_GESTOR_CAMPO')) {
            throw $this->createNotFoundException('Esta jornada de siembra no está disponible.');
        }

        return $this->render('mapa/detalle.html.twig', [
            'siembra' => $siembra,
            'fotos_galeria' => $fotoRepository->findPublicadasPorSiembra($siembra),
        ]);
    }

    #[Route('/api/siembras', name: 'api_siembras', methods: ['GET'])]
    public function apiSiembras(SiembraRepository $siembraRepository): JsonResponse
    {
        $siembras = $siembraRepository->findPublicadas();
        $data = [];

        foreach ($siembras as $siembra) {
            $data[] = [
                'id' => $siembra->getId(),
                'nombreLugar' => $siembra->getNombreLugar(),
                'municipio' => $siembra->getMunicipio() ?: 'Boyacá',
                'fechaSiembra' => $siembra->getFechaSiembra()->format('Y-m-d'),
                'fechaLegible' => $siembra->getFechaSiembra()->format('d/m/Y'),
                'anio' => (int) $siembra->getFechaSiembra()->format('Y'),
                'numeroPlantas' => $siembra->getNumeroPlantas(),
                'especiePrincipal' => $siembra->getEspeciePrincipal(),
                'tipoPunto' => $siembra->getTipoPunto(),
                'tipoPuntoEtiqueta' => $siembra->getTipoPuntoEtiqueta(),
                'reportadoPor' => $siembra->getReportadoPorNombre(),
                'lat' => $siembra->getLatitudFloat(),
                'lng' => $siembra->getLongitudFloat(),
                'imagen' => $siembra->getImagenPublicPath() ? '/' . ltrim($siembra->getImagenPublicPath(), '/') : null,
                'tieneVideos' => count($siembra->getVideosYoutubeLista()) > 0,
                'detalleUrl' => $this->generateUrl('app_mapa_detalle', ['id' => $siembra->getId()]),
                'googleMapsUrl' => $siembra->getGoogleMapsNavUrl(),
            ];
        }

        return $this->json([
            'totalJornadas' => count($data),
            'siembras' => $data,
        ]);
    }

    private function esEntradaUbicacionPermitida(string $input): bool
    {
        // Permitir coordenadas directas "5.5353, -73.3678"
        if (preg_match('/^\s*(-?\d{1,2}\.\d+)\s*[,;\s]\s*(-?\d{1,3}\.\d+)\s*$/', $input)) {
            return true;
        }

        $parts = parse_url($input);
        if (!is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        return (bool) preg_match('/^(?:[a-z0-9-]+\.)*(?:google\.[a-z.]{2,6}|goo\.gl|g\.co)$/i', $host);
    }

    private function generarCodigoDescuento(): string
    {
        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $sufijo = '';
        for ($i = 0; $i < 4; ++$i) {
            $sufijo .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        }

        return 'ROBLE10-' . $sufijo;
    }
}
