#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

# Update Apache listening port to match Render's dynamic $PORT
sed -i "s/Listen [0-9]\+/Listen ${PORT}/g" /etc/apache2/ports.conf
if ! grep -q "^Listen ${PORT}$" /etc/apache2/ports.conf; then
    echo "Listen ${PORT}" > /etc/apache2/ports.conf
fi

sed -i "s/<VirtualHost \*:[0-9]\+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Configure Apache reverse proxy fixes (prevent :10000 port leaks in redirects) and enable .htaccess
cat << 'EOF' > /etc/apache2/conf-available/render-proxy.conf
ServerName localhost
UseCanonicalName Off
UseCanonicalPhysicalPort Off

<Directory /var/www/>
    Options Indexes FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>

<Directory /var/www/html/>
    Options Indexes FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
EOF

a2enconf render-proxy >/dev/null 2>&1 || true

# Also ensure AllowOverride All in main apache2.conf
sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground
