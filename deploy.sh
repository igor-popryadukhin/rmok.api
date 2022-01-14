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

#SSE
if [ ! -e "/usr/sbin/mercure" ]; then
    wget https://github.com/dunglas/mercure/releases/download/v0.13.0/mercure_0.13.0_Linux_x86_64.tar.gz \
      -O mercure.tar.gz

    tar -zxvf mercure.tar.gz mercure
    sudo cp -rf ./mercure /usr/sbin/mercure
    sudo chmod +x /usr/sbin/mercure
fi


if [ ! -e "/etc/mercure/mercure.yaml" ]; then
  sudo mkdir -p /etc/mercure
fi

echo "127.0.0.1:3333" | sudo tee /etc/mercure/mercure.yaml

# SUPERVISOR
sudo rm -f /etc/supervisor/conf.d/mercure.conf

echo "[program:mercure]" | sudo tee -a /etc/supervisor/conf.d/mercure.conf
echo "command=/usr/sbin/mercure" | sudo tee -a /etc/supervisor/conf.d/mercure.conf
echo "user=user" | sudo tee -a /etc/supervisor/conf.d/mercure.conf
echo "numprocs=1" | sudo tee -a /etc/supervisor/conf.d/mercure.conf
echo "startsecs=0" | sudo tee -a /etc/supervisor/conf.d/mercure.conf
echo "autostart=true" | sudo tee -a /etc/supervisor/conf.d/mercure.conf
echo "autorestart=true" | sudo tee -a /etc/supervisor/conf.d/mercure.conf
echo "environment=MERCURE_PUBLISHER_JWT_KEY=$SSE_REVIEW_MERCURE_JWT_KEY,MERCURE_SUBSCRIBER_JWT_KEY=$SSE_REVIEW_MERCURE_JWT_KEY" \
  | sudo tee -a /etc/supervisor/conf.d/mercure.conf

sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl restart mercure
