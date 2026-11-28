<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\McpAccessToken;
use App\Repository\McpAccessTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AsCommand(name: 'app:mcp:revoke-token', description: 'Revoke an MCP access token')]
class RevokeMcpTokenCommand extends Command
{
    public function __construct(
        private readonly McpAccessTokenRepository $tokenRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslatorInterface $translator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('id', InputArgument::REQUIRED, 'Id of the token, as shown by app:mcp:list-tokens');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $token = $this->tokenRepository->find($input->getArgument('id'));

        if (! $token instanceof McpAccessToken) {
            $io->error($this->translator->trans('command.mcp_token.not_found'));

            return Command::FAILURE;
        }

        $this->entityManager->remove($token);
        $this->entityManager->flush();

        $io->success($this->translator->trans('command.mcp_token.revoked'));

        return Command::SUCCESS;
    }
}
