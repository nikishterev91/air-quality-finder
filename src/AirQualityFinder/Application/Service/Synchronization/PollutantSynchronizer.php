<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\Synchronization;

use App\AirQualityFinder\Application\Contract\Adapter\FlusherInterface;
use App\AirQualityFinder\Application\Contract\Adapter\PollutantRepositoryInterface;
use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\Pollutant\PollutantCatalogItems;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Domain\DTO\PollutantMetadata;
use App\AirQualityFinder\Domain\Entity\Pollutant;

final readonly class PollutantSynchronizer
{
    public function __construct(
        private PollutantRepositoryInterface $pollutantRepository,
        private FlusherInterface $flusher,
    ) {
    }

    /**
     * @throws ApplicationException
     */
    public function synchronize(PollutantCatalogItems $catalog): int
    {
        $existingPollutants = $this->pollutantRepository->findAll();

        $pollutantsByAbbreviation = [];

        foreach ($existingPollutants as $pollutant) {
            $pollutantsByAbbreviation[$pollutant->getAbbreviation()->value] = $pollutant;
        }

        $recordsProcessed = 0;

        foreach ($catalog->items as $item) {
            $abbreviation = $item->abbreviation->value;
            if (!isset($pollutantsByAbbreviation[$abbreviation])) {
                $metadata = PollutantMetadata::create(
                    externalId: $item->externalId,
                    abbreviation: $item->abbreviation
                );

                $pollutant = Pollutant::create($metadata);

                $this->flusher->persist($pollutant);

                $pollutantsByAbbreviation[$abbreviation] = $pollutant;
                ++$recordsProcessed;
            }

            $pollutant = $pollutantsByAbbreviation[$abbreviation];

            if ($item->externalId === $pollutant->getExternalId()) {
                continue;
            }

            $pollutant->setExternalId($item->externalId);
            ++$recordsProcessed;
        }

        if ($recordsProcessed > 0) {
            $this->flusher->flush();
        }

        return $recordsProcessed;
    }
}
