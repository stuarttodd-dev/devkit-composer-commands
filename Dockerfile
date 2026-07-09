FROM php:8.4-cli

WORKDIR /src

RUN apt-get update && apt-get install -y --no-install-recommends \
    unzip \
    git \
    curl \
    && rm -rf /var/lib/apt/lists/*

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-progress

COPY . .
RUN composer dump-autoload --optimize

CMD ["php", "bin/devkit-composer-commands", "list"]
