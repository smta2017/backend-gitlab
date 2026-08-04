# Multi-stage Dockerfile for Laravel - Optimized for Layer Caching
# =================================================================

# ===== BASE STAGE (Shared across all environments) =====
FROM registry.adaa.gov.sa/ma_group/ma-be-base:latest AS base

# Set working directory
WORKDIR /var/www/project

# Copy dependency files ONLY (SHARED LAYER - changes rarely)
COPY composer.json ./
COPY package.json package-lock.json* ./

COPY libssl1.1_1.1.1f-1ubuntu2.22_amd64.deb ./
COPY wkhtmltox_0.12.6.1-2.bullseye_amd64.deb ./

RUN dpkg -i libssl1.1_1.1.1f-1ubuntu2.22_amd64.deb
RUN dpkg -i wkhtmltox_0.12.6.1-2.bullseye_amd64.deb -y

RUN cp /usr/bin/wkhtmltopdf /usr/local/bin/wkhtmltopdf


# This creates a cached layer that only rebuilds when composer.json changes
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts || \
    composer update --no-dev --optimize-autoloader --no-interaction --lock

# Install Node dependencies (SHARED LAYER - cached unless package.json changes) 
RUN npm install

# ===== DEVELOPMENT STAGE =====
FROM base AS development

# Copy all application files (ENVIRONMENT-SPECIFIC LAYER)
COPY . .

# Copy development environment file
COPY .env.develop .env

# Run Laravel post-install commands (no internet needed)
RUN php artisan package:discover --ansi

# Build frontend assets and clean up
RUN npm run build && npm cache clean --force && rm -rf node_modules

# Set permissions
RUN chown -R www-data:www-data /var/www/project \
    && chmod -R 755 /var/www/project/storage \
    && chmod -R 755 /var/www/project/bootstrap/cache

EXPOSE 9000
CMD ["php-fpm"]

# ===== STAGING STAGE =====
FROM base AS staging

# Copy all application files (ENVIRONMENT-SPECIFIC LAYER)
COPY . .

# Copy staging environment file
COPY .env.staging .env

# Run Laravel post-install commands (no internet needed)
RUN php artisan package:discover --ansi

# Build frontend assets and clean up
RUN npm run build && npm cache clean --force && rm -rf node_modules

# Set permissions
RUN chown -R www-data:www-data /var/www/project \
    && chmod -R 755 /var/www/project/storage \
    && chmod -R 755 /var/www/project/bootstrap/cache

EXPOSE 9000
CMD ["php-fpm"]

# ===== PRODUCTION STAGE =====
FROM base AS production

# Copy all application files (ENVIRONMENT-SPECIFIC LAYER)
COPY . .

# Copy production environment file
COPY .env.production .env

# Run Laravel post-install commands (no internet needed)
RUN php artisan package:discover --ansi

# Build optimized frontend assets for production (no internet needed)
RUN npm run build && npm cache clean --force && rm -rf node_modules

# Production optimizations (cache Laravel configs)
RUN php artisan config:cache \
    && php artisan view:cache

# Set permissions
RUN chown -R www-data:www-data /var/www/project \
    && chmod -R 755 /var/www/project/storage \
    && chmod -R 755 /var/www/project/bootstrap/cache

EXPOSE 9000
CMD ["php-fpm"]