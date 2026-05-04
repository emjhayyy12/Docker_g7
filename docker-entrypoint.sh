#!/bin/sh
set -e

: "${DB_HOST:=db}"
: "${DB_PORT:=3306}"
: "${DB_USER:=root}"
: "${DB_PASSWORD:=root}"

# Wait for MySQL/MariaDB only when a DB host is provided.
if [ -n "$DB_HOST" ]; then
  echo "Waiting for database at $DB_HOST:$DB_PORT ..."
  i=0
  until mysqladmin ping -h"$DB_HOST" -P"$DB_PORT" -u"$DB_USER" -p"$DB_PASSWORD" --silent; do
    i=$((i+1))
    if [ "$i" -ge 40 ]; then
      echo "Database is not ready after waiting. Continuing so the PHP error can be displayed."
      break
    fi
    sleep 2
  done
fi

exec "$@"
