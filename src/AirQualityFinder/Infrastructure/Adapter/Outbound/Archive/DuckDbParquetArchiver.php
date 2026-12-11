<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Archive;

use App\AirQualityFinder\Application\Contract\Adapter\ArchiveInterface;
use Symfony\Component\Process\Process;

final readonly class DuckDbParquetArchiver implements ArchiveInterface
{
    /** @var non-empty-string */
    private const string MEASUREMENT_ARCHIVING_PROCESS = 'measurement_archiving';

    /** @var non-empty-string */
    private const string AVERAGES_ARCHIVING_PROCESS = 'averages_archiving';

    public function __construct(
        private string $measurementScript,
        private string $averageScript,
        private string $archiveDirectory,
        private string $databaseName,
        private string $databaseUser,
        private string $databasePassword,
    ) {
    }

    /**
     * @throws DuckDbArchivingException
     */
    public function archiveMeasurements(string $before): int
    {
        $filePath = $this->resolveArchivePath(\sprintf(
            'measurements-%s-%s.parquet',
            $before,
            $this->randomBytes(self::MEASUREMENT_ARCHIVING_PROCESS),
        ));

        return $this->executeArchive($this->measurementScript, $before, $filePath);
    }

    /**
     * @throws DuckDbArchivingException
     */
    public function archiveAverages(string $before): int
    {
        $filePath = $this->resolveArchivePath(\sprintf(
            'averages-%s-%s.parquet',
            $before,
            $this->randomBytes(self::AVERAGES_ARCHIVING_PROCESS),
        ));

        return $this->executeArchive($this->averageScript, $before, $filePath);
    }

    /**
     * @throws DuckDbArchivingException
     */
    private function executeArchive(string $script, string $before, string $filePath): int
    {
        if (!\is_dir($this->archiveDirectory) || !\is_writable($this->archiveDirectory)) {
            throw DuckDbArchivingException::create(\sprintf('Archive directory "%s" does not exist or is not writable.', $this->archiveDirectory));
        }

        $sql = $this->getSql($script, $before, $filePath);

        $process = new Process(
            ['duckdb', '-bail', '-list', '-noheader', ':memory:'],
            null,
            [
                'PGHOST' => 'database',
                'PGPORT' => '5432',
                'PGDATABASE' => $this->databaseName,
                'PGUSER' => $this->databaseUser,
                'PGPASSWORD' => $this->databasePassword,
            ],
            $sql,
            3600,
        );

        try {
            $process->mustRun();
        } catch (\Throwable $exception) {
            throw DuckDbArchivingException::create(\sprintf('DuckDB archival process failed for file "%s".', $filePath), $exception);
        }

        $output = \trim($process->getOutput());

        if (!\ctype_digit($output)) {
            throw DuckDbArchivingException::create(\sprintf('Invalid archival record count. for script "%s" with name "%s"', $script, $filePath));
        }

        if (!\is_file($filePath)) {
            throw DuckDbArchivingException::create(\sprintf('DuckDB completed without creating the expected archive file "%s".', $filePath));
        }

        return (int) $output;
    }

    /**
     * @throws DuckDbArchivingException
     */
    private function getSql(string $script, string $before, string $filePath): string
    {
        $content = \file_get_contents($script);

        if (false === $content) {
            throw DuckDbArchivingException::create(\sprintf('Unable to read archival SQL script "%s".', $script));
        }

        if (
            !\str_contains($content, '{{CUTOFF}}')
            || !\str_contains($content, '{{FILE}}')
        ) {
            throw DuckDbArchivingException::create(\sprintf('Archival SQL script "%s" is missing required placeholders.', $script));
        }

        return \str_replace(
            ['{{CUTOFF}}', '{{FILE}}'],
            [$before, \str_replace("'", "''", $filePath)],
            $content,
        );
    }

    /**
     * @param non-empty-string $process
     *
     * @throws DuckDbArchivingException
     */
    private function randomBytes(string $process): string
    {
        try {
            return \bin2hex(\random_bytes(8));
        } catch (\Random\RandomException $exception) {
            throw DuckDbArchivingException::create(\sprintf('Unable to generate random bytes for process "%s".', $process), $exception);
        }
    }

    private function resolveArchivePath(string $filename): string
    {
        return \sprintf(
            '%s/%s',
            \rtrim($this->archiveDirectory, '/'),
            $filename,
        );
    }
}
