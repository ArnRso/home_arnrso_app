<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Repository\McpAccessTokenRepository;
use App\Service\McpTokenManager;
use App\Tests\Traits\UserTestTrait;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class McpTokenCommandsTest extends KernelTestCase
{
    use UserTestTrait;

    public function testCreateListAndRevokeToken(): void
    {
        $this->createTestUser('mcp_command@example.com');

        $create = $this->getCommandTester('app:mcp:create-token');
        $create->execute([
            'email' => 'mcp_command@example.com',
            'name' => 'Claude Desktop',
        ]);
        $create->assertCommandIsSuccessful();
        preg_match('/hmcp_[a-f0-9]{64}/', $create->getDisplay(), $matches);
        $plainToken = $matches[0] ?? '';
        $this->assertNotSame('', $plainToken);

        $token = static::getContainer()->get(McpAccessTokenRepository::class)->findOneByTokenHash(
            static::getContainer()->get(McpTokenManager::class)->hash($plainToken)
        );
        $this->assertNotNull($token);
        $this->assertSame('Claude Desktop', $token->getName());
        $this->assertNotSame($plainToken, $token->getTokenHash());

        $list = $this->getCommandTester('app:mcp:list-tokens');
        $list->execute([]);
        $list->assertCommandIsSuccessful();
        $this->assertStringContainsString('mcp_command@example.com', $list->getDisplay());
        $this->assertStringNotContainsString($plainToken, $list->getDisplay());

        $revoke = $this->getCommandTester('app:mcp:revoke-token');
        $revoke->execute([
            'id' => (string) $token->getId(),
        ]);
        $revoke->assertCommandIsSuccessful();
        $this->assertNull(static::getContainer()->get(McpAccessTokenRepository::class)->find($token->getId()));
    }

    public function testCreateTokenForUnknownUserFails(): void
    {
        $create = $this->getCommandTester('app:mcp:create-token');

        $this->assertSame(Command::FAILURE, $create->execute([
            'email' => 'nobody@example.com',
        ]));
        $this->assertStringContainsString('No user matches this email.', $create->getDisplay());
    }

    private function getCommandTester(string $name): CommandTester
    {
        $application = new Application(static::bootKernel());

        return new CommandTester($application->find($name));
    }
}
