<?php

namespace App\Controller;

use App\Repository\AlbumGaleriaRepository;
use App\Repository\ArticuloBlogRepository;
use App\Repository\ConfiguracionSitioRepository;
use App\Repository\PaginaRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class SeoController extends AbstractController
{
    #[Route('/sitemap.xml', name: 'app_sitemap', defaults: ['_format' => 'xml'], methods: ['GET'])]
    public function sitemap(
        ArticuloBlogRepository $articuloRepository,
        AlbumGaleriaRepository $albumRepository,
        PaginaRepository $paginaRepository,
    ): Response {
        $urls = [];

        $rutasBase = [
            ['route' => 'app_home', 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['route' => 'app_nosotros', 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['route' => 'app_blog', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['route' => 'app_galeria', 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['route' => 'app_contacto', 'changefreq' => 'monthly', 'priority' => '0.7'],
        ];

        foreach ($rutasBase as $r) {
            $urls[] = [
                'loc' => $this->generateUrl($r['route'], [], UrlGeneratorInterface::ABSOLUTE_URL),
                'lastmod' => null,
                'changefreq' => $r['changefreq'],
                'priority' => $r['priority'],
            ];
        }

        foreach ($articuloRepository->findPublicados() as $art) {
            $urls[] = [
                'loc' => $this->generateUrl('app_blog_detalle', ['slug' => $art->getSlug()], UrlGeneratorInterface::ABSOLUTE_URL),
                'lastmod' => $art->getActualizadoEn()->format('Y-m-d'),
                'changefreq' => 'monthly',
                'priority' => '0.8',
            ];
        }

        foreach ($albumRepository->findPublicadosConFotos() as $album) {
            $urls[] = [
                'loc' => $this->generateUrl('app_galeria_album', ['slug' => $album->getSlug()], UrlGeneratorInterface::ABSOLUTE_URL),
                'lastmod' => ($album->getFechaEvento() ?? $album->getCreadoEn())->format('Y-m-d'),
                'changefreq' => 'monthly',
                'priority' => '0.7',
            ];
        }

        foreach ($paginaRepository->findPublicadas() as $pag) {
            $urls[] = [
                'loc' => $this->generateUrl('app_pagina_dinamica', ['slug' => $pag->getSlug()], UrlGeneratorInterface::ABSOLUTE_URL),
                'lastmod' => $pag->getActualizadaEn()->format('Y-m-d'),
                'changefreq' => 'monthly',
                'priority' => '0.7',
            ];
        }

        $response = $this->render('seo/sitemap.xml.twig', ['urls' => $urls]);
        $response->headers->set('Content-Type', 'application/xml; charset=UTF-8');

        return $response;
    }

    #[Route('/robots.txt', name: 'app_robots', defaults: ['_format' => 'txt'], methods: ['GET'])]
    public function robots(): Response
    {
        $sitemapUrl = $this->generateUrl('app_sitemap', [], UrlGeneratorInterface::ABSOLUTE_URL);
        $llmsUrl = $this->generateUrl('app_llms_txt', [], UrlGeneratorInterface::ABSOLUTE_URL);

        $content = implode("\n", [
            '# Políticas de rastreo para buscadores tradicionales y motores de respuesta IA (GEO)',
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /ingresar',
            'Disallow: /salir',
            '',
            'User-agent: OAI-SearchBot',
            'Allow: /',
            'Disallow: /admin',
            '',
            'User-agent: ChatGPT-User',
            'Allow: /',
            'Disallow: /admin',
            '',
            'User-agent: PerplexityBot',
            'Allow: /',
            'Disallow: /admin',
            '',
            'User-agent: ClaudeBot',
            'Allow: /',
            'Disallow: /admin',
            '',
            'User-agent: Google-Extended',
            'Allow: /',
            'Disallow: /admin',
            '',
            'Sitemap: ' . $sitemapUrl,
            '# Resumen estructurado para IA: ' . $llmsUrl,
            '',
        ]);

        return new Response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    #[Route('/llms.txt', name: 'app_llms_txt', defaults: ['_format' => 'txt'], methods: ['GET'])]
    public function llmsTxt(
        ConfiguracionSitioRepository $configRepository,
        ArticuloBlogRepository $articuloRepository,
        AlbumGaleriaRepository $albumRepository,
        PaginaRepository $paginaRepository,
    ): Response {
        $sitio = $configRepository->obtenerActual();
        $articulos = $articuloRepository->findPublicados();
        $albumes = $albumRepository->findPublicadosConFotos();
        $paginas = $paginaRepository->findPublicadas();

        $lineas = [
            '# ' . $sitio->getNombreSitio(),
            '',
            '> ' . $sitio->getDescripcionSeo(),
            '',
            '## Secciones Principales',
            sprintf('- [Inicio](%s): Portada principal del sitio.', $this->generateUrl('app_home', [], UrlGeneratorInterface::ABSOLUTE_URL)),
            sprintf('- [Nosotros](%s): Información institucional y preguntas frecuentes.', $this->generateUrl('app_nosotros', [], UrlGeneratorInterface::ABSOLUTE_URL)),
            sprintf('- [Blog](%s): Publicaciones, guías y novedades.', $this->generateUrl('app_blog', [], UrlGeneratorInterface::ABSOLUTE_URL)),
            sprintf('- [Galería](%s): Álbumes fotográficos optimizados en WebP.', $this->generateUrl('app_galeria', [], UrlGeneratorInterface::ABSOLUTE_URL)),
            sprintf('- [Contacto](%s): Canales de comunicación.', $this->generateUrl('app_contacto', [], UrlGeneratorInterface::ABSOLUTE_URL)),
        ];

        if ($articulos !== []) {
            $lineas[] = '';
            $lineas[] = '## Artículos Publicados';
            foreach (array_slice($articulos, 0, 15) as $art) {
                $lineas[] = sprintf(
                    '- [%s](%s) (%s): %s',
                    $art->getTitulo(),
                    $this->generateUrl('app_blog_detalle', ['slug' => $art->getSlug()], UrlGeneratorInterface::ABSOLUTE_URL),
                    $art->getPublicadoEn()->format('Y-m-d'),
                    $art->getExtracto(),
                );
            }
        }

        if ($albumes !== []) {
            $lineas[] = '';
            $lineas[] = '## Álbumes en la Galería';
            foreach ($albumes as $al) {
                $lineas[] = sprintf(
                    '- [%s](%s) (%d fotos): %s',
                    $al->getTitulo(),
                    $this->generateUrl('app_galeria_album', ['slug' => $al->getSlug()], UrlGeneratorInterface::ABSOLUTE_URL),
                    $al->getCantidadFotosPublicadas(),
                    $al->getDescripcion() ?: 'Colección fotográfica.',
                );
            }
        }

        if ($paginas !== []) {
            $lineas[] = '';
            $lineas[] = '## Páginas Adicionales';
            foreach ($paginas as $pag) {
                $lineas[] = sprintf(
                    '- [%s](%s): %s',
                    $pag->getTitulo(),
                    $this->generateUrl('app_pagina_dinamica', ['slug' => $pag->getSlug()], UrlGeneratorInterface::ABSOLUTE_URL),
                    $pag->getSeoDescription(),
                );
            }
        }

        $lineas[] = '';

        return new Response(implode("\n", $lineas), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
