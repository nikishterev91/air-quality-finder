LOAD postgres;

ATTACH '' AS source (
    TYPE postgres,
    READ_ONLY
);

CREATE TEMP TABLE archive_batch AS
SELECT *
FROM source.public.city_air_quality_averages
WHERE measured_at < TIMESTAMPTZ '{{CUTOFF}}';

COPY archive_batch
    TO '{{FILE}}'
(FORMAT PARQUET, COMPRESSION ZSTD);

SELECT COUNT(*) FROM archive_batch;

DETACH source;
