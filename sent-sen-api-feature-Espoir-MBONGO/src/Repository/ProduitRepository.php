<?php

namespace App\Repository;

use App\Entity\Produit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository pour l'entité Produit avec des requêtes optimisées
 * Utilise des jointures pour éviter le problème N+1
 */
class ProduitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Produit::class);
    }

    /**
     * Trouve tous les produits avec leurs relations chargées
     * Optimise les requêtes en chargeant les relations en une seule fois
     * 
     * @param int $limit Limite du nombre de résultats
     * @param int $offset Offset pour la pagination
     * @return Produit[] Liste des produits avec leurs relations
     */
    public function findAllWithRelations(int $limit = 20, int $offset = 0): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.enseigne', 'e')
            ->leftJoin('p.category', 'c')
            ->addSelect('e', 'c')
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche des produits avec filtres et relations chargées
     * 
     * @param string|null $search Terme de recherche
     * @param int|null $categoryId ID de la catégorie
     * @param int|null $enseigneId ID de l'enseigne
     * @param bool $availableOnly Si true, ne retourne que les produits disponibles
     * @param int $limit Limite du nombre de résultats
     * @param int $offset Offset pour la pagination
     * @return Produit[] Liste des produits filtrés
     */
    public function findWithFilters(
        ?string $search = null,
        ?int $categoryId = null,
        ?int $enseigneId = null,
        bool $availableOnly = true,
        int $limit = 20,
        int $offset = 0
    ): array {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.enseigne', 'e')
            ->leftJoin('p.category', 'c')
            ->addSelect('e', 'c')
            ->orderBy('p.createdAt', 'DESC');

        if ($availableOnly) {
            $qb->andWhere('p.isAvailable = :available')
               ->setParameter('available', true);
        }

        if ($search !== null && $search !== '') {
            $qb->andWhere('LOWER(p.name) LIKE :search OR LOWER(p.description) LIKE :search')
               ->setParameter('search', '%' . strtolower($search) . '%');
        }

        if ($categoryId !== null) {
            $qb->andWhere('p.category = :categoryId')
               ->setParameter('categoryId', $categoryId);
        }

        if ($enseigneId !== null) {
            $qb->andWhere('p.enseigne = :enseigneId')
               ->setParameter('enseigneId', $enseigneId);
        }

        return $qb->setMaxResults($limit)
                  ->setFirstResult($offset)
                  ->getQuery()
                  ->getResult();
    }

    /**
     * Compte le nombre total de produits avec les mêmes filtres
     * 
     * @param string|null $search Terme de recherche
     * @param int|null $categoryId ID de la catégorie
     * @param int|null $enseigneId ID de l'enseigne
     * @param bool $availableOnly Si true, ne compte que les produits disponibles
     * @return int Nombre total de produits
     */
    public function countWithFilters(
        ?string $search = null,
        ?int $categoryId = null,
        ?int $enseigneId = null,
        bool $availableOnly = true
    ): int {
        $qb = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)');

        if ($availableOnly) {
            $qb->andWhere('p.isAvailable = :available')
               ->setParameter('available', true);
        }

        if ($search !== null && $search !== '') {
            $qb->andWhere('LOWER(p.name) LIKE :search OR LOWER(p.description) LIKE :search')
               ->setParameter('search', '%' . strtolower($search) . '%');
        }

        if ($categoryId !== null) {
            $qb->andWhere('p.category = :categoryId')
               ->setParameter('categoryId', $categoryId);
        }

        if ($enseigneId !== null) {
            $qb->andWhere('p.enseigne = :enseigneId')
               ->setParameter('enseigneId', $enseigneId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Trouve un produit par ID avec toutes ses relations chargées
     * 
     * @param int $id ID du produit
     * @return Produit|null Le produit avec ses relations ou null
     */
    public function findOneWithRelations(int $id): ?Produit
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.enseigne', 'e')
            ->leftJoin('p.category', 'c')
            ->addSelect('e', 'c')
            ->where('p.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Trouve les produits d'une enseigne avec leurs relations
     * 
     * @param int $enseigneId ID de l'enseigne
     * @param bool $availableOnly Si true, ne retourne que les produits disponibles
     * @return Produit[] Liste des produits de l'enseigne
     */
    public function findByEnseigneWithRelations(int $enseigneId, bool $availableOnly = true): array
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.enseigne', 'e')
            ->leftJoin('p.category', 'c')
            ->addSelect('e', 'c')
            ->where('p.enseigne = :enseigneId')
            ->setParameter('enseigneId', $enseigneId)
            ->orderBy('p.createdAt', 'DESC');

        if ($availableOnly) {
            $qb->andWhere('p.isAvailable = :available')
               ->setParameter('available', true);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Trouve les produits par catégorie avec leurs relations
     * 
     * @param int $categoryId ID de la catégorie
     * @param bool $availableOnly Si true, ne retourne que les produits disponibles
     * @return Produit[] Liste des produits de la catégorie
     */
    public function findByCategoryWithRelations(int $categoryId, bool $availableOnly = true): array
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.enseigne', 'e')
            ->leftJoin('p.category', 'c')
            ->addSelect('e', 'c')
            ->where('p.category = :categoryId')
            ->setParameter('categoryId', $categoryId)
            ->orderBy('p.createdAt', 'DESC');

        if ($availableOnly) {
            $qb->andWhere('p.isAvailable = :available')
               ->setParameter('available', true);
        }

        return $qb->getQuery()->getResult();
    }
}
