#!/usr/bin/env bash

[[ -z "${SYMFONY_ENV}" ]] && { echo "Требуется SYMFONY_ENV"; exit 126; }
[[ -z "${WS_ENV}" ]] && { echo "Требуется WS_ENV"; exit 126; }
[[ -z "${SSE_MERCURE_JWT_KEY}" ]] && { echo "Требуется SSE_MERCURE_JWT_KEY"; exit 126; }
[[ -z "${SSE_MERCURE_EXTRA_DIRECTIVES}" ]] && { echo "Требуется SSE_MERCURE_EXTRA_DIRECTIVES"; exit 126; }

PHP_MAJOR_VERSION=$(php -r 'echo PHP_MAJOR_VERSION;')

if [ $PHP_MAJOR_VERSION -lt 8 ]; then
  echo "Version PHP 8 required"
  exit 2
fi

php -v
composer -v

ls -la

echo $SYMFONY_ENV | base64 -di > ./.env.local

composer symfony:dump-env prod
composer install --ignore-platform-reqs

sudo chmod -R 777 /home/user/www/rmok.app/var

php bin/console cache:clear
php bin/app doctrine:cache:clear-result
php bin/app doctrine:cache:clear-query
php bin/app doctrine:cache:clear-metadata
php bin/console doctrine:schema:update --dump-sql --force

## ===== QUEUE =====================================================================
QUEUE_WORKER_FILE=/etc/supervisor/conf.d/messenger-worker.conf
QUEUE_WORKDIR="/home/user/www/rmok.app"

sudo rm -f $QUEUE_WORKER_FILE

echo "[program:messenger-consume]" | sudo tee $QUEUE_WORKER_FILE
echo "directory=$QUEUE_WORKDIR" | sudo tee -a $QUEUE_WORKER_FILE
echo "command=php bin/console messenger:consume async_high async_low --limit=100 --memory-limit=1024M --time-limit=3600" | sudo tee -a $QUEUE_WORKER_FILE
echo "user=www-data" | sudo tee -a $QUEUE_WORKER_FILE
echo "numprocs=2" | sudo tee -a $QUEUE_WORKER_FILE
echo "startsecs=0" | sudo tee -a $QUEUE_WORKER_FILE
echo "autostart=true" | sudo tee -a $QUEUE_WORKER_FILE
echo "autorestart=true" | sudo tee -a $QUEUE_WORKER_FILE
echo "process_name=%(program_name)s_%(process_num)02d" | sudo tee -a $QUEUE_WORKER_FILE
echo "environment=MESSENGER_CONSUMER_NAME=%(program_name)s_%(process_num)02d" | sudo tee -a $QUEUE_WORKER_FILE

sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl stop messenger-consume:*
sleep 3
sudo supervisorctl start messenger-consume:*
## ===== QUEUE =====================================================================


## ===== WS ========================================================================
USER=user
WS_WORKDIR="/home/user/www/rmok.ws"
WS_WORKER_CONF=/etc/supervisor/conf.d/ws-worker.conf

[ ! -d $WS_WORKDIR ] && mkdir -p $WS_WORKDIR

