<?php

namespace App\Repository;

use App\Entity\BloqueContenido;
use App\Entity\Pagina;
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
            ['pagina' => $pagina, 'paginaPersonalizada' => null, 'activo' => true],
            ['orden' => 'ASC', 'id' => 'ASC']
        );
    }

    /**
     * @return list<BloqueContenido>
     */
    public function findActivosPorPaginaPersonalizada(Pagina $pagina): array
    {
        return $this->findBy(
            ['paginaPersonalizada' => $pagina, 'activo' => true],
            ['orden' => 'ASC', 'id' => 'ASC']
        );
    }
}
