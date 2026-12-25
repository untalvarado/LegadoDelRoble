<?php

namespace App\Controller;

use App\Repository\AlbumGaleriaRepository;
use App\Repository\ArticuloBlogRepository;
use App\Repository\ConfiguracionSitioRepository;
use App\Repository\PaginaRepository;
use App\Repository\SiembraRepository;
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
        SiembraRepository $siembraRepository,
        PaginaRepository $paginaRepository,
    ): Response {
        $urls = [];

        $rutasBase = [
            ['route' => 'app_home', 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['route' => 'app_mapa', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['route' => 'app_mapa_registrar', 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['route' => 'app_blog', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['route' => 'app_galeria', 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['route' => 'app_general_robleton', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['route' => 'app_tienda', 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['route' => 'app_comunidad', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['route' => 'app_empresas', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['route' => 'app_contacto', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['route' => 'app_terminos', 'changefreq' => 'yearly', 'priority' => '0.4'],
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
            'Content-Signal: search=yes, ai-input=yes, ai-train=no',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /ingresar',
            'Disallow: /salir',
            '',
            '# Permisos explícitos para crawlers de búsqueda IA',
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
        SiembraRepository $siembraRepository,
        PaginaRepository $paginaRepository,
    ): Response {
        $sitio = $configRepository->obtenerActual();
        $resumen = $siembraRepository->obtenerResumenImpacto();
        $siembras = $siembraRepository->findPublicadas();
        $articulos = $articuloRepository->findPublicados();
        $albumes = $albumRepository->findPublicadosConFotos();
        $paginas = $paginaRepository->findPublicadas();

        $lineas = [
            '# ' . $sitio->getNombreSitio(),
            '',
            '> ' . $sitio->getDescripcionSeo(),
            '',
            '## Resumen de Impacto Verificado',
            sprintf('- **Robles andinos sembrados (Quercus humboldtii):** %d árboles registrados.', $resumen['totalRobles']),
            sprintf('- **Jornadas georreferenciadas:** %d jornadas activas en Boyacá, Colombia.', $resumen['totalJornadas']),
            '- **Fundador / Personaje narrativo:** General Robleton.',
            '- **Correo oficial de contacto:** ' . ($sitio->getCorreoNotificaciones() ?: 'info@legadodelroble.com'),
            '- **Canales oficiales:** ' . implode(' | ', array_filter([
                $sitio->getUrlFacebook() ? 'Facebook: ' . $sitio->getUrlFacebook() : null,
                $sitio->getUrlInstagram() ? 'Instagram: ' . $sitio->getUrlInstagram() : null,
            ])),
            '',
            '## Secciones Principales',
            sprintf('- [Inicio](%s): Portada e indicadores de impacto.', $this->generateUrl('app_home', [], UrlGeneratorInterface::ABSOLUTE_URL)),
            sprintf('- [El Mapa del Legado](%s): Mapa interactivo con coordenadas GPS reales de cada jornada de siembra.', $this->generateUrl('app_mapa', [], UrlGeneratorInterface::ABSOLUTE_URL)),
            sprintf('- [Registrar Siembra en el Mapa](%s): Formulario comunitario para agregar árboles sembrados al mapa oficial con moderación y bono del 10%% de descuento.', $this->generateUrl('app_mapa_registrar', [], UrlGeneratorInterface::ABSOLUTE_URL)),
            sprintf('- [El General Robleton / Nosotros](%s): Historia del fundador y propósito de El Legado del Roble.', $this->generateUrl('app_general_robleton', [], UrlGeneratorInterface::ABSOLUTE_URL)),
            sprintf('- [El Diario de Robleton](%s): Blog oficial con crónicas de siembra y educación ambiental.', $this->generateUrl('app_blog', [], UrlGeneratorInterface::ABSOLUTE_URL)),
            sprintf('- [Galería de Fotos](%s): Álbumes fotográficos del vivero, germinación y jornadas.', $this->generateUrl('app_galeria', [], UrlGeneratorInterface::ABSOLUTE_URL)),
            sprintf('- [Adopta un Roble y Talleres](%s): Plántulas, talleres comunitarios y merchandising oficial.', $this->generateUrl('app_tienda', [], UrlGeneratorInterface::ABSOLUTE_URL)),
            sprintf('- [Guardianes del Bosque](%s): Comunidad de apoyo mensual en Patreon.', $this->generateUrl('app_comunidad', [], UrlGeneratorInterface::ABSOLUTE_URL)),
            sprintf('- [Empresas y Alianzas B2B](%s): Compensación ecológica y jornadas corporativas.', $this->generateUrl('app_empresas', [], UrlGeneratorInterface::ABSOLUTE_URL)),
            sprintf('- [Contacto](%s): Correo electrónico, canales oficiales y atención directa.', $this->generateUrl('app_contacto', [], UrlGeneratorInterface::ABSOLUTE_URL)),
            sprintf('- [Términos y Política de Privacidad](%s): Condiciones de uso y tratamiento de datos personales.', $this->generateUrl('app_terminos', [], UrlGeneratorInterface::ABSOLUTE_URL)),
        ];

        if ($siembras !== []) {
            $lineas[] = '';
            $lineas[] = '## Jornadas de Siembra Georreferenciadas';
            foreach ($siembras as $s) {
                $lineas[] = sprintf(
                    '- [%s](%s) — %s (%s): %d plantas de %s (GPS: %s, %s).',
                    $s->getNombreLugar(),
                    $this->generateUrl('app_mapa_detalle', ['id' => $s->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
                    $s->getMunicipio() ?: 'Boyacá',
                    $s->getFechaSiembra()->format('Y-m-d'),
                    $s->getNumeroPlantas(),
                    $s->getEspeciePrincipal(),
                    $s->getLatitud(),
                    $s->getLongitud(),
                );
            }
        }

        if ($articulos !== []) {
            $lineas[] = '';
            $lineas[] = '## Artículos en El Diario de Robleton';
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
                    $al->getDescripcion() ?: 'Registro fotográfico de El Legado del Roble.',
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
