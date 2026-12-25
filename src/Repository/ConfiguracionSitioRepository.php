<?php

namespace App\Repository;

use App\Entity\ConfiguracionSitio;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ConfiguracionSitio>
 */
class ConfiguracionSitioRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ConfiguracionSitio::class);
    }

    public function obtenerActual(): ConfiguracionSitio
    {
        return $this->findOneBy([], ['id' => 'ASC']) ?? new ConfiguracionSitio();
    }
}
