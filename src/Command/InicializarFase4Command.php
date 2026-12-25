<?php

namespace App\Command;

use App\Entity\Producto;
use App\Repository\ProductoRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:inicializar-fase4',
    description: 'Carga catálogo inicial de plántulas, talleres y vitrina Redbubble de forma idempotente',
)]
class InicializarFase4Command extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ProductoRepository $productoRepository,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $productos = [
            [
                'nombre' => 'Adopta 1 Plántula de Roble Andino',
                'slug' => 'plantula-roble-andino-unidad',
                'tipo' => Producto::TIPO_PLANTULA,
                'precioCop' => 25000,
                'descripcionCorta' => 'Plántula de roble andino (Quercus humboldtii) criada en vivero, lista para sembrar o apadrinar en nuestras jornadas.',
                'descripcion' => "Incluye plántula sana en bolsa de vivero o siembra georreferenciada en la próxima jornada comunitaria en Boyacá.\n\nAl confirmar tu pago por Nequi, Bre-B o Daviplata coordinamos entrega o fecha de siembra.",
                'imagenPorDefecto' => 'images/galeria-inicial/vivero-roble-06.webp',
                'cuposDisponibles' => 50,
                'destacado' => true,
                'orden' => 10,
            ],
            [
                'nombre' => 'Pack Bosque Familiar (5 Plántulas)',
                'slug' => 'pack-bosque-familiar-5-plantulas',
                'tipo' => Producto::TIPO_PLANTULA,
                'precioCop' => 110000,
                'descripcionCorta' => 'Cinco plántulas de roble andino ideales para fincas, familias o regalos con propósito ecológico.',
                'descripcion' => "Ahorra adoptando 5 plántulas de roble andino.\n\nSi deseas sembrarlas en tu finca en Boyacá, podemos incluir tu jornada en El Mapa del Legado.",
                'imagenPorDefecto' => 'images/galeria-inicial/vivero-roble-10.webp',
                'cuposDisponibles' => 20,
                'destacado' => true,
                'orden' => 20,
            ],
            [
                'nombre' => 'Taller de Germinación y Siembra de Roble Andino',
                'slug' => 'taller-germinacion-siembra-roble',
                'tipo' => Producto::TIPO_TALLER,
                'precioCop' => 45000,
                'descripcionCorta' => 'Experiencia práctica en campo: recolección de bellotas, sustrato, vivero y siembra responsable.',
                'descripcion' => "Incluye materiales prácticos, guía de cuidado y 1 plántula de roble andino para llevar o sembrar.\n\nReserva tu cupo con pago sencillo por Nequi, Bre-B o Daviplata.",
                'imagenPorDefecto' => 'images/galeria-inicial/vivero-roble-14.webp',
                'cuposDisponibles' => 25,
                'destacado' => true,
                'orden' => 10,
            ],
            [
                'nombre' => 'Camiseta Oficial El Legado del Roble',
                'slug' => 'camiseta-oficial-legado-del-roble',
                'tipo' => Producto::TIPO_MERCH,
                'precioCop' => 0,
                'descripcionCorta' => 'Diseño oficial de la bellota infinita en nuestra tienda internacional de Redbubble con envío directo.',
                'imagenPorDefecto' => 'images/brand/og-share.jpg',
                'urlExterna' => 'https://www.redbubble.com/',
                'destacado' => false,
                'orden' => 10,
            ],
            [
                'nombre' => 'Mug Ilustrado General Robleton',
                'slug' => 'mug-general-robleton',
                'tipo' => Producto::TIPO_MERCH,
                'precioCop' => 0,
                'descripcionCorta' => 'Taza coleccionable disponible en Redbubble; cada compra apoya la sostenibilidad del proyecto.',
                'imagenPorDefecto' => 'images/brand/hero-brand.jpg',
                'urlExterna' => 'https://www.redbubble.com/',
                'destacado' => false,
                'orden' => 20,
            ],
        ];

        $creados = 0;
        foreach ($productos as $def) {
            if ($this->productoRepository->findOneBy(['slug' => $def['slug']]) !== null) {
                continue;
            }

            $p = (new Producto())
                ->setNombre($def['nombre'])
                ->setSlug($def['slug'])
                ->setTipo($def['tipo'])
                ->setPrecioCop($def['precioCop'])
                ->setDescripcionCorta($def['descripcionCorta'])
                ->setDescripcion($def['descripcion'] ?? null)
                ->setImagenPorDefecto($def['imagenPorDefecto'] ?? null)
                ->setUrlExterna($def['urlExterna'] ?? null)
                ->setCuposDisponibles($def['cuposDisponibles'] ?? null)
                ->setDestacado($def['destacado'])
                ->setOrden($def['orden'])
                ->setActivo(true);

            $this->entityManager->persist($p);
            ++$creados;
        }

        $this->entityManager->flush();
        $io->success(sprintf('Catálogo Fase 4 inicializado (%d productos/talleres creados).', $creados));

        return Command::SUCCESS;
    }
}
