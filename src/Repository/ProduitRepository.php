<?php

namespace App\Repository;

use App\Entity\Produit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Produit>
 */
class ProduitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Produit::class);
    }

    /**
     * Recherche de produits par terme dans le nom ou la description
     * @return Produit[]
     */
    public function search(string $term): array
    {
        $qb = $this->createQueryBuilder('p');
        $qb->where($qb->expr()->orX(
            $qb->expr()->like('p.nom', ':term'),
            $qb->expr()->like('p.description', ':term')
        ))
        ->setParameter('term', '%' . $term . '%')
        ->orderBy('p.nom', 'ASC');

        return $qb->getQuery()->getResult();
    }
}
