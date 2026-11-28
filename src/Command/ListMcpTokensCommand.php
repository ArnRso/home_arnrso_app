<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\McpAccessToken;
use App\Repository\McpAccessTokenRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AsCommand(name: 'app:mcp:list-tokens', description: 'List the MCP access tokens')]
class ListMcpTokensCommand extends Command
{
    public function __construct(
        private readonly McpAccessTokenRepository $tokenRepository,
        private readonly TranslatorInterface $translator,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->table(
            [
                $this->translator->trans('command.mcp_token.id'),
                $this->translator->trans('command.mcp_token.email'),
                $this->translator->trans('command.mcp_token.name'),
                $this->translator->trans('command.mcp_token.created_at'),
                $this->translator->trans('command.mcp_token.last_used_at'),
            ],
            array_map(static fn (McpAccessToken $token): array => [
                $token->getId(),
                $token->getUser()
                    ->getEmail(),
                $token->getName(),
                $token->getCreatedAt()
                    ->format('Y-m-d H:i'),
                $token->getLastUsedAt()?->format('Y-m-d H:i') ?? '-',
            ], $this->tokenRepository->findAllWithUser())
        );

        return Command::SUCCESS;
    }
}
