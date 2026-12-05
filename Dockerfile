FROM php:8.2-apache

# Install system dependencies and PHP extensions required for MySQL, GD, and Zip
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    zlib1g-dev \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) mysqli pdo_mysql gd zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Configure PHP production output buffering and clean error logging
RUN printf "output_buffering = 4096\ndisplay_errors = Off\nlog_errors = On\n" > /usr/local/etc/php/conf.d/render.ini

# Set working directory
WORKDIR /var/www/html

# Copy application source into Apache DocumentRoot
COPY chatbot1/ /var/www/html/

# Copy and prepare startup script (normalize CRLF line endings)
COPY start.sh /usr/local/bin/start.sh
RUN sed -i 's/\r$//' /usr/local/bin/start.sh && chmod +x /usr/local/bin/start.sh

# Ensure writable directories for uploads and QR cache
RUN mkdir -p /var/www/html/uploads /var/www/html/libs/phpqrcode/cache \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 775 /var/www/html/uploads /var/www/html/libs/phpqrcode/cache

EXPOSE 10000

CMD ["/usr/local/bin/start.sh"]
