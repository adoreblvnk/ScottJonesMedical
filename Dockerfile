FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    unzip \
    libzip-dev \
    mariadb-client-compat \
 && docker-php-ext-install pdo pdo_mysql zip \
 && a2enmod rewrite \
 && rm -rf /var/lib/apt/lists/*

ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri \
    -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

WORKDIR /var/www/html

COPY config/schema.sql /config/schema.sql
COPY config/seed_data.sql /config/seed_data.sql
COPY config/seed_db.sh /config/seed_db.sh
RUN chmod +x /config/seed_db.sh

RUN cat >/usr/local/bin/start-web <<'SH'
#!/bin/sh
set -eu

DB_HOST="${DB_HOST:-db}"
DB_NAME="${DB_NAME:-scott_jones_medical}"
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-root}"
MAX_RETRIES="${DB_MAX_RETRIES:-30}"
SLEEP_SECONDS="${DB_RETRY_SLEEP:-2}"

i=0
echo "Waiting for MySQL at ${DB_HOST}..."
while [ "$i" -lt "$MAX_RETRIES" ]; do
  if php -r '
    try {
      new PDO(
        "mysql:host=" . getenv("DB_HOST") . ";dbname=" . getenv("DB_NAME"),
        getenv("DB_USER"),
        getenv("DB_PASS")
      );
      exit(0);
    } catch (Throwable $e) {
      exit(1);
    }
  '; then
    echo "MySQL is ready."
    break
  fi

  i=$((i + 1))
  echo "MySQL not ready yet (${i}/${MAX_RETRIES}). Retrying in ${SLEEP_SECONDS}s..."
  sleep "$SLEEP_SECONDS"
done

if [ "$i" -ge "$MAX_RETRIES" ]; then
  echo "MySQL did not become available in time."
  exit 1
fi

exec apache2-foreground
SH

RUN chmod +x /usr/local/bin/start-web
CMD ["start-web"]
