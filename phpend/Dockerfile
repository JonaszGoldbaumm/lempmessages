FROM php:8.2-fpm-alpine

WORKDIR /var/www/html

COPY . .

RUN docker-php-ext-install mysqli

EXPOSE 9000

CMD [ "php-fpm" ]