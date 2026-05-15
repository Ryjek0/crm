<?php

namespace App\Repository;

use App\Entity\Clients;
use App\Entity\Reports;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Clients>
 */
class ClientsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Clients::class);
    }

    public function deleteUser(Clients $client): void
    {
        $client->setDeleted(true);
        $this->getEntityManager()->persist($client);
        $this->getEntityManager()->flush();

        $this->getEntityManager()->getRepository(Reports::class)->deleteAllByClient($client);
    }
    /**
     * @return Clients[] Returns an array of Clients objects
     */
//    public function findAllInMonth(\DateTime $date): array
//    {
//        $dateStart = clone $date;
//        $dateStart->modify("first day of this month");
//        $dateEnd = clone $date;
//        $dateEnd->modify("last day of this month");
//        return $this->createQueryBuilder('r')
//            ->where('r.dateStart >= :dateStart')
//            ->andWhere('r.dateStart <= :dateEnd')
//            ->andWhere('r.isDelete = :deleted')
//            ->setParameter('dateStart', $dateStart->format('Y-m-d'))
//            ->setParameter('dateEnd', $dateEnd->format('Y-m-d'))
//            ->setParameter('deleted', 0)
////            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//            ;
//    }
    //    /**
    //     * @return Clients[] Returns an array of Clients objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('c.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Clients
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
