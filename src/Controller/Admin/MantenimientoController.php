<?php

namespace App\Controller\Admin;

use App\Service\GoogleMapsUrlResolver;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class MantenimientoController extends AbstractController
{
    public function __construct(
        private readonly KernelInterface $kernel,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(service: 'cache.app')]
        private readonly CacheItemPoolInterface $appCache,
    ) {
    }

    #[Route('/admin/mantenimiento/limpiar-cache', name: 'admin_limpiar_cache', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function limpiarCache(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('limpiar_cache', (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token de seguridad inválido. Intenta nuevamente.');

            return $this->redirectToRoute('admin');
        }

        $detalles = [];
        $errorEsquema = null;

        // 0. Sincronizar esquema BD en modo seguro (saveMode=true: solo agrega tablas/columnas faltantes, nunca borra datos)
        try {
            $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
            if ($metadata !== []) {
                $schemaTool = new SchemaTool($this->entityManager);
                $sqlPendientes = $schemaTool->getUpdateSchemaSql($metadata, true);
                if ($sqlPendientes !== []) {
                    $schemaTool->updateSchema($metadata, true);
                    $detalles[] = sprintf('BD sincronizada (%d cambio%s)', count($sqlPendientes), count($sqlPendientes) === 1 ? '' : 's');
                } else {
                    $detalles[] = 'BD al día';
                }
            }
        } catch (\Throwable $e) {
            $errorEsquema = $e->getMessage();
        }

        // 1. Limpiar pool de caché de la aplicación
        if ($this->appCache->clear()) {
            $detalles[] = 'caché de aplicación';
        }

        // 2. Purgar plantillas compiladas de Twig (seguro durante una petición HTTP)
        $twigCacheDir = $this->kernel->getCacheDir() . '/twig';
        $fs = new Filesystem();
        if ($fs->exists($twigCacheDir)) {
            $fs->remove($twigCacheDir);
            $detalles[] = 'plantillas Twig';
        }

        // 3. Limpiar caché de metadatos/consultas Doctrine si existe en disco
        $poolsDir = $this->kernel->getCacheDir() . '/pools';
        if ($fs->exists($poolsDir)) {
            $fs->remove($poolsDir);
            $detalles[] = 'pools temporales';
        }

        // 4. Reiniciar OPcache si está activo en PHP (Hostinger)
        if (\function_exists('opcache_reset') && @opcache_reset()) {
            $detalles[] = 'OPcache PHP';
        }

        $this->addFlash(
            'success',
            sprintf('Mantenimiento completado (%s).', $detalles !== [] ? implode(', ', $detalles) : 'sin elementos pendientes')
        );

        if ($errorEsquema !== null) {
            $this->addFlash('warning', 'La caché se limpió, pero no se pudo verificar el esquema de BD: ' . $errorEsquema);
        }

        return $this->redirectToRoute('admin');
    }

    #[Route('/admin/api/resolver-mapa', name: 'admin_api_resolver_mapa', methods: ['POST'])]
    #[IsGranted('ROLE_GESTOR_CAMPO')]
    public function resolverMapa(Request $request, GoogleMapsUrlResolver $resolver): JsonResponse
    {
        $payload = json_decode((string) $request->getContent(), true);
        $entrada = is_array($payload) ? trim((string) ($payload['entrada'] ?? '')) : trim((string) $request->request->get('entrada', ''));

        if ($entrada === '') {
            return $this->json(['ok' => false, 'mensaje' => 'Pega un enlace de Google Maps o coordenadas (lat, lng).'], 400);
        }

        $coords = $resolver->resolve($entrada);
        if ($coords === null) {
            return $this->json([
                'ok' => false,
                'mensaje' => 'No se pudieron extraer coordenadas de ese enlace. Verifica que sea un enlace válido de Google Maps o escribe "latitud, longitud".',
            ], 422);
        }

        return $this->json([
            'ok' => true,
            'latitud' => $coords['lat'],
            'longitud' => $coords['lng'],
            'urlResuelta' => $coords['resolved_url'],
        ]);
    }
}
