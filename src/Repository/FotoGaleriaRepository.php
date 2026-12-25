<?php

namespace App\Repository;

use App\Entity\FotoGaleria;
use App\Entity\Siembra;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FotoGaleria>
 */
class FotoGaleriaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FotoGaleria::class);
    }

    /**
     * Fotos publicadas vinculadas directamente a la siembra o mediante un álbum asociado a la siembra.
     *
     * @return list<FotoGaleria>
     */
    public function findPublicadasPorSiembra(Siembra $siembra): array
    {
        return $this->createQueryBuilder('f')
            ->leftJoin('f.album', 'a')
            ->andWhere('f.publicado = :pub')
            ->andWhere('f.siembra = :siembra OR a.siembra = :siembra')
            ->setParameter('pub', true)
            ->setParameter('siembra', $siembra)
            ->orderBy('f.orden', 'ASC')
            ->addOrderBy('f.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
