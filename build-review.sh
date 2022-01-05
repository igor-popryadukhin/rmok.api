#!/usr/bin/env bash

php -v
composer -v

composer symfony:dump-env prod
composer install --ignore-platform-reqs

php bin/console cache:clear
php bin/app doctrine:cache:clear-result
php bin/app doctrine:cache:clear-query
php bin/app doctrine:cache:clear-metadata
php bin/console doctrine:schema:update --dump-sql --force
