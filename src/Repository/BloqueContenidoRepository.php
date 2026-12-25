<?php

namespace App\Repository;

use App\Entity\BloqueContenido;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BloqueContenido>
 */
class BloqueContenidoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BloqueContenido::class);
    }

    /**
     * @return list<BloqueContenido>
     */
    public function findActivosPorPagina(string $pagina): array
    {
        return $this->findBy(
            ['pagina' => $pagina, 'activo' => true],
            ['orden' => 'ASC', 'id' => 'ASC']
        );
    }
}
