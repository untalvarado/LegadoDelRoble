<?php

namespace App\Command;

use App\Entity\Siembra;
use App\Repository\SiembraRepository;
use App\Service\GoogleMapsUrlResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(
    name: 'app:importar-siembras',
    description: 'Importa los 9 registros iniciales del Mapa del Legado (desde Excel en local o data/siembras_iniciales.json en Hostinger)',
)]
class ImportarSiembrasCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SiembraRepository $siembraRepository,
        private readonly GoogleMapsUrlResolver $mapsResolver,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('excel', null, InputOption::VALUE_OPTIONAL, 'Ruta relativa al archivo .xlsx', 'Insumos/Mapa del legado (respuestas).xlsx')
            ->addOption('forzar', null, InputOption::VALUE_NONE, 'Actualiza registros ya importados (por codigoExterno)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $excelPath = $this->projectDir . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $input->getOption('excel'));
        $jsonSeedPath = $this->projectDir . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'siembras_iniciales.json';
        $forzar = (bool) $input->getOption('forzar');

        $registros = [];

        if (is_file($excelPath)) {
            $io->section('Leyendo registros desde Excel y resolviendo enlaces de Google Maps...');
            $registros = $this->leerYResolverExcel($excelPath, $io);

            if (!is_dir(dirname($jsonSeedPath))) {
                mkdir(dirname($jsonSeedPath), 0775, true);
            }
            file_put_contents(
                $jsonSeedPath,
                json_encode($registros, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            );
            $io->text(sprintf('✓ Snapshot guardado en data/siembras_iniciales.json (%d jornadas).', count($registros)));
        } elseif (is_file($jsonSeedPath)) {
            $io->section('Cargando registros verificados desde data/siembras_iniciales.json...');
            $decoded = json_decode((string) file_get_contents($jsonSeedPath), true);
            $registros = is_array($decoded) ? $decoded : [];
        } else {
            $io->error('No se encontró ni el archivo Excel ni data/siembras_iniciales.json.');

            return Command::FAILURE;
        }

        $creadas = 0;
        $actualizadas = 0;
        $omitidas = 0;

        foreach ($registros as $item) {
            $existente = $this->siembraRepository->findOneBy(['codigoExterno' => $item['codigoExterno']]);

            if ($existente !== null && !$forzar) {
                ++$omitidas;
                continue;
            }

            $siembra = $existente ?? (new Siembra())->setCodigoExterno($item['codigoExterno']);

            $siembra
                ->setNombreLugar($item['nombreLugar'])
                ->setMunicipio($item['municipio'] ?? null)
                ->setFechaSiembra(new \DateTimeImmutable($item['fechaSiembra']))
                ->setNumeroPlantas((int) $item['numeroPlantas'])
                ->setEspeciePrincipal($item['especiePrincipal'] ?: 'Roble andino')
                ->setUrlGoogleMapsOriginal($item['urlOriginal'] ?? null)
                ->setLatitud((float) $item['lat'])
                ->setLongitud((float) $item['lng'])
                ->setDescripcion($item['descripcion'] ?? null)
                ->setVideosYoutube($item['videosYoutube'] ?? null)
                ->setPublicado(true)
                ->setActualizadoEn(new \DateTimeImmutable());

            $this->entityManager->persist($siembra);

            if ($existente === null) {
                ++$creadas;
            } else {
                ++$actualizadas;
            }
        }

        $this->entityManager->flush();

        $resumen = $this->siembraRepository->obtenerResumenImpacto();
        $io->success(sprintf(
            'Importación completa: %d creadas, %d actualizadas, %d omitidas. Total en mapa: %d robles en %d jornadas.',
            $creadas,
            $actualizadas,
            $omitidas,
            $resumen['totalRobles'],
            $resumen['totalJornadas'],
        ));

        return Command::SUCCESS;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function leerYResolverExcel(string $excelPath, SymfonyStyle $io): array
    {
        $filas = $this->leerFilasXlsx($excelPath);
        $registros = [];
        $coordsPorLugarNormalizado = [];

        foreach ($filas as $numeroFila => $celdas) {
            if ($numeroFila === 1) {
                continue;
            }

            $lugar = trim((string) ($celdas['B'] ?? ''));
            if ($lugar === '') {
                continue;
            }

            $colEnlaces = trim((string) ($celdas['C'] ?? ''));
            $fechaRaw = trim((string) ($celdas['D'] ?? ''));
            $numeroPlantas = max(1, (int) round((float) ($celdas['E'] ?? 1)));
            $especie = trim((string) ($celdas['F'] ?? 'Roble andino')) ?: 'Roble andino';

            $fecha = $this->parseExcelDate($fechaRaw);
            $municipio = $this->detectarMunicipio($lugar);

            preg_match_all('#https?://[^\s,]+#i', $colEnlaces, $matches);
            $urls = $matches[0] ?? [];

            $mapsUrls = [];
            $youtubeUrls = [];

            foreach ($urls as $u) {
                if (preg_match('#(?:youtube\.com|youtu\.be)#i', $u)) {
                    $youtubeUrls[] = $u;
                } else {
                    $mapsUrls[] = $u;
                }
            }

            $lat = null;
            $lng = null;
            $urlOriginal = $mapsUrls[0] ?? null;

            foreach ($mapsUrls as $url) {
                $res = $this->mapsResolver->resolve($url);
                if ($res !== null) {
                    $lat = $res['lat'];
                    $lng = $res['lng'];
                    $urlOriginal = $url;
                    $io->text(sprintf('  ✓ Fila %d (%s): %.6f, %.6f', $numeroFila, $lugar, $lat, $lng));
                    break;
                }
            }

            $claveLugar = mb_strtolower(preg_replace('/\s+/', ' ', $lugar) ?? $lugar);
            if ($lat !== null && $lng !== null) {
                $coordsPorLugarNormalizado[$claveLugar] = ['lat' => $lat, 'lng' => $lng, 'urlOriginal' => $urlOriginal];
            }

            $registros[] = [
                'codigoExterno' => 'excel_fila_' . $numeroFila,
                'nombreLugar' => $lugar,
                'claveLugar' => $claveLugar,
                'municipio' => $municipio,
                'fechaSiembra' => $fecha->format('Y-m-d'),
                'numeroPlantas' => $numeroPlantas,
                'especiePrincipal' => $especie,
                'urlOriginal' => $urlOriginal,
                'lat' => $lat,
                'lng' => $lng,
                'descripcion' => null,
                'videosYoutube' => $youtubeUrls !== [] ? implode("\n", $youtubeUrls) : null,
            ];
        }

        // Segunda pasada: heredar coordenadas cuando una jornada del mismo lugar trajo videos en lugar de Maps
        foreach ($registros as &$reg) {
            if ($reg['lat'] === null && isset($coordsPorLugarNormalizado[$reg['claveLugar']])) {
                $ref = $coordsPorLugarNormalizado[$reg['claveLugar']];
                $reg['lat'] = $ref['lat'];
                $reg['lng'] = $ref['lng'];
                $reg['urlOriginal'] = $ref['urlOriginal'];
                $reg['descripcion'] = 'Jornada documentada en video dentro de la misma sede.';
                $io->text(sprintf(
                    '  ↳ %s (%s): asociadas coordenadas de sede (%.6f, %.6f) + videos YouTube.',
                    $reg['nombreLugar'],
                    $reg['fechaSiembra'],
                    $ref['lat'],
                    $ref['lng']
                ));
            }
            $reg['lat'] ??= 5.53528;
            $reg['lng'] ??= -73.36778;
            unset($reg['claveLugar']);
        }
        unset($reg);

        return $registros;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function leerFilasXlsx(string $path): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('No se pudo abrir el archivo Excel: ' . $path);
        }

        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $xml = simplexml_load_string($ssXml);
            if ($xml !== false) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new \RuntimeException('No se encontró sheet1.xml dentro del archivo Excel.');
        }

        $sheet = simplexml_load_string($sheetXml);
        if ($sheet === false) {
            throw new \RuntimeException('Error leyendo sheet1.xml.');
        }

        $filas = [];
        foreach ($sheet->sheetData->row as $row) {
            $rowIdx = (int) $row['r'];
            $filas[$rowIdx] = [];

            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                $col = preg_replace('/\d+/', '', $ref) ?? '';
                $type = (string) $cell['t'];
                $val = isset($cell->v) ? (string) $cell->v : '';

                if ($type === 's' && $val !== '') {
                    $val = $sharedStrings[(int) $val] ?? '';
                } elseif ($type === 'inlineStr' && isset($cell->is->t)) {
                    $val = (string) $cell->is->t;
                }

                $filas[$rowIdx][$col] = $val;
            }
        }

        return $filas;
    }

    private function parseExcelDate(string $raw): \DateTimeImmutable
    {
        if (is_numeric($raw)) {
            $days = (int) floor((float) $raw);

            return (new \DateTimeImmutable('1899-12-30'))->modify(sprintf('+%d days', $days));
        }

        foreach (['n/j/Y', 'm/d/Y', 'Y-m-d', 'd/m/Y'] as $fmt) {
            $dt = \DateTimeImmutable::createFromFormat($fmt, $raw);
            if ($dt !== false) {
                return $dt;
            }
        }

        return new \DateTimeImmutable('today');
    }

    private function detectarMunicipio(string $lugar): string
    {
        $norm = mb_strtolower($lugar);

        return match (true) {
            str_contains($norm, 'toca') => 'Toca, Boyacá',
            str_contains($norm, 'tunja') => 'Tunja, Boyacá',
            str_contains($norm, 'jenesano') => 'Jenesano, Boyacá',
            str_contains($norm, 'cómbita') || str_contains($norm, 'combita') => 'Cómbita, Boyacá',
            str_contains($norm, 'infiernito') => 'Samacá / El Infiernito, Boyacá',
            str_contains($norm, 'churuvita') => 'Samacá / Churuvita, Boyacá',
            default => 'Boyacá',
        };
    }
}
