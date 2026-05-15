<?php

namespace App\Repository;

use App\Entity\Schedule;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Schedule>
 */
class ScheduleRepository extends ServiceEntityRepository
{
    private const _OVERDUE_DAYS_START = 15;
    private const _OVERDUE_DAYS_END = 30;
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Schedule::class);
    }

    public function findAllOverdue(bool $onlyCount = false) : array|int
    {
        $dateEnd = new \DateTime("now");
        $dateEnd->modify("-".self::_OVERDUE_DAYS_START." days");
        $reports = $this->createQueryBuilder('s')
            ->where('s.isDone = :isDone')
            ->andWhere('s.dateEnd < :dateEnd')
//            ->andWhere('s.isDelete = :isDelete')
            ->setParameter('isDone', 0)
//            ->setParameter('isDelete', 0)
            ->setParameter('dateEnd', $dateEnd);

        if ($onlyCount) {
            $reports->select('COUNT(s.id)');
            return $reports->getQuery()->getSingleScalarResult();
        }

        return $reports->getQuery()->getResult();
    }

    public function isOverdue(): bool
    {
        $dateEnd = new \DateTime("now");
        $dateEnd->modify("-".self::_OVERDUE_DAYS_START." days");
        $query = $this->createQueryBuilder('s')
            ->select('count(s.id)')
            ->where('s.isDone = :isDone')
            ->andWhere('s.dateEnd < :dateEnd')
//            ->andWhere('s.isDelete = :isDelete')
            ->setParameter('isDone', 0)
//            ->setParameter('isDelete', 0)
            ->setParameter('dateEnd', $dateEnd)
            ->getQuery()
            ->getSingleScalarResult();

        trigger_error(var_export($query,true));
    }

    /**
     * @return Schedule[] Returns an array of Schedule objects
     */
    public function findAllCurrent(): array
    {
        $date = new \DateTime();
        $dateStart = clone $date;
        $dateStart->modify("-".self::_OVERDUE_DAYS_START." days");
        $dateEnd = clone $date;
        $dateEnd->modify("+".self::_OVERDUE_DAYS_END." days");
        return $this->createQueryBuilder('r')
            ->where('r.dateEnd >= :dateStart')
            ->andWhere('r.dateEnd <= :dateEnd')
            ->andWhere('r.isDone = :isDone')
//            ->andWhere('r.isDelete = :deleted')
            ->setParameter('dateStart', $dateStart->format('Y-m-d'))
            ->setParameter('dateEnd', $dateEnd->format('Y-m-d'))
            ->setParameter('isDone', 0)
//            ->setParameter('deleted', 0)
//            ->setMaxResults(10)
            ->orderBy('r.dateEnd', 'ASC')
            ->getQuery()
            ->getResult()
            ;
    }
    //    /**
    //     * @return Schedule[] Returns an array of Schedule objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('s.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Schedule
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
