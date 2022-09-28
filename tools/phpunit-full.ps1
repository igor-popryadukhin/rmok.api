Write-Host "Update schema..." -ForegroundColor Black -BackgroundColor Green
docker compose exec php-fpm php bin/console doctrine:schema:update -f

Write-Host "Load fixtures..." -ForegroundColor Black -BackgroundColor Green
docker compose exec php-fpm php bin/console doctrine:fixtures:load --purge-with-truncate --no-interaction

Write-Host "Testing..."  -ForegroundColor Black -BackgroundColor Green
docker compose exec php-fpm php bin/phpunit