<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\McpAccessToken;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

class McpTokenManager
{
    private const string TOKEN_PREFIX = 'hmcp_';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ClockInterface $clock
    ) {
    }

    /**
     * Returns the plain token, which is not stored and cannot be retrieved afterwards.
     */
    public function create(User $user, string $name): string
    {
        $plainToken = self::TOKEN_PREFIX . bin2hex(random_bytes(32));

        $this->entityManager->persist(new McpAccessToken($user, $name, $this->hash($plainToken), $this->clock->now()));
        $this->entityManager->flush();

        return $plainToken;
    }

    public function hash(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }
}
