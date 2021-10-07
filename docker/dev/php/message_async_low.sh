#!/usr/bin/env bash

php /www/bin/app messenger:consume async_low --limit=10 --memory-limit=1024M --time-limit=3600 -vvv