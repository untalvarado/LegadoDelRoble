<?php

namespace App\Repository;

use App\Entity\CategoriaBlog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CategoriaBlog>
 */
class CategoriaBlogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CategoriaBlog::class);
    }

    /**
     * @return list<CategoriaBlog>
     */
    public function findActivas(): array
    {
        return $this->findBy(['activa' => true], ['orden' => 'ASC', 'nombre' => 'ASC']);
    }
}
