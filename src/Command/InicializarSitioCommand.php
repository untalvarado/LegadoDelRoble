<?php

namespace App\Command;

use App\Entity\BloqueContenido;
use App\Entity\ConfiguracionSitio;
use App\Entity\ElementoMenu;
use App\Repository\BloqueContenidoRepository;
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
    description: 'Carga la identidad base, menús de header/footer y bloques editables iniciales de forma idempotente',
)]
class InicializarSitioCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ConfiguracionSitioRepository $configRepository,
        private readonly ElementoMenuRepository $menuRepository,
        private readonly BloqueContenidoRepository $bloqueRepository,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $this->inicializarIdentidad($io);
        $this->inicializarMenus($io);
        $this->inicializarBloques($io);

        $this->entityManager->flush();

        $io->success('Identidad del sitio, menús y bloques de contenido iniciales listos.');

        return Command::SUCCESS;
    }

    private function inicializarIdentidad(SymfonyStyle $io): void
    {
        if ($this->configRepository->count([]) > 0) {
            $io->note('La identidad del sitio ya existe; se conservan los valores actuales.');

            return;
        }

        $config = new ConfiguracionSitio();
        $this->entityManager->persist($config);
        $io->text('✓ Identidad del sitio creada con logo_header.png y favicons oficiales.');
    }

    private function inicializarMenus(SymfonyStyle $io): void
    {
        if ($this->menuRepository->count([]) > 0) {
            $io->note('Los elementos de menú ya existen; se conservan los actuales.');

            return;
        }

        $items = [
            // Header
            ['Mapa del Legado', ElementoMenu::UBICACION_HEADER, 'app_mapa', null, 10],
            ['Diario de Robleton', ElementoMenu::UBICACION_HEADER, 'app_blog', null, 20],
            ['Galería', ElementoMenu::UBICACION_HEADER, 'app_galeria', null, 30],
            ['General Robleton', ElementoMenu::UBICACION_HEADER, 'app_general_robleton', null, 35],
            ['Adopta / Talleres', ElementoMenu::UBICACION_HEADER, 'app_tienda', null, 40],
            ['Guardianes', ElementoMenu::UBICACION_HEADER, 'app_comunidad', null, 50],
            ['Empresas', ElementoMenu::UBICACION_HEADER, 'app_empresas', null, 60],
            // Footer Columna 1 (Explorar)
            ['El Mapa del Legado', ElementoMenu::UBICACION_FOOTER_1, 'app_mapa', null, 10],
            ['El Diario de Robleton', ElementoMenu::UBICACION_FOOTER_1, 'app_blog', null, 20],
            ['Galería de Fotos', ElementoMenu::UBICACION_FOOTER_1, 'app_galeria', null, 30],
            ['Plántulas y Talleres', ElementoMenu::UBICACION_FOOTER_1, 'app_tienda', null, 40],
            // Footer Columna 2 (Comunidad)
            ['El General Robleton', ElementoMenu::UBICACION_FOOTER_2, 'app_general_robleton', null, 5],
            ['Guardianes del Bosque (Patreon)', ElementoMenu::UBICACION_FOOTER_2, 'app_comunidad', null, 10],
            ['Alianzas para Empresas (B2B)', ElementoMenu::UBICACION_FOOTER_2, 'app_empresas', null, 20],
            ['Acceso Administración', ElementoMenu::UBICACION_FOOTER_2, 'app_login', null, 30],
        ];

        foreach ($items as [$etiqueta, $ubicacion, $ruta, $url, $orden]) {
            $elemento = (new ElementoMenu())
                ->setEtiqueta($etiqueta)
                ->setUbicacion($ubicacion)
                ->setRutaInterna($ruta)
                ->setUrlExterna($url)
                ->setOrden($orden)
                ->setActivo(true);
            $this->entityManager->persist($elemento);
        }

        $io->text(sprintf('✓ %d enlaces de menú y footer creados.', count($items)));
    }

    private function inicializarBloques(SymfonyStyle $io): void
    {
        $definiciones = [
            [
                'codigo' => 'inicio_hero',
                'pagina' => 'inicio',
                'tipo' => BloqueContenido::TIPO_HERO,
                'estiloFondo' => 'patron_hojas',
                'orden' => 10,
                'etiqueta' => 'Reforestación viva · Boyacá, Colombia',
                'titulo' => 'Sembramos robles andinos, construimos un legado que perdura.',
                'subtitulo' => 'Más que sembrar árboles, conectamos comunidad, conocimiento y territorio. Sigue cada jornada en El Mapa del Legado, lee las crónicas del General Robleton y apoya directamente la restauración de nuestros bosques nativos.',
                'imagenPorDefecto' => 'images/brand/logo-vertical-color.png',
                'imagenNotaTitulo' => 'Trazabilidad abierta',
                'imagenNotaTexto' => 'Cada punto de siembra con su fecha, especie, fotografías y coordenadas reales en campo.',
                'botonPrincipalTexto' => 'Explorar El Mapa del Legado',
                'botonPrincipalUrl' => '/mapa',
                'botonSecundarioTexto' => 'Adoptar una Plántula',
                'botonSecundarioUrl' => '/tienda',
                'items' => implode("\n", [
                    'Robles sembrados | 219+',
                    'Jornadas registradas | 9',
                    'Especie protagonista | Roble Andino',
                ]),
            ],
            [
                'codigo' => 'inicio_pilares',
                'pagina' => 'inicio',
                'tipo' => BloqueContenido::TIPO_PILARES,
                'estiloFondo' => 'crema',
                'orden' => 20,
                'etiqueta' => 'Pilares de la plataforma',
                'titulo' => 'El corazón digital de El Legado del Roble',
                'subtitulo' => 'Todos nuestros bloques de contenido son editables y se pueden organizar o trasladar entre páginas desde el panel de administración.',
                'items' => implode("\n", [
                    'El Mapa del Legado | Mapa interactivo editable desde base de datos con vista topográfica y satelital para recorrer cada finca, sede y vereda donde crecen nuestros robles andinos. | /mapa | Ir al mapa',
                    'El Diario de Robleton | Blog oficial con historias de reforestación, cuidados de las plántulas, educación ecológica y novedades de la comunidad. | /blog | Leer el diario',
                    'Galería de Fotos | Memoria visual de cada jornada de siembra, voluntariado y crecimiento de los árboles, conectada directamente con los puntos del mapa. | /galeria | Ver galería',
                ]),
            ],
            [
                'codigo' => 'inicio_cta',
                'pagina' => 'inicio',
                'tipo' => BloqueContenido::TIPO_CTA_BANNER,
                'estiloFondo' => 'bosque',
                'orden' => 30,
                'etiqueta' => 'Súmate al movimiento',
                'titulo' => 'Adopta plántulas, únete a Guardianes del Bosque o crea una alianza empresarial',
                'subtitulo' => 'Facilitamos el aporte directo con pagos locales sencillos (Nequi, Bre-B y Daviplata), membresías en Patreon, merchandising oficial en Redbubble y programas de compensación para empresas.',
                'botonPrincipalTexto' => 'Plántulas y Talleres',
                'botonPrincipalUrl' => '/tienda',
                'botonSecundarioTexto' => 'Alianzas B2B',
                'botonSecundarioUrl' => '/empresas',
            ],
            [
                'codigo' => 'mapa_intro',
                'pagina' => 'mapa',
                'tipo' => BloqueContenido::TIPO_CTA_BANNER,
                'estiloFondo' => 'bosque',
                'orden' => 10,
                'etiqueta' => 'Construyamos juntos el bosque',
                'titulo' => '¿Quieres que tu finca o empresa haga parte de El Mapa del Legado?',
                'subtitulo' => 'Cada nueva jornada de siembra queda georreferenciada con trazabilidad abierta, fotografías y seguimiento comunitario.',
                'botonPrincipalTexto' => 'Adoptar Plántulas',
                'botonPrincipalUrl' => '/tienda',
                'botonSecundarioTexto' => 'Alianzas B2B',
                'botonSecundarioUrl' => '/empresas',
            ],
            [
                'codigo' => 'general_robleton_hero',
                'pagina' => 'general_robleton',
                'tipo' => BloqueContenido::TIPO_TEXTO_IMAGEN,
                'estiloFondo' => 'patron_hojas',
                'orden' => 10,
                'etiqueta' => 'Fundador de El Legado del Roble',
                'titulo' => 'Conoce al General Robleton',
                'subtitulo' => 'El General Robleton es el fundador y guardián simbólico de nuestra misión: inspirar a familias, fincas y empresas a devolverle el roble andino a las montañas de Boyacá.',
                'contenido' => '<p>Desde este espacio editable puedes compartir la historia del General Robleton, cómo nació la iniciativa, los valores que guían cada siembra y cómo la comunidad se suma a proteger los bosques nativos.</p>',
                'imagenPorDefecto' => 'images/brand/logo-vertical-color.png',
                'imagenNotaTitulo' => 'El General Robleton',
                'imagenNotaTexto' => 'Puedes reemplazar esta imagen y editar la biografía completa desde Panel Admin → Bloques de Contenido.',
                'botonPrincipalTexto' => 'Leer El Diario de Robleton',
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
                'codigo' => 'blog_intro',
                'pagina' => 'blog',
                'tipo' => BloqueContenido::TIPO_CTA_BANNER,
                'estiloFondo' => 'arena',
                'orden' => 20,
                'etiqueta' => 'El fundador del Legado',
                'titulo' => '¿Aún no conoces la historia del General Robleton?',
                'subtitulo' => 'Descubre el origen del proyecto y cómo cada jornada comunitaria devuelve el roble andino a nuestras montañas.',
                'botonPrincipalTexto' => 'Conocer al General Robleton',
                'botonPrincipalUrl' => '/general-robleton',
                'botonSecundarioTexto' => 'Explorar el Mapa',
                'botonSecundarioUrl' => '/mapa',
            ],
            [
                'codigo' => 'galeria_intro',
                'pagina' => 'galeria',
                'tipo' => BloqueContenido::TIPO_CTA_BANNER,
                'estiloFondo' => 'bosque',
                'orden' => 20,
                'etiqueta' => 'Comunidad en territorio',
                'titulo' => '¿Participaste en una siembra y tienes fotos para compartir?',
                'subtitulo' => 'Cada fotografía documenta el crecimiento real del bosque nativo y se vincula a nuestras jornadas en El Mapa del Legado.',
                'botonPrincipalTexto' => 'Ver El Mapa del Legado',
                'botonPrincipalUrl' => '/mapa',
                'botonSecundarioTexto' => 'Adoptar una Plántula',
                'botonSecundarioUrl' => '/tienda',
            ],
            [
                'codigo' => 'tienda_intro',
                'pagina' => 'tienda',
                'tipo' => BloqueContenido::TIPO_TEXTO_SIMPLE,
                'estiloFondo' => 'blanco',
                'orden' => 10,
                'etiqueta' => 'Fase 4 — Próximamente',
                'titulo' => 'Adopta un Roble y Talleres',
                'subtitulo' => 'Catálogo de plántulas, cupos para talleres con pago sencillo por Nequi, Bre-B y Daviplata, y vitrina de merchandising en Redbubble.',
                'botonPrincipalTexto' => 'Volver al inicio',
                'botonPrincipalUrl' => '/',
            ],
            [
                'codigo' => 'comunidad_intro',
                'pagina' => 'comunidad',
                'tipo' => BloqueContenido::TIPO_TEXTO_SIMPLE,
                'estiloFondo' => 'blanco',
                'orden' => 10,
                'etiqueta' => 'Fase 4 — Próximamente',
                'titulo' => 'Guardianes del Bosque',
                'subtitulo' => 'Únete a nuestra comunidad de apoyo mensual en Patreon y ayúdanos a sembrar y cuidar más robles andinos.',
                'botonPrincipalTexto' => 'Volver al inicio',
                'botonPrincipalUrl' => '/',
            ],
            [
                'codigo' => 'empresas_intro',
                'pagina' => 'empresas',
                'tipo' => BloqueContenido::TIPO_TEXTO_SIMPLE,
                'estiloFondo' => 'blanco',
                'orden' => 10,
                'etiqueta' => 'Fase 4 — Próximamente',
                'titulo' => 'Empresas y Alianzas B2B',
                'subtitulo' => 'Programas de compensación ecológica, jornadas corporativas de siembra y consultoría ambiental con trazabilidad real en el mapa.',
                'botonPrincipalTexto' => 'Volver al inicio',
                'botonPrincipalUrl' => '/',
            ],
        ];

        $creados = 0;
        foreach ($definiciones as $def) {
            if ($this->bloqueRepository->findOneBy(['codigo' => $def['codigo']]) !== null) {
                continue;
            }

            $bloque = (new BloqueContenido())
                ->setCodigo($def['codigo'])
                ->setPagina($def['pagina'])
                ->setTipo($def['tipo'])
                ->setEstiloFondo($def['estiloFondo'])
                ->setOrden($def['orden'])
                ->setEtiqueta($def['etiqueta'] ?? null)
                ->setTitulo($def['titulo'])
                ->setSubtitulo($def['subtitulo'] ?? null)
                ->setContenido($def['contenido'] ?? null)
                ->setImagenPorDefecto($def['imagenPorDefecto'] ?? null)
                ->setImagenNotaTitulo($def['imagenNotaTitulo'] ?? null)
                ->setImagenNotaTexto($def['imagenNotaTexto'] ?? null)
                ->setBotonPrincipalTexto($def['botonPrincipalTexto'] ?? null)
                ->setBotonPrincipalUrl($def['botonPrincipalUrl'] ?? null)
                ->setBotonSecundarioTexto($def['botonSecundarioTexto'] ?? null)
                ->setBotonSecundarioUrl($def['botonSecundarioUrl'] ?? null)
                ->setItems($def['items'] ?? null)
                ->setActivo(true);

            $this->entityManager->persist($bloque);
            ++$creados;
        }

        $io->text(sprintf('✓ %d bloques de contenido iniciales creados.', $creados));
    }
}
