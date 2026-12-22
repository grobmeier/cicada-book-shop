#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
docker run --rm --network none --read-only --tmpfs /tmp --user 33:33 \
    -v "$PWD:/src:ro" -w /tmp php:8.4-cli sh -ec '
mkdir demo
cd /src
cp -R catalogue.php shop.php samples lib views public /tmp/demo/
cd /tmp/demo
touch .isolated-test
find . -name "*.php" -exec php -l {} \;
php /src/tests/verify.php
'
