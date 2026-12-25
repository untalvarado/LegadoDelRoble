<?php

namespace App\Repository;

use App\Entity\AlbumGaleria;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AlbumGaleria>
 */
class AlbumGaleriaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AlbumGaleria::class);
    }

    /**
     * @return list<AlbumGaleria>
     */
    public function findPublicadosConFotos(): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.fotos', 'f')
            ->addSelect('f')
            ->leftJoin('a.siembra', 's')
            ->addSelect('s')
            ->andWhere('a.publicado = :pub')
            ->setParameter('pub', true)
            ->orderBy('a.orden', 'ASC')
            ->addOrderBy('a.fechaEvento', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
