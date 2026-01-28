<?php

namespace App\Repository;

use App\Entity\Adresse;
use App\Entity\Client;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Adresse>
 */
class AdresseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Adresse::class);
    }

    /**
     * Trouve l'adresse par défaut d'un client
     */
    public function findDefaultByClient(Client $client): ?Adresse
    {
        return $this->findOneBy([
            'client' => $client,
            'isDefault' => true,
        ]);
    }

    /**
     * Définit une adresse comme par défaut et retire le flag des autres
     */
    public function setAsDefault(Adresse $adresse): void
    {
        $em = $this->getEntityManager();
        
        // Retirer le flag par défaut des autres adresses du même client
        $qb = $this->createQueryBuilder('a')
            ->update()
            ->set('a.isDefault', 'false')
            ->where('a.client = :client')
            ->andWhere('a.id != :addressId')
            ->setParameter('client', $adresse->getClient())
            ->setParameter('addressId', $adresse->getId());
        
        $qb->getQuery()->execute();
        
        // Définir comme par défaut
        $adresse->setIsDefault(true);
        $em->flush();
    }

//    /**
//     * @return Adresse[] Returns an array of Adresse objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('a.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Adresse
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
