FROM php:8.3-apache

# Dependencias del sistema y soporte WebP/PNG/JPEG para GD (PwaManifestController)
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libwebp-dev \
    libzip-dev \
    libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) pdo_mysql gd zip mbstring bcmath opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Habilitar mod_rewrite de Apache
RUN a2enmod rewrite

# Instalar Composer oficial
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

# Instalar dependencias PHP de producción
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# Script de arranque compatible con el puerto dinámico ($PORT) de Railway
RUN printf '#!/bin/sh\n\
set -e\n\
PORT="${PORT:-8080}"\n\
echo "Listen ${PORT}" > /etc/apache2/ports.conf\n\
cat <<EOF > /etc/apache2/sites-available/000-default.conf\n\
<VirtualHost *:${PORT}>\n\
    DocumentRoot /var/www/html/public\n\
    <Directory /var/www/html/public>\n\
        Options FollowSymLinks\n\
        AllowOverride All\n\
        Require all granted\n\
    </Directory>\n\
    ErrorLog \${APACHE_LOG_DIR}/error.log\n\
    CustomLog \${APACHE_LOG_DIR}/access.log combined\n\
</VirtualHost>\n\
EOF\n\
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/public\n\
rm -rf public/storage\n\
php artisan storage:link\n\
php artisan migrate --force\n\
if php -r '\''require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); exit(App\\Models\\Pharmacy::count() === 0 ? 0 : 1);'\''; then\n\
  php artisan db:seed --force\n\
elif [ ! -f storage/app/public/logos/farmacia-dalton.webp ]; then\n\
  php artisan db:seed --class=AssetSeeder --force\n\
fi\n\
php artisan db:seed --class=TriviaSeeder --force\n\
php artisan db:seed --class=DemoKeychainSeeder --force\n\
php artisan db:seed --class=DemoPresentationSeeder --force\n\
chown -R www-data:www-data storage bootstrap/cache\n\
php artisan config:clear\n\
exec apache2-foreground\n' > /usr/local/bin/start-container \
    && chmod +x /usr/local/bin/start-container

EXPOSE 8080
CMD ["/usr/local/bin/start-container"]