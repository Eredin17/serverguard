# ServerGuard — PHP 8.2 + Apache (เชื่อมต่อ MySQL/MariaDB ผ่าน PDO)
FROM php:8.2-apache

# โมดูล PHP ที่ระบบต้องใช้ (pdo_mysql สำหรับ MySQL/MariaDB) และใช้ php.ini แบบ production
RUN docker-php-ext-install pdo pdo_mysql mysqli \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && a2enmod headers

COPY docker/serverguard.ini  $PHP_INI_DIR/conf.d/zz-serverguard.ini
COPY docker/apache-serverguard.conf /etc/apache2/conf-available/serverguard.conf
RUN a2enconf serverguard

COPY --chown=www-data:www-data . /var/www/html/

EXPOSE 80
