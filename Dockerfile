FROM php:8.1-apache

# Install mysqli extension
RUN docker-php-ext-install mysqli && docker-php-ext-enable mysqli

# Install locales for UTF-8 support
RUN apt-get update && apt-get install -y \
    locales \
    && echo "en_US.UTF-8 UTF-8" > /etc/locale.gen \
    && locale-gen \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Set locale environment variables
ENV LANG=en_US.UTF-8
ENV LC_ALL=en_US.UTF-8

# Enable Apache mod_rewrite (optional, but useful)
RUN a2enmod rewrite

# Configure PHP for development with UTF-8
RUN echo "display_errors = On" > /usr/local/etc/php/conf.d/custom.ini \
    && echo "error_reporting = E_ALL" >> /usr/local/etc/php/conf.d/custom.ini \
    && echo "default_charset = UTF-8" >> /usr/local/etc/php/conf.d/custom.ini \
    && echo "mbstring.internal_encoding = UTF-8" >> /usr/local/etc/php/conf.d/custom.ini

# Set Apache to use UTF-8
RUN echo "AddDefaultCharset UTF-8" >> /etc/apache2/apache2.conf

# The project folder is mounted as the web root, so block dotfiles (.env, .git)
# and the SQL seed scripts from being served
RUN printf '<FilesMatch "^\\.">\n    Require all denied\n</FilesMatch>\n<DirectoryMatch "/(\\.git|SQL)">\n    Require all denied\n</DirectoryMatch>\n' \
    > /etc/apache2/conf-enabled/deny-private.conf

# Set working directory
WORKDIR /var/www/html

# Expose port 80
EXPOSE 80
