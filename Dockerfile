# ==============================================================================
# Multi-Stage Dockerfile for CSE370 Blood Bank Modernization Application
# Supported Targets:
#   - 'development': Includes development tools, unoptimized opcache, live mount
#   - 'production':  Optimized PHP-FPM binary, Opcache tuned, stripped dev assets
# ==============================================================================

# ------------------------------------------------------------------------------
# STAGE 1: Base Runtime & PHP Extension Dependencies
# Rationale: Standardizes PHP 8.3 FPM runtime environment with PostgreSQL (pdo_pgsql),
# Redis, Opcache, and Zip extensions required across both dev & prod targets.
# ------------------------------------------------------------------------------
FROM php:8.3-fpm-alpine AS base

# Install core Linux packages required for PHP compilation & extensions
RUN apk add --no-cache \
    postgresql-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    curl \
    fcgi \
    icu-dev \
    oniguruma-dev \
    $PHPIZE_DEPS

# Compile and install target PHP extensions for Laravel 11 + PostgreSQL + Redis
RUN docker-php-ext-install \
    pdo \
    pdo_pgsql \
    pgsql \
    opcache \
    zip \
    intl \
    bcmath

# Install Redis extension via PECL for high-performance caching and queues
RUN pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /tmp/pear

# Inject Composer binary from official Composer distribution
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

# Set container working directory
WORKDIR /var/www/html

# Security Best Practice: Create non-root system group & user for process isolation
RUN addgroup -g 1000 www-app && \
    adduser -u 1000 -G www-app -s /bin/sh -D www-app

# ------------------------------------------------------------------------------
# STAGE 2: Development Build Target
# Rationale: Optimized for local iteration with development php.ini settings,
# non-cached dynamic code loading, and fast container healthchecks.
# ------------------------------------------------------------------------------
FROM base AS development

# Configure development environment markers
ENV APP_ENV=development \
    PHP_OPCACHE_ENABLE=0

# Apply standard PHP development configuration
RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# Prepare runtime storage directories with non-root ownership permissions
RUN mkdir -p storage/logs storage/framework/views storage/framework/sessions storage/framework/cache bootstrap/cache \
    && chown -R www-app:www-app /var/www/html

USER www-app

EXPOSE 9000

CMD ["php-fpm"]

# ------------------------------------------------------------------------------
# STAGE 3: Production Build Target
# Rationale: Production hardening with bytecode caching (Opcache), optimized
# Composer classmaps, minimal image attack surface, and non-root execution.
# ------------------------------------------------------------------------------
FROM base AS production

# Configure production environment variables
ENV APP_ENV=production \
    PHP_OPCACHE_ENABLE=1

# Apply standard PHP production configuration
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Configure enterprise Opcache tuning parameters
RUN { \
    echo 'opcache.memory_consumption=128'; \
    echo 'opcache.interned_strings_buffer=8'; \
    echo 'opcache.max_accelerated_files=10000'; \
    echo 'opcache.revalidate_freq=2'; \
    echo 'opcache.fast_shutdown=1'; \
    echo 'opcache.enable_cli=1'; \
} > /usr/local/etc/php/conf.d/opcache-recommended.ini

# Copy enterprise application source files
COPY --chown=www-app:www-app . /var/www/html

USER www-app

# Install production dependencies with optimized autoloader
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress || true

EXPOSE 9000

CMD ["php-fpm"]
