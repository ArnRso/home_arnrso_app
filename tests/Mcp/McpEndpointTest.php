<?php

declare(strict_types=1);

namespace App\Tests\Mcp;

use App\Enum\MealTime;
use App\Repository\PlannedMealItemRepository;
use App\Service\McpTokenManager;
use App\Tests\Traits\UserTestTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

class McpEndpointTest extends WebTestCase
{
    use UserTestTrait;

    public function testEndpointRequiresAToken(): void
    {
        $client = $this->createMcpClient();

        $this->postJsonRpc($client, null, 'initialize', $this->initializeParams());

        $this->assertResponseStatusCodeSame(401);
    }

    public function testEndpointRejectsAnUnknownToken(): void
    {
        $client = $this->createMcpClient();

        $this->postJsonRpc($client, 'hmcp_unknown', 'initialize', $this->initializeParams());

        $this->assertResponseStatusCodeSame(401);
    }

    public function testListAndCallToolsWithAValidToken(): void
    {
        $client = $this->createMcpClient();
        $token = static::getContainer()->get(McpTokenManager::class)->create(
            $this->createTestUser('mcp_endpoint@example.com'),
            'Test'
        );

        $initialize = $this->postJsonRpc($client, $token, 'initialize', $this->initializeParams());
        $this->assertResponseIsSuccessful();
        $this->assertSame('home-meals', $initialize['result']['serverInfo']['name'] ?? null);
        $sessionId = $client->getResponse()
            ->headers->get('Mcp-Session-Id');
        $this->assertNotNull($sessionId);

        $this->postJsonRpc($client, $token, 'notifications/initialized', null, $sessionId);

        $tools = $this->postJsonRpc($client, $token, 'tools/list', [], $sessionId);
        $toolNames = array_column($tools['result']['tools'] ?? [], 'name');
        sort($toolNames);
        $this->assertSame([
            'create_dish',
            'get_week_planning',
            'list_dishes',
            'list_eaten_meals',
            'log_eaten_meal',
            'mark_planned_meal_as_eaten',
            'plan_dishes',
            'unplan_dish',
            'update_dish',
        ], $toolNames);

        $call = $this->postJsonRpc($client, $token, 'tools/call', [
            'name' => 'plan_dishes',
            'arguments' => [
                'date' => '2025-10-06',
                'mealTime' => 'dinner',
                'dishes' => ['Endpoint Omelette'],
            ],
        ], $sessionId);
        $this->assertFalse($call['result']['isError'] ?? true);

        $items = static::getContainer()->get(PlannedMealItemRepository::class)->findBySlot(
            new \DateTimeImmutable('2025-10-06'),
            MealTime::Dinner
        );
        $this->assertCount(1, $items);
        $this->assertSame('Endpoint Omelette', $items[0]->getDish()->getName());

        $error = $this->postJsonRpc($client, $token, 'tools/call', [
            'name' => 'plan_dishes',
            'arguments' => [
                'date' => '06/10/2025',
                'mealTime' => 'dinner',
                'dishes' => ['Endpoint Omelette'],
            ],
        ], $sessionId);
        $this->assertTrue($error['result']['isError'] ?? false);
        $this->assertStringContainsString('YYYY-MM-DD', $error['result']['content'][0]['text'] ?? '');
    }

    /**
     * The rate limiter state is persisted in the cache across test runs, so the failures counted for the local
     * client IP are cleared first.
     */
    private function createMcpClient(): KernelBrowser
    {
        $client = static::createClient();

        foreach (['limiter.mcp', 'limiter.mcp_auth_failure'] as $serviceId) {
            /** @var RateLimiterFactoryInterface $factory */
            $factory = static::getContainer()->get($serviceId);
            $factory->create('127.0.0.1')
                ->reset();
        }

        return $client;
    }

    /**
     * @return array<string, mixed>
     */
    private function initializeParams(): array
    {
        return [
            'protocolVersion' => '2025-06-18',
            'capabilities' => new \stdClass(),
            'clientInfo' => [
                'name' => 'phpunit',
                'version' => '1.0.0',
            ],
        ];
    }

    /**
     * @param array<string, mixed>|null $params
     *
     * @return array<string, mixed>
     */
    private function postJsonRpc(
        KernelBrowser $client,
        ?string $token,
        string $method,
        ?array $params,
        ?string $sessionId = null
    ): array {
        $isNotification = str_starts_with($method, 'notifications/');
        $payload = [
            'jsonrpc' => '2.0',
            'method' => $method,
        ];
        if (! $isNotification) {
            $payload['id'] = random_int(1, PHP_INT_MAX);
        }
        if ($params !== null) {
            $payload['params'] = $params;
        }

        $server = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json, text/event-stream',
        ];
        if ($token !== null) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
        }
        if ($sessionId !== null) {
            $server['HTTP_MCP_SESSION_ID'] = $sessionId;
        }

        $client->request('POST', '/mcp', [], [], $server, (string) json_encode($payload));

        $content = (string) $client->getResponse()
            ->getContent();
        if (str_starts_with($content, 'event:') || str_starts_with($content, 'data:')) {
            preg_match('/^data: (.*)$/m', $content, $matches);
            $content = $matches[1] ?? '';
        }

        /** @var array<string, mixed> */
        return json_decode($content, true) ?? [];
    }
}
