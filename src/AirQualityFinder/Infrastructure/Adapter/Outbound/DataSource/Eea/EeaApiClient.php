<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea;

use App\AirQualityFinder\Application\Contract\Adapter\ApiClientCatalogInterface;
use App\AirQualityFinder\Application\DTO\Payload\SamplingPointCatalogItem;
use App\AirQualityFinder\Application\DTO\Payload\SamplingPointCatalogItems;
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
 * @phpstan-import-type CityResponsePayload from EeaResponseValidator
 */
final readonly class EeaApiClient implements ApiClientCatalogInterface
{
    private const string POST_HTTP_METHOD = 'POST';
    private const string HTTP_CITY_URL = 'https://eeadmz1-downloads-api-appservice.azurewebsites.net/City';
    private const string HTTP_CITY_SAMPLING_POINT_URL = 'https://eeadmz1-downloads-api-appservice.azurewebsites.net/City/GetCountryCitySpos';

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
    public function fetch(): SamplingPointCatalogItems
    {
        $cityData = $this->fetchCities();
        $pollutants = \array_column(PollutantAbbreviation::cases(), 'value');

        $items = [];

        foreach ($cityData as $city) {
            \array_push($items, ...$this->fetchSamplingPointsForCity($city['cityName'], $pollutants));
        }

        return SamplingPointCatalogItems::create($items);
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
                self::HTTP_CITY_URL,
                [
                    'json' => ['BG'],
                ]
            );

            $cityData = $this->parseResponse($response, self::HTTP_CITY_URL);

            $this->validator->validateCityPayload($cityData);
        } catch (ValidationFailedException $exception) {
            throw EeaApiResponseClientException::create(\sprintf('The EEA API returned an invalid city catalog response. Validation failed: %s', \json_encode(ViolationListFormater::format($exception->getViolations()), JSON_THROW_ON_ERROR)), $exception);
        }

        return $cityData;
    }

    /**
     * @param non-empty-string                                $cityName
     * @param non-empty-list<value-of<PollutantAbbreviation>> $pollutants
     *
     * @return list<SamplingPointCatalogItem>
     *
     * @throws \JsonException
     * @throws EeaApiResponseClientException
     */
    private function fetchSamplingPointsForCity(string $cityName, array $pollutants): array
    {
        try {
            $response = $this->executeRequest(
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

            $samplingPointData = $this->parseResponse($response, self::HTTP_CITY_SAMPLING_POINT_URL);

            $this->validator->validateSamplingPointsForCity($samplingPointData);
        } catch (ValidationFailedException $exception) {
            throw EeaApiResponseClientException::create(\sprintf('The EEA API returned an invalid sampling point catalog response for city "%s". Validation failed: %s', $cityName, \json_encode(ViolationListFormater::format($exception->getViolations()), JSON_THROW_ON_ERROR)), $exception);
        }

        $items = [];

        foreach ($samplingPointData as $samplingPoint) {
            $items[] = SamplingPointCatalogItem::create(
                externalId: $samplingPoint['localid'],
                cityName: $cityName,
            );
        }

        return $items;
    }

    /**
     * @param non-empty-string     $url
     * @param array<string, mixed> $options
     *
     * @throws EeaApiRequestClientException
     */
    private function executeRequest(string $url, array $options = []): ResponseInterface
    {
        try {
            return $this->httpClient->request(self::POST_HTTP_METHOD, $url, $options);
        } catch (TransportExceptionInterface $exception) {
            throw EeaApiRequestClientException::create(\sprintf('Failed to execute request against the EEA API. Method: %s. URL: %s.', self::POST_HTTP_METHOD, $url), $exception);
        }
    }

    /**
     * @param non-empty-string $url
     *
     * @return array<array-key, mixed>
     *
     * @throws EeaApiRequestClientException
     */
    private function parseResponse(ResponseInterface $response, string $url): array
    {
        try {
            return $response->toArray();
        } catch (TransportExceptionInterface|HttpExceptionInterface|DecodingExceptionInterface $exception) {
            throw EeaApiRequestClientException::create(\sprintf('Failed to parse response from the EEA API. Method: %s. URL: %s.', self::POST_HTTP_METHOD, $url), $exception);
        }
    }
}
