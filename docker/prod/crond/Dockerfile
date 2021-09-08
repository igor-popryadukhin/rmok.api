FROM library/docker:stable

ARG APP_ENV=dev
ENV HOME_DIR=/opt/crontab

RUN apk add --no-cache --virtual .run-deps bash jq \
    && mkdir -p ${HOME_DIR}/jobs ${HOME_DIR}/projects \
    && adduser -S docker -D \
    && sed -i "s/999/99/" /etc/group

COPY config.${APP_ENV}.json ${HOME_DIR}/config.json
COPY graylogger.sh /bin/graylogger.sh
COPY docker-entrypoint.sh /

RUN chmod 777 /docker-entrypoint.sh
RUN chmod 777 /bin/graylogger.sh

ENTRYPOINT ["/docker-entrypoint.sh"]

CMD ["crond","-f"]