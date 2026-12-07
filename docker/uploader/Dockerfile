FROM php:8.6-cli-alpine

ARG BUILD_UID=1000
ARG BUILD_GID=1000

RUN apk add --no-cache \
        freetype \
        libjpeg-turbo \
        libpng \
        libwebp \
        libwebpdemux \
        libwebpmux \
    && apk add --no-cache --virtual .build-deps \
        freetype-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        libwebp-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd exif \
    && apk del .build-deps

RUN addgroup -g "${BUILD_GID}" -S uploader \
    && adduser -u "${BUILD_UID}" -S -G uploader -H -s /sbin/nologin uploader

COPY php.ini /usr/local/etc/php/conf.d/99-uploader.ini

WORKDIR /app
USER uploader

EXPOSE 8081

CMD ["php", "-S", "0.0.0.0:8081", "-t", "/app/public", "/app/public/router.php"]
