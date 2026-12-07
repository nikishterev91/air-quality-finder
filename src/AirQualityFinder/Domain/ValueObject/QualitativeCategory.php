<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\ValueObject;

use App\AirQualityFinder\Domain\Enum\QualitativeName;
use App\AirQualityFinder\Domain\Enum\QualitativeSubIndex;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Embeddable]
final readonly class QualitativeCategory
{
    #[ORM\Column(length: 14, enumType: QualitativeName::class)]
    private QualitativeName $name;

    #[ORM\Column(type: Types::SMALLINT, enumType: QualitativeSubIndex::class)]
    private QualitativeSubIndex $subIndex;

    private function __construct(
        QualitativeName $name,
        QualitativeSubIndex $value,
    ) {
        $this->name = $name;
        $this->subIndex = $value;
    }

    public static function create(QualitativeName $name, QualitativeSubIndex $subIndex): self
    {
        return new self($name, $subIndex);
    }

    public function getName(): QualitativeName
    {
        return $this->name;
    }

    public function getSubIndex(): QualitativeSubIndex
    {
        return $this->subIndex;
    }
}
