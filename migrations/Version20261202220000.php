<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the initial air quality finder database schema';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('
            CREATE TABLE city (
                id UUID NOT NULL,
                name VARCHAR(255) NOT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
                PRIMARY KEY(id)
            )
        ');

        $this->addSql('CREATE UNIQUE INDEX UNIQ_CITY_NAME ON city (name)');

        $this->addSql('
             CREATE TABLE sampling_point (
                 id UUID NOT NULL,
                 external_id VARCHAR(255) NOT NULL,
                 city_id UUID NOT NULL,
                 created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                 PRIMARY KEY(id)
             )
        ');

        $this->addSql('CREATE UNIQUE INDEX UNIQ_SAMPLING_POINT_EXTERNA_ID ON sampling_point (external_id)');

        $this->addSql('CREATE INDEX IDX_SAMPLING_POINT_CITY_ID ON sampling_point (city_id)');

        $this->addSql('
             ALTER TABLE sampling_point
             ADD CONSTRAINT FK_SAMPLING_POINT_CITY
             FOREIGN KEY (city_id)
             REFERENCES city (id)
        ');

        $this->addSql('
             CREATE TABLE pollutant (
                 id UUID NOT NULL,
                 external_id VARCHAR(255) NOT NULL,
                 scientific_name VARCHAR(255) NOT NULL,
                 abbreviation VARCHAR(10) NOT NULL,
                 created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                 updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
                 PRIMARY KEY(id)
             )
        ');

        $this->addSql('CREATE UNIQUE INDEX UNIQ_POLLUTANT_EXTERNAL_ID ON pollutant (external_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_POLLUTANT_ABBREVIATION_ID ON pollutant (abbreviation)');

        $this->addSql('
            CREATE TABLE measurement (
                id UUID NOT NULL,
                concentration_unit VARCHAR(16) NOT NULL,
                concentration_value NUMERIC(22, 18) NOT NULL,
                granularity VARCHAR(10) NOT NULL,
                status VARCHAR(22) NOT NULL,
                source_origin VARCHAR(255) NOT NULL,
                source_derivation VARCHAR(10) NOT NULL,
                category_name VARCHAR(13) NOT NULL,
                category_sub_index SMALLINT NOT NULL,
                sampling_point_id UUID NOT NULL,
                pollutant_id UUID NOT NULL,
                sampling_start TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                sampling_end TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY (id),

                CONSTRAINT FK_MEASUREMENT_SAMPLING_POINT
                    FOREIGN KEY (sampling_point_id)
                    REFERENCES sampling_point (id),

                CONSTRAINT FK_MEASUREMENT_POLLUTANT
                    FOREIGN KEY (pollutant_id)
                    REFERENCES pollutant (id),

                CONSTRAINT CHK_MEASUREMENT_SAMPLING_PERIOD
                    CHECK (sampling_end > sampling_start),

                CONSTRAINT UNIQ_MEASUREMENT_POINT_POLLUTANT_PERIOD
                    UNIQUE (
                        sampling_point_id,
                        pollutant_id,
                        granularity,
                        sampling_start,
                        sampling_end
                )
            )
        ');

        $this->addSql('CREATE INDEX IDX_MEASUREMENT_POLLUTANT ON measurement (pollutant_id)');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException();
    }
}
