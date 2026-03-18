FROM php:8.2-apache

RUN docker-php-ext-install mysqli \
    && a2enmod rewrite

WORKDIR /var/www/html

COPY docker/render-entrypoint.sh /usr/local/bin/render-entrypoint.sh
RUN chmod +x /usr/local/bin/render-entrypoint.sh

COPY . /var/www/html

RUN mkdir -p /var/www/html/data/blueprints /var/www/html/data/blueprint_components \
    && chown -R www-data:www-data /var/www/html

EXPOSE 10000

CMD ["render-entrypoint.sh"]
