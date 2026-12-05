#!/bin/sh
set -eu

install -d -o www-data -g www-data \
    storage/app/private storage/app/public storage/logs \
    storage/framework/cache/data storage/framework/sessions storage/framework/views
exec docker-php-entrypoint "$@"
