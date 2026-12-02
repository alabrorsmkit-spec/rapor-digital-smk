# Backend Rapor Digital SMK — Laravel 13 di PHP 8.5 (terbaru yang didukung Laravel 13: PHP 8.3–8.5)
FROM php:8.5-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev libicu-dev libonig-dev libxml2-dev \
    && docker-php-ext-install pdo_pgsql pgsql zip bcmath intl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Kode aplikasi disalin ke dalam image (wajib untuk Railway yang tidak
# memasang volume kode; pada Docker Compose lokal, salinan ini tertutup
# oleh volume mount ./backend sehingga alur pengembangan tidak berubah).
COPY . .
RUN composer install --no-dev --optimize-autoloader --no-interaction

EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
