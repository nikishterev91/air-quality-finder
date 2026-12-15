<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Scheduling;

use App\AirQualityFinder\Infrastructure\Monitoring\DataFreshness;
use Psr\Log\LoggerInterface;
use Sentry\CheckInStatus;
use Sentry\MonitorConfig;
use Sentry\MonitorSchedule;
use Sentry\State\HubInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Process\Process;
use Symfony\Component\Scheduler\Attribute\AsCronTask;

#[AsCronTask(self::CRON_EXPRESSION, timezone: self::TIMEZONE)]
final readonly class ScheduledImport
{
    public const string CRON_EXPRESSION = '10 30 * * *';
    public const string TIMEZONE = 'Europe/Sofia';

    public function __construct(
        private HubInterface $sentry,
        private DataFreshness $freshness,
        private LoggerInterface $logger,
        #[Autowire('%kernel.project_dir%')]
        private string $projectDirectory,
        #[Autowire('%env(SENTRY_IMPORT_MONITOR_SLUG)%')]
        private string $monitorSlug,
        #[Autowire('%env(int:IMPORT_MAX_RUNTIME_MINUTES)%')]
        private int $maxRuntimeMinutes,
    ) {
        if ($maxRuntimeMinutes <= 0) {
            throw new \InvalidArgumentException('The import runtime must be positive minutes.');
        }
    }

    public function __invoke(): void
    {
        $dataDirectory = $this->projectDirectory.'/var/data';
        if (!\is_dir($dataDirectory) && !\mkdir($dataDirectory, 0750, true) && !\is_dir($dataDirectory)) {
            throw new \RuntimeException('Cannot create the import working directory.');
        }

        $lock = \fopen($dataDirectory.'/import.lock', 'c+');
        if (false === $lock) {
            throw new \RuntimeException('Cannot open the import lock.');
        }

        if (!\flock($lock, \LOCK_EX | \LOCK_NB)) {
            \fclose($lock);
            $this->logger->warning('Scheduled update skipped: another import holds the lock.');

            return;
        }

        $started = \microtime(true);
        $status = CheckInStatus::error();
        $checkInId = null;

        try {
            $checkInId = $this->sentry->captureCheckIn(
                $this->monitorSlug,
                CheckInStatus::inProgress(),
                monitorConfig: new MonitorConfig(
                    MonitorSchedule::crontab(self::CRON_EXPRESSION),
                    checkinMargin: 5,
                    maxRuntime: $this->maxRuntimeMinutes,
                    timezone: self::TIMEZONE,
                    failureIssueThreshold: 1,
                    recoveryThreshold: 1,
                ),
            );

            foreach (['reference_sync', 'hourly_import', 'daily_sub_index_modelling', 'city_air_quality_aggregation', 'archiving'] as $operation) {
                $process = new Process([
                    \PHP_BINARY, 'bin/console', 'app:air-quality:execute-context',
                    '--no-interaction', 'daily_sync', $operation,
                ], $this->projectDirectory);
                $process->setTimeout(\max(1.0, $this->maxRuntimeMinutes * 60 - (\microtime(true) - $started)));
                $process->mustRun(static function (string $type, string $buffer): void {
                    \fwrite(Process::ERR === $type ? \STDERR : \STDOUT, $buffer);
                });
            }

            $freshness = $this->freshness->check();
            if ('ok' !== $freshness['status']) {
                throw new \RuntimeException('The update completed but source measurements or successful imports are stale.');
            }

            if (false === \file_put_contents($dataDirectory.'/last-successful-sync', \gmdate('Y-m-d\TH:i:s\Z')."\n")) {
                throw new \RuntimeException('Cannot record the successful update.');
            }

            $status = CheckInStatus::ok();
            $this->logger->info('Scheduled update completed.', $freshness);
        } catch (\Throwable $exception) {
            $this->logger->error('Scheduled update failed.', ['exception' => $exception]);
            throw $exception;
        } finally {
            try {
                $this->sentry->captureCheckIn($this->monitorSlug, $status, \microtime(true) - $started, checkInId: $checkInId);
            } finally {
                \flock($lock, \LOCK_UN);
                \fclose($lock);
            }
        }
    }
}
