<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimit;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Rate limits the MCP endpoint, which is exposed without the reverse proxy SSO: every request counts towards
 * a per-IP limit, and requests rejected for a missing or invalid token count towards a much stricter one.
 */
class McpRateLimitListener
{
    private const string PATH = '/mcp';

    public function __construct(
        private readonly RateLimiterFactoryInterface $mcpLimiter,
        private readonly RateLimiterFactoryInterface $mcpAuthFailureLimiter
    ) {
    }

    /**
     * Runs before the firewall (priority 8) so that rejected clients never reach the token lookup.
     */
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 20)]
    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (! $event->isMainRequest() || ! $this->isMcpRequest($request)) {
            return;
        }

        $clientIp = $request->getClientIp() ?? 'unknown';

        $authFailures = $this->mcpAuthFailureLimiter->create($clientIp)
            ->consume(0);
        if ($authFailures->getRemainingTokens() === 0) {
            $event->setResponse($this->tooManyRequests($authFailures));

            return;
        }

        $limit = $this->mcpLimiter->create($clientIp)
            ->consume();
        if (! $limit->isAccepted()) {
            $event->setResponse($this->tooManyRequests($limit));
        }
    }

    #[AsEventListener(event: KernelEvents::RESPONSE)]
    public function onResponse(ResponseEvent $event): void
    {
        if (! $event->isMainRequest()
            || ! $this->isMcpRequest($event->getRequest())
            || $event->getResponse()->getStatusCode() !== Response::HTTP_UNAUTHORIZED) {
            return;
        }

        $this->mcpAuthFailureLimiter->create($event->getRequest()->getClientIp() ?? 'unknown')
            ->consume();
    }

    private function isMcpRequest(Request $request): bool
    {
        return $request->getPathInfo() === self::PATH;
    }

    private function tooManyRequests(RateLimit $limit): JsonResponse
    {
        $retryAfter = max(1, $limit->getRetryAfter()->getTimestamp() - time());

        return new JsonResponse([
            'error' => 'Too many requests, retry later.',
        ], Response::HTTP_TOO_MANY_REQUESTS, [
            'Retry-After' => (string) $retryAfter,
        ]);
    }
}
