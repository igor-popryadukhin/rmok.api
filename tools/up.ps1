function Show-Success {
    Param($Message)
    Write-Host $Message -ForegroundColor Black -BackgroundColor Green
}

Show-Success "Building..."
docker compose build

Show-Success "Up..."
docker compose up -d

Show-Success "Copy vendor from container to this host..."
docker compose cp --archive php-fpm:/srv/www/vendor ./
Show-Success "Done!"