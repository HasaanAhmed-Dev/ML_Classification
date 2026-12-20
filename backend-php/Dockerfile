# syntax=docker/dockerfile:1
# ---------------------------------------------------------------- composer base (PHP 8.3 + Composer 2)
FROM php:8.3-cli AS composer-base
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./

# ---------------------------------------------------------------- production dependencies only
FROM composer-base AS vendor
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-autoloader
COPY src ./src
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

# ---------------------------------------------------------------- quality gate: php -l, PHPStan, PHPUnit
#   docker build --target test ./backend-php
FROM composer-base AS test
RUN composer install --no-interaction --no-progress --prefer-dist --no-autoloader
COPY . .
RUN composer dump-autoload --optimize \
    && composer lint \
    && composer stan \
    && composer test

# ---------------------------------------------------------------- runtime: Apache + mod_php, non-root, port 8080
FROM php:8.3-apache AS runtime
RUN a2enmod rewrite headers \
    && sed -ri 's!Listen 80$!Listen 8080!' /etc/apache2/ports.conf \
    && sed -ri -e 's!<VirtualHost \*:80>!<VirtualHost *:8080>!' -e 's!/var/www/html!/var/www/app/public!g' \
        /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' '<Directory /var/www/app/public>' '    AllowOverride All' '    Require all granted' '</Directory>' \
        'ServerName localhost' 'ServerTokens Prod' 'ServerSignature Off' > /etc/apache2/conf-available/app.conf \
    && a2enconf app \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' 'expose_php = Off' 'post_max_size = 1M' > "$PHP_INI_DIR/conf.d/app.ini" \
    && mkdir -p /var/www/data && chown www-data:www-data /var/www/data

WORKDIR /var/www/app
COPY --from=vendor /app/vendor ./vendor
COPY composer.json ./
COPY public ./public
COPY src ./src
COPY database ./database
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh && chmod 0755 /usr/local/bin/docker-entrypoint.sh

ENV DB_PATH=/var/www/data/app.db \
    ML_SERVICE_URL=http://ml-service:5000 \
    APP_ENV=production
USER www-data
EXPOSE 8080
VOLUME ["/var/www/data"]
HEALTHCHECK --interval=10s --timeout=5s --start-period=10s --retries=6 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1:8080/health') === false ? 1 : 0);"

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
