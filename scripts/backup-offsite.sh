#!/usr/bin/env bash
# Run as the deployment user from the application root, with SSH keys configured.
set -euo pipefail
umask 077
: "${BACKUP_DESTINATION:?Set BACKUP_DESTINATION=user@backup-host:/private/directory/}"
if [[ "$BACKUP_DESTINATION" != *:* || "$BACKUP_DESTINATION" != */ || "$BACKUP_DESTINATION" == -* ]]; then
    echo 'BACKUP_DESTINATION harus berupa tujuan SSH dengan direktori berakhiran /.' >&2
    exit 1
fi
metadata=$(mktemp)
trap 'rm -f "$metadata"' EXIT
php artisan app:backup --no-ansi > "$metadata"
snapshot=$(php -r '$data = json_decode(file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR); echo $data["path"];' "$metadata")
directory=$(dirname "$snapshot")
filename=$(basename "$snapshot")
(cd "$directory" && sha256sum "$filename" > "$filename.sha256")
rsync --archive --protect-args --chmod=F600 -- "$snapshot" "$snapshot.sha256" "$BACKUP_DESTINATION"
printf 'Cadangan off-server terkirim: %s UTC %s\n' "$filename" "$(date -u +%FT%TZ)"
