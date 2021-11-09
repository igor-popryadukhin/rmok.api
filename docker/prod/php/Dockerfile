FROM php:7.4-fpm

ENV USER_NAME=user
ENV WORKDIR=/www
ENV GUID=1000
ENV UID=1000

RUN groupadd -g ${GUID} ${USER_NAME} \
  && useradd -u ${UID} -g ${GUID} --create-home -s /bin/bash ${USER_NAME}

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

WORKDIR ${WORKDIR}
# RUN chown -R ${USER_NAME}:${USER_NAME} ${WORKDIR}
#USER ${USER_NAME}

RUN mkdir -p ./data \
    && mkdir -p ./public/contacts_export \
    && chmod 777 -R ./data \
    && chmod 777 -R ./public/contacts_export

# Тюнинг основной конфигурации php-fpm
COPY ./docker/prod/php/www.conf /usr/local/etc/php-fpm.d/www.conf

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY . ./