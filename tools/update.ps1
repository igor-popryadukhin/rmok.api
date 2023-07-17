$scriptPath = split-path -parent $MyInvocation.MyCommand.Definition

# Include scripts
. "$scriptPath\modules\toast.ps1"
. "$scriptPath\modules\zip.ps1"

Clear

Toast-Info "Update..."
docker-compose up -d --build

Toast-Info "Installing dependencies..."
docker-compose exec php-fpm composer install

Toast-Info "Synchronization of the container with the host..."
docker-compose exec php-fpm zip -0 -rq vendor.zip vendor
docker-compose cp php-fpm:/srv/www/vendor.zip vendor.zip
Invoke-Expression "$scriptPath\bin\7z.exe x -y vendor.zip"
Remove-Item .\vendor.zip -Force

Toast-Info "Update schema..."
docker-compose exec php-fpm php bin/console doctrine:schema:update --dump-sql -f