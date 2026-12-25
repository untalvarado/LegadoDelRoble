<?php

namespace App\Command;

use App\Entity\AlbumGaleria;
use App\Entity\ArticuloBlog;
use App\Entity\BloqueContenido;
use App\Entity\CategoriaBlog;
use App\Entity\ConfiguracionSitio;
use App\Entity\ElementoMenu;
use App\Repository\AlbumGaleriaRepository;
use App\Repository\ArticuloBlogRepository;
use App\Repository\BloqueContenidoRepository;
use App\Repository\CategoriaBlogRepository;
use App\Repository\ConfiguracionSitioRepository;
use App\Repository\ElementoMenuRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:inicializar-sitio',
    description: 'Carga identidad neutra, menús, bloques editables, blog y galería iniciales de forma idempotente',
)]
class InicializarSitioCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ConfiguracionSitioRepository $configRepository,
        private readonly ElementoMenuRepository $menuRepository,
        private readonly BloqueContenidoRepository $bloqueRepository,
        private readonly CategoriaBlogRepository $categoriaRepository,
        private readonly ArticuloBlogRepository $articuloRepository,
        private readonly AlbumGaleriaRepository $albumRepository,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($this->configRepository->count([]) === 0) {
            $this->entityManager->persist(new ConfiguracionSitio());
            $io->text('✓ Identidad neutra inicial creada.');
        }

        if ($this->menuRepository->count([]) === 0) {
            $items = [
                ['Inicio', ElementoMenu::UBICACION_HEADER, 'app_home', null, 10],
                ['Nosotros', ElementoMenu::UBICACION_HEADER, 'app_nosotros', null, 20],
                ['Blog', ElementoMenu::UBICACION_HEADER, 'app_blog', null, 30],
                ['Galería', ElementoMenu::UBICACION_HEADER, 'app_galeria', null, 40],
                ['Contacto', ElementoMenu::UBICACION_HEADER, 'app_contacto', null, 50],
                ['Inicio', ElementoMenu::UBICACION_FOOTER_1, 'app_home', null, 10],
                ['Blog', ElementoMenu::UBICACION_FOOTER_1, 'app_blog', null, 20],
                ['Galería', ElementoMenu::UBICACION_FOOTER_1, 'app_galeria', null, 30],
                ['Nosotros', ElementoMenu::UBICACION_FOOTER_2, 'app_nosotros', null, 10],
                ['Contacto', ElementoMenu::UBICACION_FOOTER_2, 'app_contacto', null, 20],
                ['Acceso Administración', ElementoMenu::UBICACION_FOOTER_2, 'app_login', null, 30],
            ];

            foreach ($items as [$etiqueta, $ubicacion, $ruta, $url, $orden]) {
                $this->entityManager->persist(
                    (new ElementoMenu())
                        ->setEtiqueta($etiqueta)
                        ->setUbicacion($ubicacion)
                        ->setRutaInterna($ruta)
                        ->setUrlExterna($url)
                        ->setOrden($orden)
                        ->setActivo(true)
                );
            }
            $io->text('✓ Enlaces base de menú y footer creados.');
        }

        $bloques = [
            [
                'codigo' => 'inicio_hero',
                'pagina' => 'inicio',
                'tipo' => BloqueContenido::TIPO_HERO,
                'estiloFondo' => 'patron_sutil',
                'orden' => 10,
                'etiqueta' => 'Plantilla Base · Symfony 7 + EasyAdmin 5',
                'titulo' => 'Construye y administra tu sitio web con total libertad.',
                'subtitulo' => 'Edita la identidad, logos, menús, bloques de contenido trasladables entre páginas, blog y galería optimizada en WebP directamente desde el panel administrativo.',
                'imagenPorDefecto' => 'images/brand/og-share.svg',
                'imagenNotaTitulo' => 'Tema visual neutro personalizable',
                'imagenNotaTexto' => 'Cambia los colores de marca en assets/styles/app.css y sube tus logos en /admin.',
                'botonPrincipalTexto' => 'Explorar el Blog',
                'botonPrincipalUrl' => '/blog',
                'botonSecundarioTexto' => 'Ver Galería',
                'botonSecundarioUrl' => '/galeria',
                'items' => implode("\n", [
                    'CMS Modular | 100% Editable',
                    'Imágenes | WebP Automático',
                    'SEO Técnico | Sitemap + Schema',
                ]),
            ],
            [
                'codigo' => 'inicio_pilares',
                'pagina' => 'inicio',
                'tipo' => BloqueContenido::TIPO_PILARES,
                'estiloFondo' => 'claro',
                'orden' => 20,
                'etiqueta' => 'Módulos incluidos',
                'titulo' => 'Todo lo esencial listo para lanzar tu proyecto',
                'subtitulo' => 'Cada bloque se edita y puede trasladarse a otra página desde Panel Admin → Bloques de Contenido.',
                'items' => implode("\n", [
                    'Blog Administrable | Categorías, búsqueda, tiempo de lectura, Open Graph y JSON-LD para compartir y posicionar en Google. | /blog | Ir al blog',
                    'Galería WebP + Lightbox | Álbumes fotográficos con conversión automática a WebP y visor de pantalla completa accesible. | /galeria | Ver galería',
                    'Control por Roles | Permisos separados para Administradores, Editores y Colaboradores con limpieza de caché protegida. | /nosotros | Conocer más',
                ]),
            ],
            [
                'codigo' => 'inicio_cta',
                'pagina' => 'inicio',
                'tipo' => BloqueContenido::TIPO_CTA_BANNER,
                'estiloFondo' => 'oscuro',
                'orden' => 30,
                'etiqueta' => 'Listo para personalizar',
                'titulo' => 'Adapta esta base a la identidad de tu próximo proyecto',
                'subtitulo' => 'Ingresa al panel administrativo para cargar tu logotipo, ajustar el menú y publicar tus primeros contenidos.',
                'botonPrincipalTexto' => 'Ir a Contacto',
                'botonPrincipalUrl' => '/contacto',
                'botonSecundarioTexto' => 'Panel Admin',
                'botonSecundarioUrl' => '/ingresar',
            ],
            [
                'codigo' => 'nosotros_intro',
                'pagina' => 'nosotros',
                'tipo' => BloqueContenido::TIPO_TEXTO_SIMPLE,
                'estiloFondo' => 'blanco',
                'orden' => 10,
                'etiqueta' => 'Quiénes somos',
                'titulo' => 'Sobre este proyecto',
                'subtitulo' => 'Espacio editable desde el panel de administración para presentar tu historia, misión, equipo y propuesta de valor.',
                'botonPrincipalTexto' => 'Ver Blog',
                'botonPrincipalUrl' => '/blog',
            ],
            [
                'codigo' => 'general_robleton_faq',
                'pagina' => 'general_robleton',
                'tipo' => BloqueContenido::TIPO_FAQ,
                'estiloFondo' => 'crema',
                'orden' => 20,
                'etiqueta' => 'Preguntas frecuentes',
                'titulo' => 'Todo sobre El Legado del Roble',
                'subtitulo' => 'Respuestas claras y verificables sobre nuestra misión, el roble andino y cómo sumarte.',
                'items' => implode("\n", [
                    '¿Qué es El Legado del Roble? | Es una iniciativa comunitaria de reforestación en Boyacá, Colombia, enfocada en la germinación en vivero y siembra georreferenciada de roble andino (Quercus humboldtii).',
                    '¿Quién es el General Robleton? | Es el fundador y personaje narrativo de El Legado del Roble, quien comparte crónicas, educación ecológica y avances de siembra a través de El Diario de Robleton.',
                    '¿Cómo puedo verificar dónde se siembran los árboles? | Cada jornada registrada aparece en El Mapa del Legado con su fecha, cantidad de plantas, especie, coordenadas GPS y fotografías de campo.',
                ]),
            ],
            [
                'codigo' => 'nosotros_faq',
                'pagina' => 'nosotros',
                'tipo' => BloqueContenido::TIPO_FAQ,
                'estiloFondo' => 'claro',
                'orden' => 20,
                'etiqueta' => 'Preguntas frecuentes',
                'titulo' => 'Preguntas Frecuentes',
                'subtitulo' => 'Bloque FAQ editable con datos estructurados FAQPage para buscadores y motores de IA.',
                'items' => implode("\n", [
                    '¿Cómo personalizo los colores y logos? | Edita los colores en assets/styles/app.css y sube tus logos y favicons desde Panel Admin → Identidad y Redes.',
                    '¿Se pueden mover bloques entre páginas? | Sí. Desde Panel Admin → Bloques de Contenido solo cambia el campo Página y el Orden.',
                ]),
            ],
            [
                'codigo' => 'contacto_intro',
                'pagina' => 'contacto',
                'tipo' => BloqueContenido::TIPO_TEXTO_SIMPLE,
                'estiloFondo' => 'blanco',
                'orden' => 10,
                'etiqueta' => 'Hablemos',
                'titulo' => 'Contacto',
                'subtitulo' => 'Personaliza este bloque con tus canales de atención, correo electrónico, WhatsApp o ubicación desde Panel Admin → Bloques de Contenido.',
                'botonPrincipalTexto' => 'Volver al inicio',
                'botonPrincipalUrl' => '/',
            ],
        ];

        foreach ($bloques as $def) {
            if ($this->bloqueRepository->findOneBy(['codigo' => $def['codigo']]) !== null) {
                continue;
            }
            $this->entityManager->persist(
                (new BloqueContenido())
                    ->setCodigo($def['codigo'])
                    ->setPagina($def['pagina'])
                    ->setTipo($def['tipo'])
                    ->setEstiloFondo($def['estiloFondo'])
                    ->setOrden($def['orden'])
                    ->setEtiqueta($def['etiqueta'] ?? null)
                    ->setTitulo($def['titulo'])
                    ->setSubtitulo($def['subtitulo'] ?? null)
                    ->setImagenPorDefecto($def['imagenPorDefecto'] ?? null)
                    ->setImagenNotaTitulo($def['imagenNotaTitulo'] ?? null)
                    ->setImagenNotaTexto($def['imagenNotaTexto'] ?? null)
                    ->setBotonPrincipalTexto($def['botonPrincipalTexto'] ?? null)
                    ->setBotonPrincipalUrl($def['botonPrincipalUrl'] ?? null)
                    ->setBotonSecundarioTexto($def['botonSecundarioTexto'] ?? null)
                    ->setBotonSecundarioUrl($def['botonSecundarioUrl'] ?? null)
                    ->setItems($def['items'] ?? null)
                    ->setActivo(true)
            );
        }

        // Blog inicial neutro
        $catGeneral = $this->categoriaRepository->findOneBy(['slug' => 'general']);
        if ($catGeneral === null) {
            $catGeneral = (new CategoriaBlog())
                ->setNombre('General')
                ->setSlug('general')
                ->setDescripcion('Novedades y artículos principales.')
                ->setOrden(10)
                ->setActiva(true);
            $this->entityManager->persist($catGeneral);
        }
        if ($this->categoriaRepository->findOneBy(['slug' => 'guias']) === null) {
            $this->entityManager->persist(
                (new CategoriaBlog())
                    ->setNombre('Guías')
                    ->setSlug('guias')
                    ->setDescripcion('Artículos instructivos y recursos prácticos.')
                    ->setOrden(20)
                    ->setActiva(true)
            );
        }

        if ($this->articuloRepository->findOneBy(['slug' => 'articulo-de-bienvenida']) === null) {
            $this->entityManager->persist(
                (new ArticuloBlog())
                    ->setTitulo('Artículo de bienvenida: cómo administrar tu nuevo sitio')
                    ->setSlug('articulo-de-bienvenida')
                    ->setCategoria($catGeneral)
                    ->setAutorNombre('Equipo Editorial')
                    ->setExtracto('Este es un artículo de ejemplo con SEO técnico, Open Graph y JSON-LD listos. Edítalo o elimínalo desde /admin.')
                    ->setResumenClave("Base administrable con Symfony 7, Blog, Galería WebP y bloques editables.\nIncluye SEO técnico y GEO (llms.txt, robots IA, Schema.org y FAQPage).")
                    ->setContenido('<p>Tu plataforma cuenta con <strong>Blog</strong>, <strong>Galería de fotos optimizada en WebP</strong>, <strong>Bloques de contenido trasladables entre páginas</strong>, <strong>Roles de usuario</strong> y <strong>SEO técnico</strong> (<code>sitemap.xml</code>, <code>robots.txt</code>, Canonical y Schema.org).</p><p>Inicia sesión en <code>/ingresar</code> para personalizar la identidad y publicar tu propio contenido.</p>')
                    ->setImagenPorDefecto('images/brand/og-share.svg')
                    ->setDestacado(true)
                    ->setPublicado(true)
            );
        }

        // Álbum inicial neutro listo para recibir fotos desde /admin
        if ($this->albumRepository->findOneBy(['slug' => 'album-principal']) === null) {
            $this->entityManager->persist(
                (new AlbumGaleria())
                    ->setTitulo('Álbum Principal')
                    ->setSlug('album-principal')
                    ->setDescripcion('Álbum base listo para cargar tus fotografías desde Panel Admin → Fotografías (se optimizan automáticamente a WebP).')
                    ->setImagenPorDefecto('images/brand/og-share.svg')
                    ->setOrden(10)
                    ->setPublicado(true)
            );
        }

        $this->entityManager->flush();
        $io->success('Sitio base neutro (identidad, menús, bloques, blog y galería) inicializado correctamente.');

        return Command::SUCCESS;
    }
}
