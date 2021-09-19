#!/usr/bin/env bash

php /www/bin/app messenger:consume async --limit=5 --memory-limit=1024M --time-limit=3600 -vvv