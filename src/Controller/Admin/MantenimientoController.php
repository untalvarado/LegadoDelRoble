<?php

namespace App\Controller\Admin;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class MantenimientoController extends AbstractController
{
    public function __construct(
        private readonly KernelInterface $kernel,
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

        if ($this->appCache->clear()) {
            $detalles[] = 'caché de aplicación';
        }

        $fs = new Filesystem();
        $twigCacheDir = $this->kernel->getCacheDir() . '/twig';
        if ($fs->exists($twigCacheDir)) {
            $fs->remove($twigCacheDir);
            $detalles[] = 'plantillas Twig';
        }

        $poolsDir = $this->kernel->getCacheDir() . '/pools';
        if ($fs->exists($poolsDir)) {
            $fs->remove($poolsDir);
            $detalles[] = 'pools temporales';
        }

        if (\function_exists('opcache_reset') && @opcache_reset()) {
            $detalles[] = 'OPcache PHP';
        }

        $this->addFlash(
            'success',
            sprintf('Caché limpiado correctamente (%s).', $detalles !== [] ? implode(', ', $detalles) : 'sin elementos pendientes')
        );

        return $this->redirectToRoute('admin');
    }
}
