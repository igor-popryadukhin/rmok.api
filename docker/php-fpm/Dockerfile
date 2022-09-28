FROM php:8.1-fpm

ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

RUN chmod uga+x /usr/local/bin/install-php-extensions && sync

RUN apt-get update && apt-get install -y  \
    git \
    nano  \
    mc  \
    curl  \
    wget  \
    zip  \
    libzip-dev \
    libpng-dev \
    zlib1g-dev \
    libicu-dev \
    libpq-dev

RUN mkdir -p /usr/src/php/ext/redis; \
	curl -fsSL https://pecl.php.net/get/redis --ipv4 | tar xvz -C "/usr/src/php/ext/redis" --strip 1; \
	docker-php-ext-install redis;

RUN docker-php-ext-install  \
    zip \
    sockets \
    gd \
    sysvsem \
    pdo \
    pdo_pgsql \
    pdo_mysql \
    pgsql \
    intl \
    && docker-php-ext-configure intl

# XDEBUG
RUN  pecl install xdebug \
     && docker-php-ext-enable xdebug \
     && echo "xdebug.mode=debug" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini \
     && echo "xdebug.client_host=host.docker.internal" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini \
     && echo "xdebug.idekey=PHPSTORM" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini \
     && pecl

# Install Composer.
RUN wget https://getcomposer.org/composer-stable.phar -O /usr/local/bin/composer && chmod +x /usr/local/bin/composer

RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# PHP-FPM Customizing
RUN echo "pm = dynamic" >> "$PHP_INI_DIR/conf.d/www.conf" \
    && echo "pm.max_children = 50" >> "$PHP_INI_DIR/conf.d/www.conf" \
    && echo "pm.start_servers = 6" >> "$PHP_INI_DIR/conf.d/www.conf" \
    && echo "pm.min_spare_servers = 4" >> "$PHP_INI_DIR/conf.d/www.conf" \
    && echo "pm.max_spare_servers = 8" >> "$PHP_INI_DIR/conf.d/www.conf"


WORKDIR /srv/www

COPY ["./composer.json", "./"]

# Local packages
COPY ./packages ./packages

RUN composer install --no-cache --no-progress --no-scripts --ignore-platform-reqs

COPY . .