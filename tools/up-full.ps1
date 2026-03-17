$scriptPath = split-path -parent $MyInvocation.MyCommand.Definition

# Include scripts
. "$scriptPath\modules\toast.ps1"

CLear

Toast-Info "Building..."
docker-compose down
docker-compose build

Toast-Info "Up..."
docker-compose up -d

docker-compose ps

Toast-Info "Installing dependencies..."
docker-compose exec php-fpm composer install
docker run --rm -ti -v ${PWD}:/srv/www rmok/php-fpm:dev composer install

Toast-Info "Create database..."
docker-compose exec php-fpm php bin/console doctrine:database:create --if-not-exists

Toast-Info "Update schema..."
docker-compose exec php-fpm php bin/console doctrine:schema:update --dump-sql -f

Toast-Info "Load fixtures..."
docker-compose exec php-fpm php bin/console doctrine:fixtures:load --no-interaction --purge-with-truncate

Toast-Info "Docker compose restart..."
docker-compose restart