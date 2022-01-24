FROM php:8-fpm-alpine

ENV USER_NAME=user
ENV WORKDIR=/www
ENV GUID=2000
ENV UID=2000

#RUN groupadd --gid ${GUID} ${USER_NAME} \
#  && useradd --uid ${UID} --gid ${GUID} --create-home -s /bin/bash ${USER_NAME}

# Download script to install PHP extensions and dependencies
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

RUN chmod uga+x /usr/local/bin/install-php-extensions && sync

RUN apk add --update --no-cache mysql-client nano mc curl wget zip
RUN apk add --update --no-cache --virtual build-essentials \
    $PHPIZE_DEPS \
    && pecl install -o -f redis apcu \
    && install-php-extensions \
      mbstring \
      xml \
      redis \
      apcu \
      xdebug \
      bcmath \
      bz2 \
      calendar \
      exif \
      gd \
      intl \
      pcntl \
      sysvsem \
      ldap \
      mysqli \
      opcache \
      pdo_mysql \
      pdo_pgsql \
      xsl \
      zip \
      sockets \
    && apk del build-essentials  \
    && rm -rf /var/cache/apk/* \
    && docker-php-ext-enable sockets  \
    && docker-php-ext-configure pcntl --enable-pcntl

# Install Composer.
RUN wget https://getcomposer.org/composer-stable.phar -O /usr/local/bin/composer && chmod +x /usr/local/bin/composer

RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

WORKDIR ${WORKDIR}

COPY ./docker/dev/php/xdebug.ini /usr/local/etc/php/conf.d
COPY ./docker/dev/php/opcache.ini /usr/local/etc/php/conf.d
COPY ./docker/dev/php/fpm.ini /usr/local/etc/php/conf.d
COPY ./docker/dev/php/apcu.ini /usr/local/etc/php/conf.d