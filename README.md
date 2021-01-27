# RMOK
[![pipeline status](https://gitlab.com/iprus74/rmok/badges/develop/pipeline.svg)](https://gitlab.com/iprus74/rmok/-/commits/develop)
CRM для работы операторов

## Установка

Процедура установки состоит из нескольких команд _docker-compose_

Предполагается что вы клонировали репозиторий и установили docker & docker-compose

```bash
PS D:\Projects\rmok> docker-compose version
-------------------------------------------------------
docker-compose version 1.27.4, build 40524192
docker-py version: 4.3.1
CPython version: 3.7.4
OpenSSL version: OpenSSL 1.1.1c  28 May 2019
--------------------------------------------------------


PS D:\Projects\rmok> docker version
--------------------------------------------------------
Client: Docker Engine - Community
 Cloud integration  0.1.18
 Version:           19.03.13
 API version:       1.40
 Go version:        go1.13.15
 Git commit:        4484c46d9d
 Built:             Wed Sep 16 17:00:27 2020
 OS/Arch:           windows/amd64
 Experimental:      true

Server: Docker Engine - Community
 Engine:
  Version:          19.03.13
  API version:      1.40 (minimum version 1.12)
  Go version:       go1.13.15
  Git commit:       4484c46d9d
  Built:            Wed Sep 16 17:01:06 2020
  OS/Arch:          linux/amd64
  Experimental:     false
 containerd:
  Version:          1.3.7
  GitCommit:        8fba4e9a7d01810a393d5d25a3621dc101981175
 runc:
  Version:          1.0.0-rc10
  GitCommit:        dc9208a3303feef5b3839f4323d9beb36df0a9dd
 docker-init:
  Version:          0.18.0
  GitCommit:        fec3683
--------------------------------------------------------
```

Команды для развёртывания проекта
```bash
docker-compose build
docker-compose up -d
docker-compose exec app composer i
docker-compose exec app php bin/console doctrine:schema:create
docker-compose exec app php bin/console doctrine:fixtures:load

Важно! У вас в наличии должен быть секретный ключ.
docker-compose exec app php bin/console secrets:decrypt-to-local
```

## Использование

http://localhost:8900/{methods}