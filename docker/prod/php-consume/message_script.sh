#!/usr/bin/env bash

php /www/bin/app messenger:consume async --limit=100 --memory-limit=1024M --time-limit=3600