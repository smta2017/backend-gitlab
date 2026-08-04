FROM php:8.3.33-fpm

RUN apt-get update --fix-missing && apt-get install -y zlib1g-dev g++ git libicu-dev zip libzip-dev zip nano \
    && docker-php-ext-install intl opcache pdo pdo_mysql \
    && pecl install apcu \
    && docker-php-ext-enable apcu \
    && docker-php-ext-configure zip \
    && docker-php-ext-install zip


#COPY . /var/www/project
WORKDIR /var/www/project

RUN apt-get install nodejs -y && apt install npm -y

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Install composer dependencies
#COPY  composer.json composer.json
#COPY composer.lock composer.lock
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock ./
RUN /usr/local/bin/composer install --no-dev --no-scripts --no-autoloader --ignore-platform-req=ext-gd

# Copy source files and dumpautoloader
#RUN /usr/local/bin/composer dumpautoload
#RUN /usr/local/bin/composer run-script post-autoload-dump
#
#
#RUN php artisan optimize:clear
