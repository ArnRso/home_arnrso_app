<?php

declare(strict_types=1);

namespace App\Tests\Mcp;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

class McpRateLimitTest extends WebTestCase
{
    public function testRequestsAreLimitedPerClientIp(): void
    {
        $client = static::createClient();
        $this->resetLimiters('203.0.113.10');
        $this->getLimiterFactory('limiter.mcp')
            ->create('203.0.113.10')
            ->consume(120);

        $this->postWithToken($client, '203.0.113.10', null);

        $this->assertResponseStatusCodeSame(429);
        $this->assertResponseHasHeader('Retry-After');
    }

    public function testRepeatedAuthenticationFailuresAreBlocked(): void
    {
        $client = static::createClient();
        $this->resetLimiters('203.0.113.20');

        for ($attempt = 1; $attempt <= 10; ++$attempt) {
            $this->postWithToken($client, '203.0.113.20', 'hmcp_wrong_' . $attempt);
            $this->assertResponseStatusCodeSame(401);
        }

        $this->postWithToken($client, '203.0.113.20', 'hmcp_wrong_11');
        $this->assertResponseStatusCodeSame(429);

        $this->resetLimiters('203.0.113.21');
        $this->postWithToken($client, '203.0.113.21', 'hmcp_wrong');
        $this->assertResponseStatusCodeSame(401, 'Another client IP is not affected');
    }

    public function testOtherRoutesAreNotLimited(): void
    {
        $client = static::createClient();
        $this->resetLimiters('203.0.113.30');
        $this->getLimiterFactory('limiter.mcp_auth_failure')
            ->create('203.0.113.30')
            ->consume(10);

        $client->request('GET', '/health', [], [], [
            'HTTP_X_FORWARDED_FOR' => '203.0.113.30',
        ]);

        $this->assertResponseIsSuccessful();
    }

    private function postWithToken(KernelBrowser $client, string $clientIp, ?string $token): void
    {
        $server = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json, text/event-stream',
            'HTTP_X_FORWARDED_FOR' => $clientIp,
        ];
        if ($token !== null) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
        }

        $client->request('POST', '/mcp', [], [], $server, '{}');
    }

    private function resetLimiters(string $clientIp): void
    {
        foreach (['limiter.mcp', 'limiter.mcp_auth_failure'] as $serviceId) {
            $this->getLimiterFactory($serviceId)
                ->create($clientIp)
                ->reset();
        }
    }

    private function getLimiterFactory(string $serviceId): RateLimiterFactoryInterface
    {
        /** @var RateLimiterFactoryInterface */
        return static::getContainer()->get($serviceId);
    }
}