rsync -rq --delete --exclude='node_modules' ./services/ws/* $WS_WORKDIR

npm i --prefix $WS_WORKDIR

echo $WS_ENV | base64 -di > "$WS_WORKDIR/.env"

npm run build --prefix $WS_WORKDIR

sudo rm -f $WS_WORKER_CONF

echo "[program:rmok-ws]" | sudo tee $WS_WORKER_CONF
echo "directory=$WS_WORKDIR" | sudo tee -a $WS_WORKER_CONF
echo "command=node ./dist/index.js" | sudo tee -a $WS_WORKER_CONF
echo "user=$USER" | sudo tee -a $WS_WORKER_CONF
echo "numprocs=1" | sudo tee -a $WS_WORKER_CONF
echo "startsecs=0" | sudo tee -a $WS_WORKER_CONF
echo "autostart=true" | sudo tee -a $WS_WORKER_CONF
echo "autorestart=true" | sudo tee -a $WS_WORKER_CONF

sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl stop rmok-ws
sleep 3
sudo supervisorctl restart rmok-ws
# ===== WS ========================================================================


# ===== MERCURE ===================================================================
USER=user
MERCURE_WORKER_CONF=/etc/supervisor/conf.d/mercure.conf
MERCURE_WORKDIR="/home/user/www/rmok.mercure"
MERCURE="$MERCURE_WORKDIR/mercure"
MERCURE_SERVER_NAME=":4400"
MERCURE_PUBLISHER_JWT_KEY=$SSE_MERCURE_JWT_KEY
MERCURE_SUBSCRIBER_JWT_KEY=$SSE_MERCURE_JWT_KEY
MERCURE_EXTRA_DIRECTIVES=$SSE_MERCURE_EXTRA_DIRECTIVES

[ ! -d $MERCURE_WORKDIR ] && mkdir -p $MERCURE_WORKDIR

# Загрузка бинарника mercure
if [ ! -e $MERCURE ]; then
    wget https://github.com/dunglas/mercure/releases/download/v0.13.0/mercure_0.13.0_Linux_x86_64.tar.gz \
      -O "$MERCURE_WORKDIR/mercure.tar.gz"

    tar -zxvf "$MERCURE_WORKDIR/mercure.tar.gz" --directory "$MERCURE_WORKDIR/"

    sudo chmod +x "$MERCURE"

    rm -f "$MERCURE_WORKDIR/mercure.tar.gz"
fi

sudo rm -f $MERCURE_WORKER_CONF

echo "[program:mercure]" | sudo tee -a $MERCURE_WORKER_CONF
echo "directory=$MERCURE_WORKDIR" | sudo tee -a $MERCURE_WORKER_CONF
echo "command=$MERCURE run -config Caddyfile.dev" | sudo tee -a $MERCURE_WORKER_CONF
echo "user=$USER" | sudo tee -a $MERCURE_WORKER_CONF
echo "numprocs=1" | sudo tee -a $MERCURE_WORKER_CONF
echo "startsecs=0" | sudo tee -a $MERCURE_WORKER_CONF
echo "autostart=true" | sudo tee -a $MERCURE_WORKER_CONF
echo "autorestart=true" | sudo tee -a $MERCURE_WORKER_CONF
echo "environment="`
  `"SERVER_NAME=\"${MERCURE_SERVER_NAME}\""`
  `",MERCURE_PUBLISHER_JWT_KEY=\"${MERCURE_PUBLISHER_JWT_KEY}\""`
  `",MERCURE_SUBSCRIBER_JWT_KEY=\"${MERCURE_SUBSCRIBER_JWT_KEY}\""`
  `",MERCURE_EXTRA_DIRECTIVES=\"${MERCURE_EXTRA_DIRECTIVES}\"" | sudo tee -a $MERCURE_WORKER_CONF

sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl stop mercure
sleep 3
sudo supervisorctl start mercure
# ===== MERCURE ===================================================================

# ===== AUTODIALER ===================================================================
AUTODIALER_WORKDIR="/home/user/www/rmok.app"
AUTODIALER_WORKER_FILE=/etc/supervisor/conf.d/autodialer-worker.conf

echo "[program:autodialer]" | sudo tee $AUTODIALER_WORKER_FILE
echo "directory=$AUTODIALER_WORKDIR" | sudo tee -a $AUTODIALER_WORKER_FILE
echo "command=php bin/console autodialer:process-manager" | sudo tee -a $AUTODIALER_WORKER_FILE
echo "user=www-data" | sudo tee -a $AUTODIALER_WORKER_FILE
echo "numprocs=1" | sudo tee -a $AUTODIALER_WORKER_FILE
echo "startsecs=0" | sudo tee -a $AUTODIALER_WORKER_FILE
echo "autostart=true" | sudo tee -a $AUTODIALER_WORKER_FILE
echo "autorestart=true" | sudo tee -a $AUTODIALER_WORKER_FILE

sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl stop autodialer
sleep 5
sudo supervisorctl start autodialer
# ===== AUTODIALER ===================================================================


sudo systemctl restart php8.0-fpm.service