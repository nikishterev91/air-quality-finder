<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Inbound\CLI;

use App\AirQualityFinder\Application\Contract\Service\ApplicationCoordinatorInterface;
use App\AirQualityFinder\Application\Contract\Service\CoordinatorInterface;
use App\AirQualityFinder\Application\Contract\Service\MonitorCatalogCoordinatorInterface;
use App\AirQualityFinder\Application\Contract\Service\ObservationImportCoordinatorInterface;
use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;
use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Enum\ImportType;
use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Infrastructure\Utilities\DateConverter;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * @phpstan-type ContextData array{
 *    import_type: value-of<ImportType>,
 *    import_operation: value-of<ImportOperation>,
 *    granularity: value-of<TemporalGranularity>|null,
 *    requested_from: string|null,
 *    requested_to: string|null,
 * }
 */
#[AsCommand(
    name: 'app:air-quality:execute-context',
    description: 'Import air quality observations.',
    hidden: false,
)]
final class ExecutionContextCommand extends Command
{
    private ?string $requestedStart = null;

    private ?string $requestedEnd = null;

    public function __construct(
        private readonly ApplicationCoordinatorInterface $applicationCoordinator,
        private readonly MonitorCatalogCoordinatorInterface $monitorCatalogCoordinator,
        private readonly ObservationImportCoordinatorInterface $observationImportCoordinator,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument(
                'import-type',
                InputArgument::REQUIRED,
                'The import type to execute.',
            )
            ->addArgument(
                'import-operation',
                InputArgument::REQUIRED,
                'The import operation to execute.',
            )
            ->addArgument(
                'granularity',
                InputArgument::REQUIRED,
                'The temporal granularity to import.',
            )
            ->addArgument(
                'from',
                InputArgument::OPTIONAL,
                'The start date (Y-m-d).',
            )
            ->addArgument(
                'to',
                InputArgument::OPTIONAL,
                'The end date (Y-m-d).',
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $request = $this->buildRequest($input, $io);

        if (null === $request) {
            return Command::INVALID;
        }

        $context = $this->buildContext($request);

        $this->logger->info('Starting observation import.', $context);

        $coordinator = $this->determineCoordinator($request->operation);

        try {
            $recordsProcessed = $this->applicationCoordinator->coordinate($request, $coordinator);
        } catch (\Throwable $exception) {
            $this->logger->error(
                'Observation import failed.',
                [
                    ...$context,
                    'exception' => $exception,
                ],
            );

            $io->error('Observation import failed.');

            return Command::FAILURE;
        }

        $this->logger->info(
            'Observation import completed.',
            [
                ...$context,
                'records_processed' => $recordsProcessed,
            ],
        );

        $io->success(\sprintf('Observation import completed. %d records processed.', $recordsProcessed));

        return Command::SUCCESS;
    }

    private function buildRequest(InputInterface $input, SymfonyStyle $io): ?ExecutionContext
    {
        [$type, $operation, $granularity, $from, $to] = $this->getInputArguments($input);

        if (
            !\is_string($type)
            || !\is_string($operation)
            || !\is_string($granularity)
            || (null !== $from && !\is_string($from))
            || (null !== $to && !\is_string($to))
        ) {
            return $this->reportValidationError($io, 'Invalid observation import arguments. Expected strings for import type and granularity, and optional strings for dates.');
        }

        if (null === ImportType::tryFrom($type)) {
            return $this->reportValidationError($io, \sprintf('Invalid observation import type "%s".', $type));
        }

        if (null === TemporalGranularity::tryFrom($granularity)) {
            return $this->reportValidationError($io, \sprintf('Invalid temporal granularity "%s".', $granularity));
        }
        if (null === ImportOperation::tryFrom($operation)) {
            return $this->reportValidationError($io, \sprintf('Invalid observation import operation "%s".', $type));
        }

        $this->requestedStart = $from;
        $this->requestedEnd = $to;

        return ExecutionContext::create(
            type: ImportType::from($type),
            operation: ImportOperation::from($operation),
            granularity: TemporalGranularity::from($granularity),
            requestedFrom: null !== $from ? DateConverter::fromString($from, 'UTC') : null,
            requestedTo: null !== $to ? DateConverter::fromString($to, 'UTC') : null,
        );
    }

    /**
     * @return array{mixed, mixed, mixed, mixed, mixed}
     */
    private function getInputArguments(InputInterface $input): array
    {
        return [
            $input->getArgument('import-type'),
            $input->getArgument('import-operation'),
            $input->getArgument('granularity'),
            $input->getArgument('from'),
            $input->getArgument('to'),
        ];
    }

    private function reportValidationError(SymfonyStyle $io, string $message): null
    {
        $io->error($message);

        $this->logger->warning($message);

        return null;
    }

    /**
     * @return ContextData
     */
    private function buildContext(ExecutionContext $request): array
    {
        return [
            'import_type' => $request->type->value,
            'import_operation' => $request->operation->value,
            'granularity' => $request->granularity->value,
            'requested_from' => $this->requestedStart,
            'requested_to' => $this->requestedEnd,
        ];
    }

    private function determineCoordinator(ImportOperation $operation): CoordinatorInterface
    {
        if (ImportOperation::REFERENCE_SYNC === $operation) {
            return $this->monitorCatalogCoordinator;
        }

        return $this->observationImportCoordinator;
    }
}
