<?php

namespace App\Repository;

use App\Entity\Producto;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Producto>
 */
class ProductoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Producto::class);
    }

    /**
     * @return list<Producto>
     */
    public function findActivosPorTipo(string $tipo): array
    {
        return $this->findBy(
            ['tipo' => $tipo, 'activo' => true],
            ['destacado' => 'DESC', 'orden' => 'ASC', 'id' => 'ASC']
        );
    }
}
