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
            CREATE TABLE import_runs (
                id UUID NOT NULL,
                granularity VARCHAR(10) DEFAULT NULL,
                status VARCHAR(10) NOT NULL,
                type VARCHAR(20) NOT NULL,
                operation VARCHAR(30) NOT NULL,
                records_processed INTEGER DEFAULT 0 NOT NULL,
                requested_from TIMESTAMP(0) WITH TIME ZONE NOT NULL,
                requested_to TIMESTAMP(0) WITH TIME ZONE NOT NULL,
                started_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
                finished_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL,
                error_message TEXT DEFAULT NULL,
                PRIMARY KEY(id),

                CONSTRAINT CHK_IMPORT_RUNS_RECORDS_PROCESSED
                    CHECK (records_processed >= 0),

                CONSTRAINT CHK_IMPORT_RUNS_REQUESTED_PERIOD
                    CHECK (requested_from < requested_to)
            )
        ');

        $this->addSql('
            CREATE INDEX IDX_IMPORT_RUNS_OPERATION_STATUS_REQUESTED_TO
            ON import_runs (operation, status, requested_to DESC)
        ');

        $this->addSql('
            CREATE TABLE cities (
                id UUID NOT NULL,
                name VARCHAR(255) NOT NULL,
                created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
                updated_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL,
                PRIMARY KEY(id)
            )
        ');

        $this->addSql('CREATE UNIQUE INDEX UNIQ_CITIES_NAME ON cities (name)');

        $this->addSql('
             CREATE TABLE sampling_points (
                 id UUID NOT NULL,
                 external_id VARCHAR(255) NOT NULL,
                 city_id UUID NOT NULL,
                 created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
                 PRIMARY KEY(id)
             )
        ');

        $this->addSql('CREATE UNIQUE INDEX UNIQ_SAMPLING_POINTS_EXTERNAL_ID ON sampling_points (external_id)');

        $this->addSql('CREATE INDEX IDX_SAMPLING_POINTS_CITY_ID ON sampling_points (city_id)');

        $this->addSql('
             ALTER TABLE sampling_points
             ADD CONSTRAINT FK_SAMPLING_POINTS_CITY
             FOREIGN KEY (city_id)
             REFERENCES cities (id)
        ');

        $this->addSql('
             CREATE TABLE pollutants (
                 id UUID NOT NULL,
                 external_id VARCHAR(255) NOT NULL,
                 scientific_name VARCHAR(255) NOT NULL,
                 abbreviation VARCHAR(10) NOT NULL,
                 created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
                 updated_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL,
                 PRIMARY KEY(id)
             )
        ');

        $this->addSql('CREATE UNIQUE INDEX UNIQ_POLLUTANTS_EXTERNAL_ID ON pollutants (external_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_POLLUTANTS_ABBREVIATION ON pollutants (abbreviation)');

        $this->addSql('
            CREATE TABLE measurements (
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
                sampling_start TIMESTAMP(0) WITH TIME ZONE NOT NULL,
                sampling_end TIMESTAMP(0) WITH TIME ZONE NOT NULL,
                created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
                PRIMARY KEY (id),

                CONSTRAINT FK_MEASUREMENTS_SAMPLING_POINT
                    FOREIGN KEY (sampling_point_id)
                    REFERENCES sampling_points (id),

                CONSTRAINT FK_MEASUREMENTS_POLLUTANT
                    FOREIGN KEY (pollutant_id)
                    REFERENCES pollutants (id),

                CONSTRAINT CHK_MEASUREMENTS_SAMPLING_PERIOD
                    CHECK (sampling_end > sampling_start),

                CONSTRAINT UNIQ_MEASUREMENTS_SAMPLING_POINT_POLLUTANT_PERIOD
                    UNIQUE (
                        sampling_point_id,
                        pollutant_id,
                        granularity,
                        sampling_start,
                        sampling_end
                )
            )
        ');

        $this->addSql('CREATE INDEX IDX_MEASUREMENTS_POLLUTANT ON measurements (pollutant_id)');

        $this->addSql('
            CREATE TABLE city_air_quality_averages (
                id UUID NOT NULL,
                city_id UUID NOT NULL,
                dominant_pollutant_id UUID NOT NULL,
                source_origin VARCHAR(255) NOT NULL,
                source_derivation VARCHAR(10) NOT NULL,
                category_name VARCHAR(13) NOT NULL,
                category_sub_index SMALLINT NOT NULL,
                average_concentration_unit VARCHAR(16) NOT NULL,
                average_concentration_value NUMERIC(22, 18) NOT NULL,
                granularity VARCHAR(10) NOT NULL,
                measured_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
                created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
                PRIMARY KEY (id),

                CONSTRAINT UNIQ_CITY_AIR_QUALITY_AVERAGES_PERIOD
                    UNIQUE (city_id, granularity, measured_at),

                CONSTRAINT FK_CITY_AIR_QUALITY_AVERAGES_CITY
                    FOREIGN KEY (city_id) REFERENCES cities (id),

                CONSTRAINT FK_CITY_AIR_QUALITY_AVERAGES_POLLUTANT
                    FOREIGN KEY (dominant_pollutant_id) REFERENCES pollutants (id)
            )
        ');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException();
    }
}
