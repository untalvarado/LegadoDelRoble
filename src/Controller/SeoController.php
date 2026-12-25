<?php

namespace App\Controller;

use App\Repository\AlbumGaleriaRepository;
use App\Repository\ArticuloBlogRepository;
use App\Repository\SiembraRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class SeoController extends AbstractController
{
    #[Route('/sitemap.xml', name: 'app_sitemap', defaults: ['_format' => 'xml'], methods: ['GET'])]
    public function sitemap(
        ArticuloBlogRepository $articuloRepository,
        AlbumGaleriaRepository $albumRepository,
        SiembraRepository $siembraRepository,
    ): Response {
        $urls = [];

        $rutasBase = [
            ['route' => 'app_home', 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['route' => 'app_mapa', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['route' => 'app_blog', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['route' => 'app_galeria', 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['route' => 'app_general_robleton', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['route' => 'app_tienda', 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['route' => 'app_comunidad', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['route' => 'app_empresas', 'changefreq' => 'monthly', 'priority' => '0.7'],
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

        foreach ($siembraRepository->findPublicadas() as $siembra) {
            $urls[] = [
                'loc' => $this->generateUrl('app_mapa_detalle', ['id' => $siembra->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
                'lastmod' => $siembra->getActualizadoEn()->format('Y-m-d'),
                'changefreq' => 'monthly',
                'priority' => '0.8',
            ];
        }

        $response = $this->render('seo/sitemap.xml.twig', ['urls' => $urls]);
        $response->headers->set('Content-Type', 'application/xml; charset=UTF-8');

        return $response;
    }

    #[Route('/robots.txt', name: 'app_robots', defaults: ['_format' => 'txt'], methods: ['GET'])]
    public function robots(Request $request): Response
    {
        $sitemapUrl = $this->generateUrl('app_sitemap', [], UrlGeneratorInterface::ABSOLUTE_URL);

        $content = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /ingresar',
            'Disallow: /salir',
            '',
            'Sitemap: ' . $sitemapUrl,
            '',
        ]);

        return new Response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
