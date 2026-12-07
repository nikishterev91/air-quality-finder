<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea\Downloader;

use App\AirQualityFinder\Application\Utilities\Date;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea\EeaDataSource;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea\Exception\EeaDownloadException;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * @phpstan-import-type OptionsPayload from EeaDataSource
 */
final readonly class EeaFileDownloader
{
    private const string HTTP_METHOD = 'POST';

    private const string HTTP_URL = 'https://eeadmz1-downloads-api-appservice.azurewebsites.net/ParquetFile';

    public function __construct(
        private HttpClientInterface $httpClient,
        private string $targetDirectory,
    ) {
    }

    /**
     * @param OptionsPayload $options
     *
     * @throws EeaDownloadException
     */
    public function download(array $options): string
    {
        if (
            !\is_dir($this->targetDirectory)
            && !\mkdir($this->targetDirectory, 0750, true)
            && !\is_dir($this->targetDirectory)
        ) {
            throw EeaDownloadException::create(\sprintf('Unable to create directory "%s".', $this->targetDirectory));
        }

        try {
            $response = $this->httpClient->request(self::HTTP_METHOD, self::HTTP_URL, $options);

            $statusCode = $response->getStatusCode();
        } catch (TransportExceptionInterface $exception) {
            throw EeaDownloadException::create(\sprintf('Failed to execute request against the EEA API. Method: %s. URL: %s.', self::HTTP_METHOD, self::HTTP_URL), $exception);
        }

        if (200 !== $statusCode) {
            $response->cancel();

            throw EeaDownloadException::create(\sprintf('EEA API returned unexpected HTTP status code "%d".', $statusCode));
        }

        try {
            $randomSuffix = \bin2hex(\random_bytes(4));
        } catch (\Random\RandomException $exception) {
            $response->cancel();

            throw EeaDownloadException::create('Unable to generate a unique filename.', $exception);
        }

        $filename = \sprintf(
            'observations-%s-%s.zip',
            Date::now()->format('YmdHis'),
            $randomSuffix
        );

        $targetPath = $this->targetDirectory.DIRECTORY_SEPARATOR.$filename;
        $temporaryPath = $targetPath.'.part';

        $file = \fopen($temporaryPath, 'wb');

        if (false === $file) {
            $response->cancel();

            throw EeaDownloadException::create(\sprintf('Unable to open file "%s" for writing.', $temporaryPath));
        }

        try {
            try {
                foreach ($this->httpClient->stream($response) as $chunk) {
                    if ($chunk->isTimeout()) {
                        throw EeaDownloadException::create('Timed out while downloading EEA data.');
                    }

                    $content = $chunk->getContent();
                    $length = \strlen($content);
                    $offset = 0;

                    while ($offset < $length) {
                        $written = \fwrite($file, \substr($content, $offset));

                        if (false === $written || 0 === $written) {
                            throw EeaDownloadException::create('Failed to write downloaded EEA data.');
                        }

                        $offset += $written;
                    }
                }

                if (!\fflush($file)) {
                    throw EeaDownloadException::create('Failed to flush downloaded EEA data to disk.');
                }
            } finally {
                if (!\fclose($file)) {
                    throw EeaDownloadException::create('Failed to close downloaded EEA file.');
                }
            }

            if (!\rename($temporaryPath, $targetPath)) {
                throw EeaDownloadException::create(\sprintf('Unable to move downloaded archive to "%s".', $targetPath));
            }

            return $targetPath;
        } catch (\Throwable $exception) {
            @\unlink($temporaryPath);

            if ($exception instanceof EeaDownloadException) {
                throw $exception;
            }

            throw EeaDownloadException::create('Failed to execute downloading process for  EEA data.', $exception);
        }
    }
}
