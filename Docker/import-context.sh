#!/bin/sh
set -eu
cd /app

# Manual imports and the scheduled batch share this lock and data volume.
# Exit 75 means another import already holds the lock.
exec flock --nonblock --conflict-exit-code 75 --no-fork \
    /app/var/data/import.lock \
    php bin/console app:air-quality:execute-context --no-interaction "$@"
