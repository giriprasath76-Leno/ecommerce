FROM php:8.4-apache-bookworm@sha256:4920870fe522bc33b79781364545992d5a2c7f2a80ae06ff3ac657c486f2b8fb
COPY --from=composer:2@sha256:5b2137f112f939a92788ceb5e55f54859d9dbf467a44037cf7760bdda949f365 /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql intl zip gd bcmath mbstring pcntl opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*
COPY docker/app-runtime.sh /usr/local/bin/jewellery-runtime
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN sed -i 's/\r$//' /usr/local/bin/jewellery-runtime && chmod 755 /usr/local/bin/jewellery-runtime
WORKDIR /workspace
ENTRYPOINT ["jewellery-runtime"]
CMD ["apache2-foreground"]
