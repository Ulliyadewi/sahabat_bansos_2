FROM php:8.3-apache

# Composer digunakan untuk memasang dependency PHP saat image Railway dibangun.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install tool ekstraksi arsip dan ekstensi PHP yang dibutuhkan Composer,
# PostgreSQL, Dompdf, serta Endroid QR Code.
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev \
        libcurl4-openssl-dev \
        libzip-dev \
        unzip \
        zip \
    && docker-php-ext-install pdo_pgsql pgsql curl zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Copy source code, termasuk composer.json dan composer.lock.
COPY . /var/www/html/

# Composer dijalankan sebagai root saat build image Docker.
# Izinkan Composer menjalankan plugin yang dibutuhkan dependency.
ENV COMPOSER_ALLOW_SUPERUSER=1

# Pasang dependency produksi dari lock file.
# Vendor dibuat di image Railway dan tidak perlu diunggah ke GitHub.
RUN cd /var/www/html \
    && composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader \
    && chown -R www-data:www-data /var/www/html

# Railway port
ENV PORT=8080
EXPOSE 8080

# Start Apache on Railway's assigned port
CMD ["bash", "-c", "sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf && sed -i 's/:80>/:\${PORT}>/' /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
