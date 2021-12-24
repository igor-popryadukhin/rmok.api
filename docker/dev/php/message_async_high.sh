#!/usr/bin/env sh

php /www/bin/app messenger:consume async_high --limit=500 --memory-limit=1024M --time-limit=3600 -vvv