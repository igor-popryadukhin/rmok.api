docker compose exec php-fpm composer $args
docker compose cp --archive php-fpm:/srv/www/vendor ./