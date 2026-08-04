FROM php:8.3-fpm

# System deps
RUN apt-get update --fix-missing && apt-get install -y \
    zlib1g-dev g++ git libicu-dev zip libzip-dev libpng-dev libonig-dev libxml2-dev \
    nodejs npm unzip curl \
    && docker-php-ext-install intl opcache pdo pdo_mysql zip mbstring gd \
    && pecl install apcu && docker-php-ext-enable apcu \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/project

# Cacheable layers
COPY composer.json composer.lock ./
COPY package.json vite.config.js ./
RUN /usr/bin/composer install --no-dev --optimize-autoloader --no-interaction --no-scripts
RUN npm install

# Full app and env
COPY . .
COPY .env.staging .env

# RUN apt-get -y install wkhtmltopdf
# Install composer dependencies
#COPY  composer.json composer.json
#COPY composer.lock composer.lock
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json ./
RUN /usr/bin/composer install --no-dev --no-scripts --no-autoloader --ignore-platform-req=ext-gd

# Build assets and clean up
RUN npm run build && npm cache clean --force && rm -rf node_modules

RUN chown -R www-data:www-data /var/www/project

# Final queue worker CMD
CMD ["sh", "-c", "php artisan queue:work --sleep=3 --tries=3 --queue=$(hostname)"]

# FROM php:8.2-fpm

# RUN apt-get update --fix-missing && apt-get install -y zlib1g-dev g++ git libicu-dev zip libzip-dev zip \
#     && docker-php-ext-install intl opcache pdo pdo_mysql \
#     && pecl install apcu \
#     && docker-php-ext-enable apcu \
#     && docker-php-ext-configure zip \
#     && docker-php-ext-install zip


# #COPY . /var/www/project
# WORKDIR /var/www/project

# RUN apt-get install nodejs -y && apt install npm -y

# RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# RUN apt-get -y install wkhtmltopdf
# # Install composer dependencies
# #COPY  composer.json composer.json
# #COPY composer.lock composer.lock
# ENV COMPOSER_ALLOW_SUPERUSER=1
# COPY composer.json ./
# RUN /usr/local/bin/composer install --no-dev --no-scripts --no-autoloader --ignore-platform-req=ext-gd

# # Run Laravel queue worker
# #CMD ["php", "artisan", "queue:work", "--sleep=3", "--tries=3", "--queue=f5b88e34acb7"]
# CMD  php artisan queue:work --sleep=3 --tries=3 --queue=$(hostname)

# # Copy source files and dumpautoloader
# #RUN /usr/local/bin/composer dumpautoload
# #RUN /usr/local/bin/composer run-script post-autoload-dump
# #
# #
# #RUN php artisan optimize:clear
