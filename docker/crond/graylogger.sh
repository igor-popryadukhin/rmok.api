#!/bin/sh
# Первый аргумент для скрипта graylogger.sh - команда, которая запустилась, например (docker exec nginx pwd)
COMMAND=${1}
# Тэг, с которым вывод команды будет записан в лог это команда (см. выше) без пробелов/спецсимволов, например dockerexecnginxpwd
TAG=$(echo ${COMMAND//[-._ ]/} | tr -d '/')
# В переменную MESSAGE запишем результат выполнения команды без подсветки синтаксиса
MESSAGE=$( ${COMMAND} 2>&1 | sed 's/\[[0-9;]*[mGKF]//g' )
# Служебные переменные для полей в graylog. Берутся из .env при запуске контейнера, если значения нет или оно пустое - берется значение по умолчанию (установлено после `:-`)
FACILITY=crontask_output
SOURCE=${HOST_SOURCE:-crontab_container}
# ip-адрес и порт graylog
GRAYLOG_ADDR=${GRAYLOG_ADDR:-127.0.0.1}
GRAYLOG_PORT=${GRAYLOG_PORT:-12202}
# Отправляем в graylog с помощью nc
echo -e {\"application_name\":\"${TAG}\", \"facility\":\"${FACILITY}\", \"host\":\"${SOURCE}\", \"short_message\":\"${MESSAGE}\", \"full_message\":\"${MESSAGE}\", \"level\":5 }'\'0 | nc -w 1 ${GRAYLOG_ADDR} ${GRAYLOG_PORT}