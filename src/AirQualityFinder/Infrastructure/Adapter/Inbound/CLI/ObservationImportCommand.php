<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Inbound\CLI;

use App\AirQualityFinder\Application\Contract\Service\ObservationImporterInterface;
use App\AirQualityFinder\Application\DTO\Input\ObservationImportRequest;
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
 *    granularity: value-of<TemporalGranularity>,
 *    requested_from: \DateTimeImmutable|null,
 *    requested_to: \DateTimeImmutable|null,
 * }
 */
#[AsCommand(
    name: 'app:air-quality:observations-import',
    description: 'Import air quality observations.',
    hidden: false,
)]
final class ObservationImportCommand extends Command
{
    public function __construct(
        private readonly ObservationImporterInterface $observationImporter,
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

        try {
            $recordsProcessed = $this->observationImporter->import($request);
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

    private function buildRequest(InputInterface $input, SymfonyStyle $io): ?ObservationImportRequest
    {
        [$type, $granularity, $from, $to] = $this->getInputArguments($input);

        if (
            !\is_string($type)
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

        return ObservationImportRequest::create(
            type: ImportType::from($type),
            granularity: TemporalGranularity::from($granularity),
            requestedFrom: null !== $from ? DateConverter::fromString($from, 'UTC') : null,
            requestedTo: null !== $to ? DateConverter::fromString($to, 'UTC') : null,
        );
    }

    /**
     * @return array{mixed, mixed, mixed, mixed}
     */
    private function getInputArguments(InputInterface $input): array
    {
        return [
            $input->getArgument('import-type'),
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
    private function buildContext(ObservationImportRequest $request): array
    {
        return [
            'import_type' => $request->type->value,
            'granularity' => $request->granularity->value,
            'requested_from' => $request->requestedFrom,
            'requested_to' => $request->requestedTo,
        ];
    }
}
