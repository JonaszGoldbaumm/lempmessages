FROM nginx:latest

RUN rm /etc/nginx/conf.d/default.conf

COPY sites/brilliantapp.conf /etc/nginx/conf.d/brilliantapp.conf

COPY . /var/www/html/
WORKDIR /var/www/html
EXPOSE 80