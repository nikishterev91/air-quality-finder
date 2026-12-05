<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea\Api;

use App\AirQualityFinder\Application\Contract\Adapter\ApiClientCatalogInterface;
use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\MonitoringCatalogItems;
use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;
use App\AirQualityFinder\Infrastructure\DataSource\Eea\Exception\EeaApiRequestClientException;
use App\AirQualityFinder\Infrastructure\DataSource\Eea\Exception\EeaApiResponseClientException;
use App\AirQualityFinder\Infrastructure\Utilities\ViolationListFormater;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * @phpstan-import-type CityResponsePayload          from EeaResponseValidator
 * @phpstan-import-type SamplingPointResponsePayload from EeaResponseValidator
 * @phpstan-import-type PollutantResponsePayload     from EeaResponseValidator
 *
 * @phpstan-type CitySamplingPointData array{
 *     localid: non-empty-string,
 *     cityName: non-empty-string
 * }
 */
final readonly class EeaApiClient implements ApiClientCatalogInterface
{
    private const string POST_HTTP_METHOD = 'POST';
    private const string GET_HTTP_METHOD = 'GET';
    private const string HTTP_CITY_URL = 'https://eeadmz1-downloads-api-appservice.azurewebsites.net/City';
    private const string HTTP_CITY_SAMPLING_POINT_URL = 'https://eeadmz1-downloads-api-appservice.azurewebsites.net/City/GetCountryCitySpos';
    private const string HTTP_POLLUTANT_URL = 'https://eeadmz1-downloads-api-appservice.azurewebsites.net/Pollutant';

    public function __construct(
        private HttpClientInterface $httpClient,
        private EeaResponseValidator $validator,
    ) {
    }

    /**
     * @throws \JsonException
     * @throws EeaApiRequestClientException
     * @throws EeaApiResponseClientException
     */
    public function fetch(): MonitoringCatalogItems
    {
        $cityData = $this->fetchCities();
        $recognizedPollutants = \array_column(PollutantAbbreviation::cases(), 'value');

        $samplingPointData = [];

        foreach ($cityData as $city) {
            $cityName = $city['cityName'];

            foreach ($this->fetchSamplingPointsForCity($cityName, $recognizedPollutants) as $samplingPoint) {
                $samplingPointData[] = [
                    ...$samplingPoint,
                    'cityName' => $cityName,
                ];
            }
        }

        $pollutantData = $this->fetchPollutants();
        $filteredPollutants = $this->filterSupportedPollutants($recognizedPollutants, $pollutantData);

        return EeaMonitoringCatalogMapper::map($cityData, $samplingPointData, $filteredPollutants);
    }

    /**
     * @return list<CityResponsePayload>
     *
     * @throws \JsonException
     * @throws EeaApiRequestClientException
     * @throws EeaApiResponseClientException
     */
    private function fetchCities(): array
    {
        try {
            $response = $this->executeRequest(
                self::POST_HTTP_METHOD,
                self::HTTP_CITY_URL,
                [
                    'json' => ['BG'],
                ]
            );

            $cityData = $this->parseResponse($response, self::POST_HTTP_METHOD, self::HTTP_CITY_URL);

            $this->validator->validateCities($cityData);
        } catch (ValidationFailedException $exception) {
            throw EeaApiResponseClientException::create(\sprintf('The EEA API returned an invalid city catalog response. Validation failed: %s', \json_encode(ViolationListFormater::format($exception->getViolations()), JSON_THROW_ON_ERROR)), $exception);
        }

        return $cityData;
    }

    /**
     * @param non-empty-string                                $cityName
     * @param non-empty-list<value-of<PollutantAbbreviation>> $pollutants
     *
     * @return list<SamplingPointResponsePayload>
     *
     * @throws \JsonException
     * @throws EeaApiResponseClientException
     */
    private function fetchSamplingPointsForCity(string $cityName, array $pollutants): array
    {
        try {
            $response = $this->executeRequest(
                self::POST_HTTP_METHOD,
                self::HTTP_CITY_SAMPLING_POINT_URL,
                [
                    'json' => [
                        'countries' => ['BG'],
                        'cities' => [$cityName],
                        'pollutants' => $pollutants,
                        'compress' => true,
                    ],
                ]
            );

            $samplingPointData = $this->parseResponse($response, self::POST_HTTP_METHOD, self::HTTP_CITY_SAMPLING_POINT_URL);

            $this->validator->validateSamplingPointsForCity($samplingPointData);
        } catch (ValidationFailedException $exception) {
            throw EeaApiResponseClientException::create(\sprintf('The EEA API returned an invalid sampling point catalog response for city "%s". Validation failed: %s', $cityName, \json_encode(ViolationListFormater::format($exception->getViolations()), JSON_THROW_ON_ERROR)), $exception);
        }

        return $samplingPointData;
    }

    /**
     * @return list<PollutantResponsePayload>
     *
     * @throws \JsonException
     * @throws EeaApiResponseClientException
     */
    private function fetchPollutants(): array
    {
        try {
            $response = $this->executeRequest(self::GET_HTTP_METHOD, self::HTTP_POLLUTANT_URL);
            $pollutantData = $this->parseResponse($response, self::GET_HTTP_METHOD, self::HTTP_POLLUTANT_URL);

            $this->validator->validatePollutants($pollutantData);
        } catch (ValidationFailedException $exception) {
            throw EeaApiResponseClientException::create(\sprintf('The EEA API returned an invalid pollutant catalog response. Validation failed: %s', \json_encode(ViolationListFormater::format($exception->getViolations()), JSON_THROW_ON_ERROR)), $exception);
        }

        return $pollutantData;
    }

    /**
     * @param non-empty-list<value-of<PollutantAbbreviation>> $recognizedPollutants
     * @param list<PollutantResponsePayload>                  $pollutantData
     *
     * @return list<PollutantResponsePayload>
     */
    private function filterSupportedPollutants(array $recognizedPollutants, array $pollutantData): array
    {
        $supported = \array_fill_keys($recognizedPollutants, true);

        $filtered = \array_filter(
            $pollutantData,
            static fn (array $data): bool => isset($supported[$data['notation']])
        );

        return \array_values($filtered);
    }

    /**
     * @param non-empty-string     $url
     * @param non-empty-string     $method
     * @param array<string, mixed> $options
     *
     * @throws EeaApiRequestClientException
     */
    private function executeRequest(string $method, string $url, array $options = []): ResponseInterface
    {
        try {
            return $this->httpClient->request($method, $url, $options);
        } catch (TransportExceptionInterface $exception) {
            throw EeaApiRequestClientException::create(\sprintf('Failed to execute request against the EEA API. Method: %s. URL: %s.', $method, $url), $exception);
        }
    }

    /**
     * @param non-empty-string $url
     * @param non-empty-string $method
     *
     * @return array<array-key, mixed>
     *
     * @throws EeaApiRequestClientException
     */
    private function parseResponse(ResponseInterface $response, string $method, string $url): array
    {
        try {
            return $response->toArray();
        } catch (TransportExceptionInterface|HttpExceptionInterface|DecodingExceptionInterface $exception) {
            throw EeaApiRequestClientException::create(\sprintf('Failed to parse response from the EEA API. Method: %s. URL: %s.', $method, $url), $exception);
        }
    }
}
