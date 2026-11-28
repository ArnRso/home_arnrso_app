<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\McpTokenManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AsCommand(name: 'app:mcp:create-token', description: 'Create a personal access token for the MCP endpoint')]
class CreateMcpTokenCommand extends Command
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly McpTokenManager $tokenManager,
        private readonly TranslatorInterface $translator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Email of the user owning the token')
            ->addArgument(
                'name',
                InputArgument::OPTIONAL,
                'Name helping to recognize the token (e.g. the MCP client)',
                'MCP'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $user = $this->userRepository->findOneBy([
            'email' => $input->getArgument('email'),
        ]);

        if (! $user instanceof User) {
            $io->error($this->translator->trans('command.mcp_token.user_not_found'));

            return Command::FAILURE;
        }

        $name = $input->getArgument('name');
        $plainToken = $this->tokenManager->create($user, is_string($name) ? $name : 'MCP');

        $io->success($this->translator->trans('command.mcp_token.created'));
        $io->writeln($plainToken);
        $io->newLine();
        $io->warning($this->translator->trans('command.mcp_token.warning'));

        return Command::SUCCESS;
    }
}
