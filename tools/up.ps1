function Show-Success {
    Param($Message)
    Write-Host $Message -ForegroundColor Black -BackgroundColor Green
}

Show-Success "Building..."
docker compose build

Show-Success "Up..."
docker compose up -d

docker compose ps

Show-Success "Copy vendor from container to this host..."
docker compose cp php-fpm:/srv/www/vendor ./
Show-Success "Done!"