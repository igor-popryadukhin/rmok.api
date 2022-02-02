#!/usr/bin/env bash

[[ -z "${SYMFONY_ENV}" ]] && { echo "Требуется SYMFONY_ENV"; exit 126; }
[[ -z "${WS_ENV}" ]] && { echo "Требуется WS_ENV"; exit 126; }
[[ -z "${SSE_MERCURE_JWT_KEY}" ]] && { echo "Требуется SSE_MERCURE_JWT_KEY"; exit 126; }
[[ -z "${SSE_MERCURE_EXTRA_DIRECTIVES}" ]] && { echo "Требуется SSE_MERCURE_EXTRA_DIRECTIVES"; exit 126; }

echo $SYMFONY_ENV | base64 -di > ./.env.local
echo $WS_ENV | base64 -di > ./services/ws/.env

DOCKER_COMPOSE_ENV_FILE="./.docker-compose-env"

# Переменные среды для docker-compose-prod.yml
echo "MERCURE_PUBLISHER_JWT_KEY=\"$SSE_MERCURE_JWT_KEY\"" | tee $DOCKER_COMPOSE_ENV_FILE
echo "MERCURE_SUBSCRIBER_JWT_KEY=\"$SSE_MERCURE_JWT_KEY\"" |  tee -a $DOCKER_COMPOSE_ENV_FILE
echo "MERCURE_CORS_ORIGINS=\"https://rmok.tech\"" | tee -a $DOCKER_COMPOSE_ENV_FILE
echo "MERCURE_EXTRA_DIRECTIVES=\"$SSE_MERCURE_EXTRA_DIRECTIVES\"" | tee -a $DOCKER_COMPOSE_ENV_FILE

docker_compose="docker-compose -p rmok-review --env-file $DOCKER_COMPOSE_ENV_FILE -f docker-compose-prod.yml"

$docker_compose up -d --build --remove-orphans --force-recreate

$docker_compose exec app composer symfony:dump-env prod
$docker_compose exec app chmod -R 777 var

$docker_compose exec app php bin/console cache:clear
$docker_compose exec app php bin/app doctrine:cache:clear-result
$docker_compose exec app php bin/app doctrine:cache:clear-query
$docker_compose exec app php bin/app doctrine:cache:clear-metadata
$docker_compose exec app php bin/console doctrine:schema:update --dump-sql --force

$docker_compose exec app php bin/console messenger:stop-workers

$docker_compose exec app chmod 777 -R var

rm $DOCKER_COMPOSE_ENV_FILE

