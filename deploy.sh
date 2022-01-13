#!/usr/bin/env bash

php -v
composer -v

composer symfony:dump-env prod
composer install --ignore-platform-reqs

php bin/console cache:clear
php bin/app doctrine:cache:clear-result
php bin/app doctrine:cache:clear-query
php bin/app doctrine:cache:clear-metadata
php bin/console doctrine:schema:update --dump-sql --force

# SUPERVISOR
# =============================================================================
sudo cp -rf ./messenger-worker.conf /etc/supervisor/conf.d/messenger-worker.conf
sudo cp -rf ./services/ws/ws-worker.conf /etc/supervisor/conf.d/ws-worker.conf

sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl restart messenger-consume:*
sudo supervisorctl restart rmok-ws:*

# WS
npm i --prefix ./services/ws
echo $WS_ENV_REVIEW | base64 -di > ./services/ws/.env
npm run build --prefix ./services/ws