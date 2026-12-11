FROM php:8.4-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod headers

WORKDIR /var/www/html/GameReviewer

COPY *.php ./
COPY config/ ./config/
COPY components/ ./components/
COPY css/ ./css/
COPY js/ ./js/
COPY images/ ./images/

COPY docker/database.php ./config/database.php
COPY docker/apache/security.conf /etc/apache2/conf-available/gamereviewer-security.conf

RUN a2enconf gamereviewer-security \
    && apache2ctl configtest
