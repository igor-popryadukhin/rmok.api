$scriptPath = split-path -parent $MyInvocation.MyCommand.Definition

# Include scripts
. "$scriptPath\modules\toast.ps1"


Message-Info "Building..."
docker-compose down
docker-compose build

Message-Info "Up..."
docker-compose up -d

docker-compose ps

Message-Info "Installing dependencies..."
docker-compose exec php-fpm composer install

Message-Info "Synchronization of the container with the host..."
docker-compose exec php-fpm zip -0 -rq vendor.zip vendor
docker-compose cp php-fpm:/srv/www/vendor.zip vendor.zip
Expand-Archive .\vendor.zip .\ -Force
Remove-Item .\vendor.zip -Force

Message-Info "Create database..."
docker-compose exec php-fpm php bin/console doctrine:database:create --if-not-exists

Message-Info "Update schema..."
docker-compose exec php-fpm php bin/console doctrine:schema:update --dump-sql -f

Message-Info "Load fixtures..."
docker-compose exec php-fpm php bin/console doctrine:fixtures:load --no-interaction --purge-with-truncate

Message-Info "Docker compose restart..."
docker-compose restart