#!/bin/sh
set -eu

DB_HOST="${DB_HOST:-db}"
DB_NAME="${DB_NAME:-scott_jones_medical}"
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-root}"

mysql --skip-ssl -h"${DB_HOST}" -u"${DB_USER}" -p"${DB_PASS}" "${DB_NAME}" < /config/schema.sql
mysql --skip-ssl -h"${DB_HOST}" -u"${DB_USER}" -p"${DB_PASS}" "${DB_NAME}" < /config/seed_data.sql

echo "Schema + seed completed."
