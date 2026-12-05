#!/bin/sh
set -eu

case "$MYSQL_TEST_PASSWORD" in
    ''|*[!a-zA-Z0-9]*) echo "Set an alphanumeric DB_TEST_PASSWORD" >&2; exit 1 ;;
esac

MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -u root <<SQL
CREATE DATABASE IF NOT EXISTS jewellery_test CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE USER IF NOT EXISTS 'jewellery_test'@'%' IDENTIFIED BY '$MYSQL_TEST_PASSWORD';
GRANT ALL ON jewellery_test.* TO 'jewellery_test'@'%';
SQL
