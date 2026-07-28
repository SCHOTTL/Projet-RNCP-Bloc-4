<?php

namespace App\Repository;

use App\Entity\JwtBlocklist;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<JwtBlocklist>
 */
class JwtBlocklistRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, JwtBlocklist::class);
    }

    public function isBlocked(string $jti): bool
    {
        return $this->createQueryBuilder('j')
            ->select('1')
            ->where('j.jti = :jti')
            ->andWhere('j.expiresAt > :now')
            ->setParameter('jti', $jti)
            ->setParameter('now', new \DateTimeImmutable())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult() !== null;
    }

    public function deleteExpired(): void
    {
        $this->createQueryBuilder('j')
            ->delete()
            ->where('j.expiresAt <= :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->execute();
    }
}
