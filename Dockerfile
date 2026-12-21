FROM php:8.3-fpm-bookworm AS base

# تثبيت الأدوات والمكتبات النظامية المطلوبة لـ Composer وامتدادات PHP
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    curl \
    libzip-dev \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libicu-dev \
    libpq-dev \
    libmariadb-dev \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        pdo_pgsql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
        opcache \
    && rm -rf /var/lib/apt/lists/*

# تثبيت Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# نسخ ملفات الاعتماديات أولاً للاستفادة من Build Cache
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts

# نسخ باقي ملفات المشروع
COPY . .

# استكمال سكريبتات Composer وضبط الصلاحيات
RUN composer dump-autoload --optimize \
    && mkdir -p storage/framework/{sessions,views,cache} bootstrap/cache \
    && chown -R www-data:www-data /app/storage /app/bootstrap/cache

# تشغيل PHP Built-in Server أو استبداله بـ Nginx + PHP-FPM حسب متطلبات المنفذ في Wasmer
EXPOSE 8080
CMD ["php", "-S", "0.0.0.0:8080", "-t", "public"]