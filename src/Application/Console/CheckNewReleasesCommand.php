<?php

declare(strict_types=1);

namespace App\Application\Console;

use App\Domain\Subscription\UseCase\CheckNewReleases\Command;
use App\Domain\Subscription\UseCase\CheckNewReleases\Handler;
use Symfony\Component\Console\Command\Command as SymfonyCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CheckNewReleasesCommand extends SymfonyCommand
{
    protected static string $defaultName = 'app:check-releases';

    public function __construct(
        private readonly Handler $handler,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('app:check-releases')
            ->setDescription('Checks GitHub for new releases and notifies active subscribers.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('<info>Checking for new releases...</info>');

        try {
            $this->handler->handle(new Command());
            $output->writeln('<info>Release check completed successfully.</info>');
            return SymfonyCommand::SUCCESS;
        } catch (\Throwable $e) {
            $output->writeln(sprintf('<error>Error: %s</error>', $e->getMessage()));
            return SymfonyCommand::FAILURE;
        }
    }
}