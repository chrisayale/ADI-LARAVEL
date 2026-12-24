# Production images: "app" (PHP-FPM) and "web" (nginx with the public files).

FROM node:22-alpine AS assets
WORKDIR /build
COPY package.json package-lock.json vite.config.js ./
RUN npm ci
COPY resources ./resources
COPY public ./public
RUN npm run build

FROM php:8.4-fpm-alpine AS app
RUN apk add --no-cache freetype libjpeg-turbo libpng libpq \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS freetype-dev libjpeg-turbo-dev libpng-dev libpq-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" bcmath exif gd pcntl pdo_pgsql \
    && (php -m | grep -qi opcache || docker-php-ext-install opcache) \
    && apk del .build-deps
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY deploy/php.ini /usr/local/etc/php/conf.d/zz-app.ini

WORKDIR /var/www
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
COPY --from=assets /build/public/build ./public/build
RUN composer dump-autoload --no-dev --optimize \
    && ln -sfn /var/www/storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod +x deploy/entrypoint.sh
ENTRYPOINT ["/var/www/deploy/entrypoint.sh"]
CMD ["php-fpm"]

FROM nginx:1.28-alpine AS web
COPY deploy/nginx/app.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/public /var/www/public
