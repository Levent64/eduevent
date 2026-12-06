FROM docker.io/library/php:8.3-apache

# Make Apache (www-data) use the same ids as the owner of ./backend on the host, so it can read the
# bind-mounted files even when they are not world-readable. Defaults = the image's own ids (no change).
ARG WWW_UID=33
ARG WWW_GID=33
RUN groupmod -o -g ${WWW_GID} www-data && usermod -o -u ${WWW_UID} -g ${WWW_GID} www-data

RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite headers

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN sed -ri -e "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf \
    && printf '<Directory %s>\n\tOptions -Indexes +FollowSymLinks\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n' "${APACHE_DOCUMENT_ROOT}" > /etc/apache2/conf-available/eduevent.conf \
    && a2enconf eduevent

WORKDIR /var/www/html
