FROM php:8.2-fpm-alpine

RUN apk add --no-cache \
    postgresql-dev \
    libzip-dev \
    curl-dev \
    nginx \
    supervisor \
    && docker-php-ext-install \
    pdo_pgsql \
    zip \
    opcache \
    curl

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .

ENV APP_ENV=prod

RUN composer install --no-dev --optimize-autoloader --no-scripts

RUN echo "upload_max_filesize=20M" > /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size=20M" >> /usr/local/etc/php/conf.d/uploads.ini

RUN mkdir -p var/cache var/log public/uploads \
    && chown -R www-data:www-data var/ public/uploads \
    && chmod -R 755 var/ public/uploads

COPY nginx.conf /etc/nginx/http.d/default.conf
COPY supervisord.conf /etc/supervisord.conf

COPY entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

EXPOSE 8000
ENTRYPOINT ["/entrypoint.sh"]
