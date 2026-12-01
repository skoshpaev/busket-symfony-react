<?php

namespace App\Repository;

use App\Entity\SiteSetting;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class SiteSettingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SiteSetting::class);
    }

    /** @param list<string> $keys
     *  @return list<SiteSetting>
     */
    public function findPublicByKeys(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        return $this->createQueryBuilder('setting')
            ->andWhere('setting.isPublic = :public')
            ->andWhere('setting.key IN (:keys)')
            ->setParameter('public', true)
            ->setParameter('keys', $keys)
            ->getQuery()
            ->getResult();
    }
}
