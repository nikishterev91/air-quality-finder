<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Inbound\CLI;

use App\AirQualityFinder\Application\Contract\Service\MonitoringCatalogInterface;
use App\AirQualityFinder\Domain\Enum\ImportType;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:air-quality:data-sync',
    description: 'Synchronize air quality monitoring catalog',
    hidden: false
)]
final class DataSyncCommand extends Command
{
    public function __construct(
        private readonly MonitoringCatalogInterface $monitoringCatalog,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(
            'import-type',
            InputArgument::REQUIRED,
            'The import type to execute'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $type = $input->getArgument('import-type');

        if (!\is_string($type)) {
            $this->logger->warning(
                'Invalid import type argument: expected a string.',
                ['received_type' => \get_debug_type($type)],
            );

            $io->error(\sprintf('The provided import type should be a string, got "%s"', \get_debug_type($type)));

            return Command::FAILURE;
        }

        $importType = ImportType::tryfrom($type);

        if (null === $importType) {
            $this->logger->warning(
                'Invalid import type argument.',
                ['received_type' => $type],
            );

            $io->error('Invalid import type');

            return Command::FAILURE;
        }

        $context = ['import-type' => $importType->value];

        $this->logger->info('Starting monitoring catalog synchronization.', $context);

        try {
            $recordsProcessed = $this->monitoringCatalog->monitor($importType);
        } catch (\Throwable $exception) {
            $this->logger->error(
                'Monitoring catalog synchronization failed.',
                [
                    ...$context,
                    'exception' => $exception,
                ],
            );

            $io->error('Monitoring catalog synchronization failed.');

            return Command::FAILURE;
        }

        $this->logger->info(
            'Monitoring catalog synchronization completed.',
            [
                ...$context,
                'records_processed' => $recordsProcessed,
            ],
        );

        $io->success(\sprintf('Monitoring catalog synchronization completed. %d records processed.', $recordsProcessed));

        return Command::SUCCESS;
    }
}
