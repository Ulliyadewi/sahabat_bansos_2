FROM php:8.3-apache

# Composer digunakan untuk memasang dependency PHP saat image Railway dibangun.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install ekstensi PHP yang dibutuhkan aplikasi dan driver PostgreSQL.
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev \
        libcurl4-openssl-dev \
    && docker-php-ext-install pdo_pgsql pgsql curl \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Copy source code, termasuk composer.json dan composer.lock.
COPY . /var/www/html/

# Pasang Dompdf dan Endroid QR Code ke dalam image produksi.
# Vendor tidak perlu disimpan di GitHub karena dibuat saat proses build Railway.
RUN cd /var/www/html \
    && composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader \
    && chown -R www-data:www-data /var/www/html

# Railway port
ENV PORT=8080
EXPOSE 8080

# Start Apache on Railway's assigned port
CMD ["bash", "-c", "sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf && sed -i 's/:80>/:\${PORT}>/' /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
