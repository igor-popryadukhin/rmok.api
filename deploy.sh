#!/usr/bin/env bash

cat << EOT >> ./.docker-compose-env
IMAGE_TAG="v$BITBUCKET_BUILD_NUMBER"
MYSQL_USER=$MYSQL_USER
MYSQL_PASSWORD=$MYSQL_PASSWORD
MYSQL_DATABASE=$MYSQL_DATABASE
MERCURE_EXTRA_DIRECTIVES=$MERCURE_EXTRA_DIRECTIVES
MERCURE_CORS_ORIGINS=$MERCURE_CORS_ORIGINS
MERCURE_SUBSCRIBER_JWT_KEY=$MERCURE_SUBSCRIBER_JWT_KEY
MERCURE_PUBLISHER_JWT_KEY=$MERCURE_PUBLISHER_JWT_KEY
EOT

cat << EOT >> ./.env.local
RANDOM_STR=$(echo $RANDOM | md5sum | head -c 20; echo;)
APP_ENV="prod"
APP_SECRET="ec208cf67472d33937e08033e7037ce9"

DB_HOST="$MYSQL_HOST"
DB_PORT="$MYSQL_PORT"
DB_NAME="$MYSQL_DATABASE"
DB_USER="$MYSQL_USER"
DB_PASSWORD="$MYSQL_PASSWORD"
DB_VERSION="$MYSQL_VERSION"
DATABASE_URL="mysql://$MYSQL_USER:$MYSQL_PASSWORD@$MYSQL_HOST:$MYSQL_PORT/$MYSQL_DATABASE?serverVersion=$MYSQL_VERSION"

JWT_KEY="$JWT_KEY"

CORS_ALLOW_ORIGIN="$CORS_ALLOW_ORIGIN"

MERCURE_DOMAIN="$MERCURE_DOMAIN"
MERCURE_SUBSCRIBER="$MERCURE_DOMAIN"
MERCURE_URL="$MERCURE_DOMAIN"/.well-known/mercure
MERCURE_PUBLIC_URL="$MERCURE_DOMAIN"/.well-known/mercure
MERCURE_JWT="$MERCURE_JWT"

PHPAMI_HOST="$PHPAMI_HOST"
PHPAMI_USERNAME="$PHPAMI_USERNAME"
PHPAMI_PASSWORD="$PHPAMI_PASSWORD"
EOT

docker_compose="docker-compose --project-name $PROJECT_NAME --env-file ./.docker-compose-env -f docker-compose-prod.yml"

$docker_compose up -d --build --remove-orphans

$docker_compose exec app [ -d ./var ] || mkdir ./var
$docker_compose exec app chmod -R 777 var

$docker_compose exec app php bin/console cache:clear
$docker_compose exec app php bin/console doctrine:cache:clear-result
$docker_compose exec app php bin/console doctrine:cache:clear-query
$docker_compose exec app php bin/console doctrine:cache:clear-metadata

for i in $(seq 1 2); do
  $docker_compose exec app-consume-high-"$i" php bin/console cache:clear
  $docker_compose exec app-consume-high-"$i" php bin/console doctrine:cache:clear-result
  $docker_compose exec app-consume-high-"$i" php bin/console doctrine:cache:clear-query
  $docker_compose exec app-consume-high-"$i" php bin/console doctrine:cache:clear-metadata
  done

for i in $(seq 1 2); do
  $docker_compose exec app-consume-low-"$i" php bin/console cache:clear
  $docker_compose exec app-consume-low-"$i" php bin/console doctrine:cache:clear-result
  $docker_compose exec app-consume-low-"$i" php bin/console doctrine:cache:clear-query
  $docker_compose exec app-consume-low-"$i" php bin/console doctrine:cache:clear-metadata
  done

$docker_compose exec app-auto-dialer php bin/console cache:clear
$docker_compose exec app-auto-dialer php bin/console doctrine:cache:clear-result
$docker_compose exec app-auto-dialer php bin/console doctrine:cache:clear-query
$docker_compose exec app-auto-dialer php bin/console doctrine:cache:clear-metadata

backup_db_path=~/backup/rmok/database
[ -d "$backup_db_path" ] || mkdir -p "$backup_db_path"
$docker_compose exec db mysqldump -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE" | gzip > "$backup_db_path/db_dump_$(date +%Y-%m-%d_%H%M%S)".sql.gz
$docker_compose exec app php bin/console doctrine:schema:update --dump-sql --force

$docker_compose exec app php bin/console redis:flushall -q
$docker_compose exec app php bin/console redis:flushdb -q
$docker_compose exec app php bin/console messenger:stop-workers

$docker_compose exec app chmod 777 -R var

$docker_compose ps

