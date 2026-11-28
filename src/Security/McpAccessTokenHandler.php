<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\McpAccessToken;
use App\Repository\McpAccessTokenRepository;
use App\Service\McpTokenManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

class McpAccessTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(
        private readonly McpAccessTokenRepository $tokenRepository,
        private readonly McpTokenManager $tokenManager,
        private readonly EntityManagerInterface $entityManager,
        private readonly ClockInterface $clock
    ) {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $token = $this->tokenRepository->findOneByTokenHash($this->tokenManager->hash($accessToken));

        if (! $token instanceof McpAccessToken) {
            throw new BadCredentialsException('Invalid MCP access token.');
        }

        $token->markAsUsed($this->clock->now());
        $this->entityManager->flush();

        return new UserBadge($token->getUser()->getUserIdentifier());
    }
}
