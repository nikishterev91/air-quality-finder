# Clean Air Finder

## Data Sources

### European Environment Agency (EEA)

The application uses publicly available air-quality data from the [European Environment Agency (EEA)](https://www.eea.europa.eu/), an agency of the European Union providing independent environmental information.

The EEA was chosen as the primary source because it provides official air-quality monitoring data reported by European countries, together with monitoring station and pollutant metadata.

The application currently considers:

- Particulate matter (PM2.5)
- Particulate matter (PM10)
- Ozone (O3)
- Nitrogen dioxide (NO2)
- Sulphur dioxide (SO2)

### Why the EEA?

Using the EEA avoids relying on third-party data aggregation services and provides access to the underlying monitoring data and metadata.

This involves more work to collect, map and process the data, but prioritises **data integrity and transparency over integration convenience**.


## Assumptions and Interpretation

My first question when approaching this task was: **What does "clean air" actually mean?**

I found this difficult to define through assumptions alone. Air quality is a scientific subject, and I didn't want to invent my own definition or use arbitrary thresholds to decide which city has the cleanest air.

I needed a reliable, official and measurable basis for the comparison. This led me to the European Environment Agency (EEA) and its air-quality monitoring data.

Working with environmental measurements and interpreting their scientific meaning was one of the more challenging parts of the task.

Rather than treating "cleanest air" as a subjective label, I approached it as a measurable result based on publicly available monitoring data and an explicit air-quality assessment methodology.

# Data Synchronization and Processing

### 1. Monitoring catalog synchronization

The application synchronizes the EEA monitoring catalog, mapping Bulgarian cities to their respective air-quality sampling points and maintaining correlations with external EEA identifiers.

A sampling point can report measurements for one or multiple pollutants.

### 2. Historical daily measurements

Historical daily measurements are imported from the EEA. These datasets contain validated and verified measurement information, organised by pollutant and sampling point.

### 3. Hourly measurements

Hourly measurements are imported for the most recent 12 months and continuously updated through scheduled imports.

The EEA identifies these measurements as preliminary or up-to-date rather than formally verified. To improve data quality, the application applies additional filtering during ingestion, excluding measurements flagged for noise-related issues.

### 4. Air-quality classification and city aggregation

Each measurement is classified according to its pollutant and measured concentration. The classification uses WHO air-quality guidelines as a health-based reference for interpreting long-term exposure.

The application processes EEA-provided daily measurements, daily values derived from hourly measurements, and EEA modelled data to calculate city-level air-quality results.

These results include the average air-quality index, average concentration value and dominant pollutant. They are stored in a dedicated aggregation table.

For implementation details of the external data integration, see the EEA API client under `Infrastructure/Adapter/Outbound/DataSource`.

## Architecture

I aimed to keep the application organised into layers with clear responsibilities and minimal coupling.

- **Infrastructure:** Handles the heavy technical lifting, including external API communication, database persistence, CLI commands, scheduled tasks, and HTTP request handling.
- **Application:** Orchestrates workflows, coordinates services, and executes use cases.
- **Domain:** Holds the air-quality classification rules, measurement integrity, and core business logic, independently of infrastructure and framework concerns.

### Data ingestion flow

When a data synchronization command is executed, the flow is:

1. The CLI entry point in Infrastructure receives the command.
2. The Application layer orchestrates the synchronization workflow.
3. Infrastructure adapters retrieve and map data from the external EEA source.
4. The Application layer coordinates processing and passes the relevant data to the Domain layer.
5. The Domain layer applies business rules and maintains measurement integrity.
6. The processed data returns to the Application layer.
7. Infrastructure repositories handle persistence in the database.

### Client request flow

For client requests, I aimed to keep HTTP request handling and database record retrieval within the same Infrastructure layer.

## Trade-offs

1. **Additional architectural complexity:** I chose a more involved architecture aiming to deliver a functional application rather than a minimal proof of concept. This introduced additional layers, services, and abstractions

2. **Mutability in some application classes:** Ideally, I would have preferred to keep more classes immutable, particularly in the Application layer. However, some architectural and implementation constraints made this impractical, so I accepted mutability where necessary.

3. **EEA data source complexity:** Working with the EEA data source was probably the most challenging part of the project. Understanding the documentation, API structure, and relationships between datasets, cities, sampling points, and measurements took considerable time. Despite these difficulties, I would still choose the EEA as the data source if I were starting the project again, mainly because of its reliability and authoritative European air-quality data.

## Use of AI

I use AI on a daily basis as a learning and development tool, particularly when researching unfamiliar topics, exploring implementation approaches, evaluating naming choices, and reviewing code beyond what static analysis can detect. When I encounter something I don't fully understand, I use it to explore the reasoning behind different solutions rather than simply accepting the first suggestion. This project was no exception.

For this particular project, I used AI mainly for:

- **Frontend development:** Generating the frontend implementation and helping with the overall design.
- **File handling:** Exploring and implementing approaches for downloading, processing, and handling external data files.
- **Deployment:** Setting up the deployment configuration and infrastructure.

I also used AI as a discussion partner for PHPStan type shapes, architectural decisions, Application layer responsibilities, and external dependencies, challenging its suggestions and evaluating them against the requirements and existing codebase.

## What I Would Do With More Time

- **Date handling:** Introduce a dedicated private library for date handling, improving its consistency, responsibilities, and reuse across the application.
- **Testing:** Introduce a private Behat library for functional testing and use PHPUnit for domain-level unit testing, followed by more extensive test coverage across the application.
- **DuckDB integration:** Investigate the possibility of using a PHP DuckDB extension to simplify and improve the processing of external Parquet datasets.
- **Frontend:** Write my own JavaScript and HTML instead of relying on AI-generated frontend implementation, giving me more control over the code and its maintainability.
- **Architecture and implementation:** Revisit some of the architectural and implementation decisions made, addressing existing limitations and improving the overall design.

## Setup

1. Clone the repository:

   ```bash
   git clone https://github.com/nikishterev91/air-quality-finder.git
   cd air-quality-finder
   ```

2. Build the Docker images and start the development environment:

   ```bash
   docker compose -f compose.dev.yaml up -d --build
   ```

3. Create the PostgreSQL database:

   ```bash
   docker compose -f compose.dev.yaml exec app php bin/console doctrine:database:create
   ```

4. Run the database migrations:

   ```bash
   docker compose -f compose.dev.yaml exec app php bin/console doctrine:migrations:migrate --no-interaction
   ```

5. Connect to PostgreSQL using the credentials configured in `.env`:
    - Host: `127.0.0.1`
    - Port: `5432`
    - Database: value of `POSTGRES_DB`
    - Username: value of `POSTGRES_USER`
    - Password: value of `POSTGRES_PASSWORD`

    <br>

6. Access the application:

   [http://localhost:8000](http://localhost:8000)
   
## Initial Data Population

After deploying the application, the following commands simulate the initial production data ingestion and processing sequence. They must be executed in order because each stage depends on data prepared by the previous stages.

Run the commands from the application container.

### 1. Synchronize the EEA monitoring catalog

```bash
bin/console app:air-quality:execute-context historical_backfill reference_sync -vvv
```

Synchronizes the external EEA reference data with the application's database, including cities, sampling points, and pollutants.

### 2. Import historical daily measurements (2022–2023)

```bash
bin/console app:air-quality:execute-context historical_backfill daily_import 2022-01-01 2023-12-31 -vvv
```

Imports historical daily measurements for the specified period.

### 3. Import historical daily measurements (2024–2025)

```bash
bin/console app:air-quality:execute-context historical_backfill daily_import 2024-01-01 2025-12-31 -vvv
```

Imports historical daily measurements for the specified period.

### 4. Import recent hourly measurements

```bash
bin/console app:air-quality:execute-context historical_backfill hourly_import 2026-01-01 2026-12-10 -vvv
```

Imports hourly measurements for the specified period.

**Note:** This operation can take up to approximately two minutes to process, depending on the amount of data.

### 5. Derive daily sub-indices from hourly measurements

```bash
bin/console app:air-quality:execute-context historical_backfill daily_sub_index_modelling 2022-01-01 2026-12-10 -vvv
```

Processes hourly measurements and derives daily sub-indices where EEA-provided daily measurements are unavailable.

### 6. Aggregate city-level air quality

```bash
bin/console app:air-quality:execute-context historical_backfill city_air_quality_aggregation 2022-01-01 2026-12-01 -vvv
```

Aggregates daily air-quality results by city, calculating the average air-quality index, average concentration and dominant pollutant for each city and day.

### 7. Archive historical records

```bash
bin/console app:air-quality:execute-context historical_backfill archiving -vvv
```

Archives existing records older than 36 months into Parquet files.

The archived files should be available under:

```text
var/data/archive
```

You can inspect the generated Parquet files using the [Parquet Viewer](https://www.parquet-viewer.com/online-parquet-viewer).

### Completion

Once all the above operations have completed successfully, the database will contain the synchronised reference data, imported measurements, derived daily sub-indices, and city-level aggregations.

**The frontend will then have the data it needs to serve historical air-quality searches.**

Daily scheduled tasks execute the same processes without explicit date arguments, as the application determines the required period based on the latest successfully completed run of each operation

## Known Limitations

- **Missing aggregated data:** If the selected period includes dates for which aggregated average data is not yet available (typically the most recent two days), the backend returns an internal server error as a JSON response instead of an empty result.
- **Date range:** The frontend limits the selectable period to 35 months, while the backend supports a maximum range of 36 months.

## Performance

- **Memory usage:** Memory consumption remains between 39 MB and 54 MB across different import operations, measured using PHP memory usage functions.
- **Database queries:** The slowest measured query takes 85 ms, while client-facing queries range from 1 to 33 ms, depending on the selected period. Measurements were taken using `EXPLAIN ANALYZE` with buffer statistics in DBeaver. I also experimented with partial indexes, which improved some queries. However, PostgreSQL continued to favour sequential scans for others, indicating that some initial assumptions about index usage and query execution needed refinement.
- **HTTP response time:** Client-facing response times range from 170 to 180 ms, both locally and in production.

Any additional information regarding the assignment has been shared separately with the HR team.

Best regards,
Niki
