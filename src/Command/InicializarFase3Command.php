<?php

namespace App\Command;

use App\Entity\AlbumGaleria;
use App\Entity\ArticuloBlog;
use App\Entity\CategoriaBlog;
use App\Entity\FotoGaleria;
use App\Repository\AlbumGaleriaRepository;
use App\Repository\ArticuloBlogRepository;
use App\Repository\CategoriaBlogRepository;
use App\Service\ImageOptimizer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(
    name: 'app:inicializar-fase3',
    description: 'Optimiza las fotos de Insumos/multimedia a WebP, crea el álbum inicial de Galería y el contenido inicial de El Diario de Robleton',
)]
class InicializarFase3Command extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AlbumGaleriaRepository $albumRepository,
        private readonly CategoriaBlogRepository $categoriaRepository,
        private readonly ArticuloBlogRepository $articuloRepository,
        private readonly ImageOptimizer $imageOptimizer,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $fotosGeneradas = $this->prepararImagenesMultimedia($io);
        $this->inicializarAlbumInicial($fotosGeneradas, $io);
        $this->inicializarBlogInicial($fotosGeneradas, $io);

        $this->entityManager->flush();

        $io->success('Galería inicial (WebP) y El Diario de Robleton inicializados correctamente.');

        return Command::SUCCESS;
    }

    /**
     * @return list<string> Rutas relativas dentro de public/ (ej. images/galeria-inicial/roble-01.webp)
     */
    private function prepararImagenesMultimedia(SymfonyStyle $io): array
    {
        $srcDir = $this->projectDir . DIRECTORY_SEPARATOR . 'Insumos' . DIRECTORY_SEPARATOR . 'multimedia';
        $destDir = $this->projectDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'galeria-inicial';

        if (!is_dir($destDir)) {
            mkdir($destDir, 0775, true);
        }

        $rutas = [];

        if (is_dir($srcDir)) {
            $archivos = glob($srcDir . DIRECTORY_SEPARATOR . '*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: [];
            sort($archivos);

            foreach ($archivos as $idx => $srcFile) {
                $baseName = sprintf('vivero-roble-%02d', $idx + 1);
                $webpName = $this->imageOptimizer->convertToWebp($srcFile, $destDir, $baseName, 1600, 82);
                $rutas[] = 'images/galeria-inicial/' . $webpName;
            }

            $io->text(sprintf('✓ %d fotografías de Insumos/multimedia optimizadas a WebP en public/images/galeria-inicial/.', count($rutas)));
        } else {
            // En Hostinger (donde Insumos/ no se sube), leer los WebP ya versionados en public/images/galeria-inicial/
            $existentes = glob($destDir . DIRECTORY_SEPARATOR . '*.webp') ?: [];
            sort($existentes);
            foreach ($existentes as $f) {
                $rutas[] = 'images/galeria-inicial/' . basename($f);
            }
            $io->text(sprintf('✓ %d fotografías WebP detectadas en public/images/galeria-inicial/.', count($rutas)));
        }

        return $rutas;
    }

    /**
     * @param list<string> $fotosRutas
     */
    private function inicializarAlbumInicial(array $fotosRutas, SymfonyStyle $io): void
    {
        $slug = 'vivero-y-germinacion-del-roble-andino';
        if ($this->albumRepository->findOneBy(['slug' => $slug]) !== null) {
            $io->note('El álbum inicial de galería ya existe; se conserva tal como está.');

            return;
        }

        if ($fotosRutas === []) {
            $io->warning('No se encontraron imágenes para crear el álbum inicial.');

            return;
        }

        // Elegimos una foto panorámica del vivero como portada del álbum (índice 5 si existe, o la primera)
        $portada = $fotosRutas[5] ?? $fotosRutas[0];

        $album = (new AlbumGaleria())
            ->setTitulo('Vivero y Germinación del Roble Andino')
            ->setSlug($slug)
            ->setDescripcion('Registro fotográfico de nuestras bellotas en germinación, el cuidado en vivero bajo polisombra y las plántulas de roble andino listas para viajar a territorio en Boyacá.')
            ->setFechaEvento(new \DateTimeImmutable('2025-11-01'))
            ->setImagenPorDefecto($portada)
            ->setOrden(10)
            ->setPublicado(true);

        foreach ($fotosRutas as $idx => $ruta) {
            $num = $idx + 1;
            $foto = (new FotoGaleria())
                ->setRutaEstatica($ruta)
                ->setTitulo(sprintf('Proceso de vivero y plántulas #%02d', $num))
                ->setPieDeFoto('Germinación y crecimiento de plántulas de roble andino (Quercus humboldtii) — El Legado del Roble.')
                ->setOrden($num * 10)
                ->setPublicado(true);

            $album->addFoto($foto);
        }

        $this->entityManager->persist($album);
        $io->text(sprintf('✓ Álbum "%s" creado con %d fotografías WebP.', $album->getTitulo(), count($fotosRutas)));
    }

    /**
     * @param list<string> $fotosRutas
     */
    private function inicializarBlogInicial(array $fotosRutas, SymfonyStyle $io): void
    {
        $categoriasDef = [
            ['Crónicas de Siembra', 'cronicas-de-siembra', 'Relatos de nuestras jornadas en campo y comunidades de Boyacá.', 10],
            ['Educación Ambiental', 'educacion-ambiental', 'Guías prácticas sobre el roble andino, germinación y cuidado del bosque.', 20],
            ['Noticias del Legado', 'noticias-del-legado', 'Novedades, alianzas, talleres y convocatorias abiertas.', 30],
        ];

        $catCronicas = null;
        foreach ($categoriasDef as [$nombre, $slug, $desc, $orden]) {
            $cat = $this->categoriaRepository->findOneBy(['slug' => $slug]);
            if ($cat === null) {
                $cat = (new CategoriaBlog())
                    ->setNombre($nombre)
                    ->setSlug($slug)
                    ->setDescripcion($desc)
                    ->setOrden($orden)
                    ->setActiva(true);
                $this->entityManager->persist($cat);
            }
            if ($slug === 'cronicas-de-siembra') {
                $catCronicas = $cat;
            }
        }

        $articuloSlug = 'bienvenidos-al-diario-de-robleton';
        if ($this->articuloRepository->findOneBy(['slug' => $articuloSlug]) !== null) {
            $io->note('El artículo inicial de El Diario de Robleton ya existe.');

            return;
        }

        $portadaBlog = $fotosRutas[5] ?? ($fotosRutas[0] ?? 'images/brand/og-share.jpg');

        $articulo = (new ArticuloBlog())
            ->setTitulo('Bienvenidos a El Diario de Robleton: más de 219 robles andinos sembrados en Boyacá')
            ->setSlug($articuloSlug)
            ->setCategoria($catCronicas)
            ->setAutorNombre('General Robleton')
            ->setExtracto('Inauguramos la bitácora oficial de El Legado del Roble: un espacio para documentar nuestras jornadas, compartir aprendizajes del vivero y celebrar cada bosque que renace.')
            ->setResumenClave(implode("\n", [
                'Más de 219 robles andinos (Quercus humboldtii) sembrados en 9 jornadas georreferenciadas en Boyacá, Colombia.',
                'Todas las siembras cuentan con trazabilidad abierta en El Mapa del Legado y registro fotográfico del vivero.',
                'El Diario de Robleton reúne crónicas de campo, guías de cuidado y convocatorias lideradas por el General Robleton.',
            ]))
            ->setContenido(
                '<p>Cada roble andino (<em>Quercus humboldtii</em>) que hoy echa raíces en las montañas de Boyacá comenzó como una pequeña bellota cuidada con paciencia en nuestro vivero.</p>'
                . '<p>En <strong>El Diario de Robleton</strong> compartiremos las historias detrás de cada jornada en campo —desde Tunja, Toca y Jenesano hasta Cómbita y Samacá—, guías de cuidado para quienes adoptan su primera plántula y noticias de nuestra comunidad.</p>'
                . '<h3>Trazabilidad real en el territorio</h3>'
                . '<p>Te invitamos a recorrer <a href="/mapa">El Mapa del Legado</a> para conocer la ubicación exacta de nuestras primeras 9 jornadas y a visitar la <a href="/galeria">Galería de Fotos</a> para ver el proceso desde la semilla hasta el bosque.</p>'
            )
            ->setImagenPorDefecto($portadaBlog)
            ->setDestacado(true)
            ->setPublicado(true)
            ->setPublicadoEn(new \DateTimeImmutable('2025-11-20 09:00:00'));

        $this->entityManager->persist($articulo);
        $io->text('✓ Artículo inaugural creado en El Diario de Robleton.');
    }
}
