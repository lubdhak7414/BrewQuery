FROM php:8.2-apache
RUN docker-php-ext-install pdo pdo_mysql
# Log errors instead of printing them to visitors
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html
