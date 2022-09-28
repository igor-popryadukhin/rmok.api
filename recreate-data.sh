#!/usr/bin/env bash

docker-compose exec app php bin/console doctrine:database:drop --force
docker-compose exec app php bin/console doctrine:database:create
docker-compose exec app php bin/console doctrine:schema:create
docker-compose exec app php bin/console doctrine:fixtures:load -q