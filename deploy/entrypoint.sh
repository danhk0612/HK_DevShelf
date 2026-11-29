#!/bin/sh
set -eu
php /usr/local/bin/devshelf-configure.php
exec apache2-foreground
