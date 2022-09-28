#!/usr/bin/env sh

php /srv/www/bin/console messenger:consume async --limit=5 --memory-limit=1024M --time-limit=3600 -vvv