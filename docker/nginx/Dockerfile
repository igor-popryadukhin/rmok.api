FROM nginx:latest

COPY ./*.conf /etc/nginx/
COPY ./sites-enabled/*.conf /etc/nginx/sites-enabled/

EXPOSE 80

CMD ["nginx", "-g", "daemon off;"]