FROM public.ecr.aws/docker/library/composer:2@sha256:d301f89c4b4af25be5c735b80cac42e3caaa06c638006b10fa81ab39c4d92646 AS dependencies
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader
COPY app ./app
COPY database/seeders ./database/seeders
RUN composer dump-autoload --no-dev --classmap-authoritative --no-scripts

FROM public.ecr.aws/docker/library/php:8.4-apache-bookworm@sha256:72f974692444088364ed5a3e0ee089cfffa2fa710874ced3188a7719ca40c6bd
WORKDIR /var/www/html
RUN a2enmod rewrite ssl && php -r 'exit(extension_loaded("pdo_sqlite") ? 0 : 1);'
COPY docker/his.conf /etc/apache2/sites-available/000-default.conf
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/his-entrypoint
COPY . .
COPY --from=dependencies /app/vendor ./vendor
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
ENTRYPOINT ["his-entrypoint"]
CMD ["apache2-foreground"]
