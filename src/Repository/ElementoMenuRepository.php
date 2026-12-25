<?php

namespace App\Repository;

use App\Entity\ElementoMenu;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ElementoMenu>
 */
class ElementoMenuRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ElementoMenu::class);
    }

    /**
     * @return list<ElementoMenu>
     */
    public function findActivosPorUbicacion(string $ubicacion): array
    {
        return $this->findBy(
            ['ubicacion' => $ubicacion, 'activo' => true],
            ['orden' => 'ASC', 'id' => 'ASC']
        );
    }
}
