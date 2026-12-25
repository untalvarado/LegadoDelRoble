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
     * @return array{totalRobles: int, totalJornadas: int, totalMunicipios: int}
     */
    public function obtenerResumenImpacto(): array
    {
        $siembras = $this->findPublicadas();
        $robles = 0;
        $municipios = [];

        foreach ($siembras as $siembra) {
            $robles += $siembra->getNumeroPlantas();
            $mun = trim((string) ($siembra->getMunicipio() ?? ''));
            if ($mun !== '') {
                $municipios[mb_strtolower($mun)] = true;
            }
        }

        return [
            'totalRobles' => $robles,
            'totalJornadas' => count($siembras),
            'totalMunicipios' => count($municipios),
        ];
    }

    public function contarPendientesRevision(): int
    {
        return $this->count(['publicado' => false]);
    }
}
