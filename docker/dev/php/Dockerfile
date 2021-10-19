FROM php:8-fpm

ENV USER_NAME=user
ENV WORKDIR=/www
ENV GUID=2000
ENV UID=2000

RUN groupadd --gid ${GUID} ${USER_NAME} \
  && useradd --uid ${UID} --gid ${GUID} --create-home -s /bin/bash ${USER_NAME}

# Download script to install PHP extensions and dependencies
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

RUN chmod uga+x /usr/local/bin/install-php-extensions && sync

RUN pecl install -o -f redis \
  &&  rm -rf /tmp/pear \
  &&  docker-php-ext-enable redis

RUN DEBIAN_FRONTEND=noninteractive apt-get update -q \
    && DEBIAN_FRONTEND=noninteractive apt-get install -qq -y \
      curl \
      git \
      zip unzip \
    && install-php-extensions \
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
    && docker-php-ext-enable sockets
# already installed:
#      iconv \
#      mbstring \

RUN DEBIAN_FRONTEND=noninteractive apt-get update -q \
    && DEBIAN_FRONTEND=noninteractive apt-get install -qq -y \
      nano \
      mc

# Install Composer.
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

WORKDIR ${WORKDIR}

RUN mkdir -p ./data \
    && mkdir -p ./public/contacts_export \
    && chmod 777 -R ./data \
    && chmod 777 -R ./public/contacts_export

COPY ./docker/dev/php/xdebug.ini /usr/local/etc/php/conf.d
COPY ./docker/dev/php/opcache.ini /usr/local/etc/php/conf.d
COPY ./docker/dev/php/fpm.ini /usr/local/etc/php/conf.d

COPY ["composer.json", "composer.lock", "./"]

RUN composer install --no-scripts --no-autoloader --ignore-platform-reqs