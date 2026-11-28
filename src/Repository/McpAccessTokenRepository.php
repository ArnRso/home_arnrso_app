<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\McpAccessToken;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<McpAccessToken>
 */
class McpAccessTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, McpAccessToken::class);
    }

    public function findOneByTokenHash(string $tokenHash): ?McpAccessToken
    {
        return $this->findOneBy([
            'tokenHash' => $tokenHash,
        ]);
    }

    /**
     * @return list<McpAccessToken>
     */
    public function findAllWithUser(): array
    {
        /** @var list<McpAccessToken> */
        return $this->createQueryBuilder('t')
            ->addSelect('u')
            ->innerJoin('t.user', 'u')
            ->orderBy('t.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
