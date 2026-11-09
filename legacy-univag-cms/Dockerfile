FROM php:8.2-apache

WORKDIR /var/www/html

# Install PHP extensions
RUN apt-get update && apt-get install -y libzip-dev && \
    docker-php-ext-install pdo pdo_mysql mysqli zip && \
    a2enmod rewrite headers

# PHP upload/post limits for backup restore
COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/uploads.ini

# Apache vhost
COPY docker/apache/vhost.conf /etc/apache2/sites-available/000-default.conf

# Create writable directories with correct ownership
# (volumes will overlay these, but the entrypoint fixes ownership at runtime)
RUN mkdir -p /var/www/html/data /var/www/html/media && \
    chown -R www-data:www-data /var/www/html && \
    chmod -R 755 /var/www/html

# Entrypoint fixes permissions on bind-mounted volumes at startup
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
