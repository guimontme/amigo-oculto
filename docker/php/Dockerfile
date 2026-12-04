FROM php:8.3-fpm-alpine
RUN docker-php-ext-install pdo_mysql \
 && php -m | grep -q sodium
RUN { echo 'expose_php=0'; echo 'display_errors=0'; echo 'log_errors=1'; \
      echo 'date.timezone=America/Sao_Paulo'; } > /usr/local/etc/php/conf.d/app.ini
WORKDIR /var/www/html
