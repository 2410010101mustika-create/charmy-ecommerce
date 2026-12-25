# =====================================================================
# CHARMY - image produksi (PHP 8.2 + Apache). Dipakai Render dan untuk uji lokal dengan Docker.
# Build:  docker build -t charmy .
# Jalan:  docker run --rm -p 8080:10000 --env-file .env charmy   -> http://localhost:8080
# =====================================================================
FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite headers remoteip \
    && rm -rf /var/lib/apt/lists/*

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/charmy.ini
COPY docker/entrypoint.sh /usr/local/bin/charmy-entrypoint
RUN chmod +x /usr/local/bin/charmy-entrypoint

WORKDIR /var/www/html
COPY . /var/www/html
# Folder yang perlu ditulis: log aplikasi + upload lokal (upload produksi memakai bucket S3/R2)
RUN mkdir -p backend/storage frontend/images/uploads \
    && chown -R www-data:www-data backend/storage frontend/images/uploads \
    && rm -rf frontend_old .git docker/*.md

# Render menyediakan variabel PORT (default 10000)
ENV PORT=10000
EXPOSE 10000
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
  CMD curl -fsS "http://127.0.0.1:${PORT}/backend/api/health.php" || exit 1

ENTRYPOINT ["charmy-entrypoint"]
CMD ["apache2-foreground"]
