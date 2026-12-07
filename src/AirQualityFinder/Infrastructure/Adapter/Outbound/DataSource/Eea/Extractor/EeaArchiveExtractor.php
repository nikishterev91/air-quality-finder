<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea\Extractor;

use App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea\Exception\EeaArchiveExtractionException;

final readonly class EeaArchiveExtractor
{
    public function __construct(
        private string $targetDirectory,
    ) {
    }

    /**
     * @return non-empty-list<non-empty-string>
     *
     * @throws EeaArchiveExtractionException
     */
    public function extract(string $archivePath): array
    {
        $zip = new \ZipArchive();

        $result = $zip->open($archivePath, \ZipArchive::RDONLY);

        if (true !== $result) {
            throw EeaArchiveExtractionException::create(\sprintf('Unable to open ZIP archive "%s".', $archivePath));
        }

        $archiveName = \pathinfo($archivePath, PATHINFO_FILENAME);
        $extractionDirectory = $this->targetDirectory
            .DIRECTORY_SEPARATOR
            .$archiveName;

        if (
            !\is_dir($extractionDirectory)
            && !\mkdir($extractionDirectory, 0750, true)
            && !\is_dir($extractionDirectory)
        ) {
            $zip->close();

            throw EeaArchiveExtractionException::create(\sprintf('Unable to create extraction directory "%s".', $extractionDirectory));
        }

        $extractedFiles = [];

        try {
            for ($index = 0; $index < $zip->numFiles; ++$index) {
                $entryName = $zip->getNameIndex($index);

                if (false === $entryName) {
                    continue;
                }

                $normalizedName = \str_replace('\\', '/', $entryName);

                if ('parquet' !== \strtolower(
                    \pathinfo($normalizedName, PATHINFO_EXTENSION),
                )) {
                    continue;
                }

                if (
                    \str_starts_with($normalizedName, '/')
                    || \preg_match('/^[a-zA-Z]:/', $normalizedName)
                    || \in_array('..', \explode('/', $normalizedName), true)
                ) {
                    throw EeaArchiveExtractionException::create(\sprintf('Unsafe path found in ZIP archive: "%s".', $entryName));
                }

                $filename = \sprintf(
                    '%04d-%s',
                    $index,
                    \basename($normalizedName),
                );

                $targetPath = $extractionDirectory
                    .DIRECTORY_SEPARATOR
                    .$filename;

                $input = $zip->getStream($entryName);

                if (false === $input) {
                    throw EeaArchiveExtractionException::create(\sprintf('Unable to read ZIP entry "%s".', $entryName));
                }

                $output = \fopen($targetPath, 'wb');

                if (false === $output) {
                    \fclose($input);

                    throw EeaArchiveExtractionException::create(\sprintf('Unable to create extracted file "%s".', $targetPath));
                }

                try {
                    $copiedBytes = \stream_copy_to_stream($input, $output);

                    if (false === $copiedBytes) {
                        throw EeaArchiveExtractionException::create(\sprintf('Failed to extract ZIP entry "%s".', $entryName));
                    }
                } finally {
                    \fclose($input);
                    \fclose($output);
                }

                $extractedFiles[] = $targetPath;
            }
        } catch (\Throwable $exception) {
            foreach ($extractedFiles as $extractedFile) {
                @\unlink($extractedFile);
            }

            throw EeaArchiveExtractionException::create('Unable to extract ZIP archive.', $exception);
        } finally {
            $zip->close();
        }

        if ([] === $extractedFiles) {
            throw EeaArchiveExtractionException::create(\sprintf('No Parquet files found in ZIP archive "%s".', $archivePath));
        }

        return $extractedFiles;
    }
}
