FROM nginx:latest

COPY ./docker/nginx/dev/app/nginx.conf /etc/nginx/nginx.conf
COPY ./docker/nginx/dev/app/fastcgi.conf /etc/nginx/fastcgi.conf
COPY ./docker/nginx/dev/app/vhost.conf /etc/nginx/sites-enabled/vhost.conf

EXPOSE 80

CMD ["nginx", "-g", "daemon off;"]
