#!/usr/bin/env bash

[[ -z "${SYMFONY_DECRYPTION_SECRET}" ]] && { echo "Требуется переменная SYMFONY_DECRYPTION_SECRET"; exit 126; }
[[ -z "${MYSQL_USER}" ]] && { echo "Требуется переменная MYSQL_USER"; exit 126; }
[[ -z "${MYSQL_PASSWORD}" ]] && { echo "Требуется переменная MYSQL_PASSWORD"; exit 126; }
[[ -z "${MYSQL_DATABASE}" ]] && { echo "Требуется переменная MYSQL_DATABASE"; exit 126; }
[[ -z "${PROJECT_NAME}" ]] && { echo "Требуется переменная PROJECT_NAME"; exit 126; }

DOCKER_COMPOSE_ENV_FILE="./.docker-compose-env"

# Переменные среды для docker-compose-prod.yml
echo "MERCURE_PUBLISHER_JWT_KEY=\"SSE_MERCURE_JWT_KEY\"" | tee $DOCKER_COMPOSE_ENV_FILE
echo "MERCURE_SUBSCRIBER_JWT_KEY=\"SSE_MERCURE_JWT_KEY\"" |  tee -a $DOCKER_COMPOSE_ENV_FILE
echo "MERCURE_CORS_ORIGINS=\"https://rmokfirst.ru\"" | tee -a $DOCKER_COMPOSE_ENV_FILE
echo "MERCURE_EXTRA_DIRECTIVES=\"SSE_MERCURE_EXTRA_DIRECTIVES\"" | tee -a $DOCKER_COMPOSE_ENV_FILE
echo "SYMFONY_DECRYPTION_SECRET=\"$SYMFONY_DECRYPTION_SECRET\"" | tee -a $DOCKER_COMPOSE_ENV_FILE
echo "MYSQL_USER=\"$MYSQL_USER\"" | tee -a $DOCKER_COMPOSE_ENV_FILE
echo "MYSQL_PASSWORD=\"$MYSQL_PASSWORD\"" | tee -a $DOCKER_COMPOSE_ENV_FILE
echo "MYSQL_DATABASE=\"$MYSQL_DATABASE\"" | tee -a $DOCKER_COMPOSE_ENV_FILE

docker_compose="docker-compose --project-name $PROJECT_NAME --env-file $DOCKER_COMPOSE_ENV_FILE -f docker-compose-prod.yml"

$docker_compose up -d --build --remove-orphans

$docker_compose exec app [ -d ./var ] || mkdir ./var
$docker_compose exec app chmod -R 777 var

$docker_compose exec app php bin/console cache:clear
$docker_compose exec app php bin/console doctrine:cache:clear-result
$docker_compose exec app php bin/console doctrine:cache:clear-query
$docker_compose exec app php bin/console doctrine:cache:clear-metadata

$docker_compose exec app-consume-high-1 php bin/console cache:clear
$docker_compose exec app-consume-high-1 php bin/console doctrine:cache:clear-result
$docker_compose exec app-consume-high-1 php bin/console doctrine:cache:clear-query
$docker_compose exec app-consume-high-1 php bin/console doctrine:cache:clear-metadata

$docker_compose exec app-consume-high-2 php bin/console cache:clear
$docker_compose exec app-consume-high-2 php bin/console doctrine:cache:clear-result
$docker_compose exec app-consume-high-2 php bin/console doctrine:cache:clear-query
$docker_compose exec app-consume-high-2 php bin/console doctrine:cache:clear-metadata

$docker_compose exec app-consume-low-1 php bin/console cache:clear
$docker_compose exec app-consume-low-1 php bin/console doctrine:cache:clear-result
$docker_compose exec app-consume-low-1 php bin/console doctrine:cache:clear-query
$docker_compose exec app-consume-low-1 php bin/console doctrine:cache:clear-metadata

$docker_compose exec app-consume-low-2 php bin/console cache:clear
$docker_compose exec app-consume-low-2 php bin/console doctrine:cache:clear-result
$docker_compose exec app-consume-low-2 php bin/console doctrine:cache:clear-query
$docker_compose exec app-consume-low-2 php bin/console doctrine:cache:clear-metadata

$docker_compose exec app-auto-dialer php bin/console cache:clear
$docker_compose exec app-auto-dialer php bin/console doctrine:cache:clear-result
$docker_compose exec app-auto-dialer php bin/console doctrine:cache:clear-query
$docker_compose exec app-auto-dialer php bin/console doctrine:cache:clear-metadata

$docker_compose exec app db mysqldump -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE" | gzip > ~/backup/rmok/database/db_dump_"$(date +%Y-%m-%d_%H%M%S)".sql.gz
$docker_compose exec app php bin/console doctrine:schema:update --dump-sql --force

$docker_compose exec app php bin/console messenger:stop-workers

$docker_compose exec app chmod 777 -R var

rm $DOCKER_COMPOSE_ENV_FILE

