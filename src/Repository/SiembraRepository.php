<?php

namespace App\Repository;

use App\Entity\Siembra;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Siembra>
 */
class SiembraRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Siembra::class);
    }

    /**
     * @return list<Siembra>
     */
    public function findPublicadas(): array
    {
        return $this->findBy(
            ['publicado' => true],
            ['fechaSiembra' => 'DESC', 'id' => 'ASC']
        );
    }

    /**
     * @return array{totalRobles: int, totalJornadas: int}
     */
    public function obtenerResumenImpacto(): array
    {
        $siembras = $this->findPublicadas();
        $robles = 0;

        foreach ($siembras as $siembra) {
            $robles += $siembra->getNumeroPlantas();
        }

        return [
            'totalRobles' => $robles,
            'totalJornadas' => count($siembras),
        ];
    }

    public function contarPendientesRevision(): int
    {
        return $this->count(['publicado' => false]);
    }
}
