Write-Host "Dropping database..." -ForegroundColor Black -BackgroundColor Green
docker compose exec php-fpm php bin/console doctrine:database:drop --env=test --if-exists -f

Write-Host "Create database" -ForegroundColor Black -BackgroundColor Green
docker compose exec php-fpm php bin/console doctrine:database:create --env=test

Write-Host "Update schema..." -ForegroundColor Black -BackgroundColor Green
docker compose exec php-fpm php bin/console doctrine:schema:create --env=test

Write-Host "Load fixtures..." -ForegroundColor Black -BackgroundColor Green
docker compose exec php-fpm php bin/console doctrine:fixtures:load --env=test --no-interaction

Write-Host "Testing..." -ForegroundColor Black -BackgroundColor Green
docker compose exec php-fpm php bin/phpunit