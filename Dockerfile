FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends ca-certificates \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install mysqli && a2enmod rewrite

# Prefer index.php over index.html so / opens the PHP app directly
RUN echo "DirectoryIndex index.php index.html" > /etc/apache2/conf-available/dirindex.conf \
    && a2enconf dirindex

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

# Render passes the port in $PORT; make Apache listen on it.
ENV PORT=10000
CMD ["bash", "-c", "sed -i \"s/Listen 80/Listen ${PORT}/\" /etc/apache2/ports.conf && sed -i \"s/<VirtualHost \\*:80>/<VirtualHost *:${PORT}>/\" /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
