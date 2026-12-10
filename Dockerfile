
FROM php:8.5-cli

ARG DUCKDB_VERSION=2.0.1
ARG TARGETARCH

# System dependencies and PHP extension dependencies
# Install system dependencies
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    curl \
    git \
    unzip \
    libicu-dev \
    libpq-dev \
    libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions individually to identify failures
RUN docker-php-ext-install intl

#RUN docker-php-ext-install opcache

RUN docker-php-ext-install pdo_pgsql

RUN docker-php-ext-install zip

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install DuckDB CLI for the container architecture
RUN set -eux; \
    case "$TARGETARCH" in \
        amd64) \
            DUCKDB_ARCH="amd64"; \
            DUCKDB_SHA256="b676268be4d39e4e41a904442c9796c9914e645cc085c7505f048f2c992b5eca" \
            ;; \
        arm64) \
            DUCKDB_ARCH="arm64"; \
            DUCKDB_SHA256="84e37891fcc45c887e30220f51a4914995cd8174139e87f8efd311ac83c956a7" \
            ;; \
        *) echo "Unsupported architecture: $TARGETARCH"; exit 1 ;; \
    esac; \
    curl -fsSL \
        "https://github.com/duckdb/duckdb/releases/download/v${DUCKDB_VERSION}/duckdb-cli-linux-${DUCKDB_ARCH}.tar.gz" \
        -o /tmp/duckdb.tar.gz; \
    echo "${DUCKDB_SHA256}  /tmp/duckdb.tar.gz" | sha256sum -c -; \
    tar -xzf /tmp/duckdb.tar.gz -C /usr/local/bin duckdb; \
    chmod +x /usr/local/bin/duckdb; \
    rm /tmp/duckdb.tar.gz

RUN duckdb :memory: "INSTALL postgres;"

WORKDIR /app
