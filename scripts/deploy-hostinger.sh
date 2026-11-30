#!/usr/bin/env bash
set -euo pipefail
set +x
previous_umask=$(umask)
umask 077

fail() { echo "$*" >&2; exit 1; }
[[ $# == 1 || ($# == 2 && "$2" == --pause-for-demo-links) ]] || fail 'Használat: deploy-hostinger.sh <teljes commit SHA vagy tag> [--pause-for-demo-links]'
ref=$1
pause_for_links=${2:-}
[[ -z "$pause_for_links" || -t 0 ]] || fail 'A kézi demóátkapcsoláshoz interaktív terminál szükséges.'
[[ "$ref" =~ ^[a-zA-Z0-9][a-zA-Z0-9._/-]*$ ]] || fail 'Érvénytelen tag vagy SHA.'
app_root=$(pwd -P)
[[ "$app_root" == "$(git rev-parse --show-toplevel)" && -f artisan && -f .env ]] || fail 'A telepített Laravel Git-gyökérből futtasd.'
[[ -z $(git status --porcelain --untracked-files=all) ]] || fail 'A munkafa nem tiszta.'
[[ ! -f storage/framework/down ]] || fail 'A webhely már karbantartási módban van.'
php_bin=${PHP_BIN:-/opt/alt/php84/usr/bin/php}
composer_bin=${COMPOSER_BIN:-$(command -v composer)}
dump_bin=${MYSQLDUMP_BIN:-mysqldump}
"$php_bin" -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);' || fail 'PHP 8.4 vagy újabb szükséges.'
command -v "$dump_bin" >/dev/null || fail 'A mysqldump nem elérhető.'
backup_root=$(realpath -m "${BACKUP_ROOT:-$(dirname "$app_root")/backups}")
[[ "$backup_root" != "$app_root" && "$backup_root" != "$app_root/"* ]] || fail 'A mentési cél a webgyökéren kívül legyen.'
mkdir -p -- "$backup_root"
exec 9>"$backup_root/.deploy.lock"
flock -n 9 || fail 'Egy másik kiadás fut.'
git fetch --tags origin
if [[ "$ref" =~ ^[0-9a-fA-F]{40}$ ]]; then
    target=$(git rev-parse --verify "$ref^{commit}")
else
    target=$(git rev-parse --verify "refs/tags/$ref^{commit}")
fi
previous=$(git rev-parse HEAD)
backup=$(mktemp -d "$backup_root/$(date -u +%Y%m%dT%H%M%SZ)-XXXXXX")
credentials=$(mktemp "$backup_root/.db-client-XXXXXX")
maintenance=false
switching=false
artisan() { "$php_bin" artisan "$@" --no-interaction; }
finish() {
    status=$?
    rm -f -- "$credentials"
    if [[ $status != 0 ]]; then
        echo "Sikertelen kiadás. Mentési könyvtár: $backup" >&2
        if [[ "$maintenance" == true && "$switching" == false ]]; then artisan up; fi
        if [[ "$maintenance" == true && "$switching" == true ]]; then echo 'Karbantartási mód aktív. Kövesd a visszaállítási eljárást.' >&2; fi
    fi
}
trap finish EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
printf '%s\n' "$previous" > "$backup/previous-sha"
printf '%s\n' "$target" > "$backup/target-sha"

# A Laravel által feloldott adatbázis-beállítások csak a privát kliensfájlba kerülnek.
database=$("$php_bin" /dev/stdin "$credentials" <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$config = $app->make('db')->connection()->getConfig();
if (!in_array($config['driver'], ['mysql', 'mariadb'], true) || !preg_match('/^[a-zA-Z0-9_][a-zA-Z0-9_-]*$/D', $config['database'])) {
    exit(1);
}
$options = ['host' => $config['host'], 'port' => $config['port'], 'user' => $config['username'], 'password' => $config['password'], 'socket' => $config['unix_socket'] ?? null, 'ssl-ca' => $config['options'][PDO::MYSQL_ATTR_SSL_CA] ?? null];
$ini = "[client]\n";
foreach ($options as $key => $value) {
    if ($value !== null && $value !== '') {
        $ini .= $key.'="'.strtr((string) $value, ["\\" => "\\\\", '"' => '\\"', "\n" => '\n', "\r" => '\r', "\t" => '\t'])."\"\n";
    }
}
if (file_put_contents($argv[1], $ini) !== strlen($ini)) {
    exit(1);
}
echo $config['database'];
PHP
)
artisan down --retry=60
maintenance=true
"$dump_bin" --defaults-extra-file="$credentials" --single-transaction --quick --no-tablespaces --triggers "$database" > "$backup/database.sql"
[[ -s "$backup/database.sql" ]] && grep -q '^CREATE TABLE ' "$backup/database.sql" || fail 'A mentésben nincs ellenőrizhető adatbázisséma.'
gzip "$backup/database.sql"
git archive --format=tar.gz -o "$backup/code.tar.gz" "$previous"
tar --exclude='storage/app/private/backups' -czf "$backup/files.tar.gz" storage/app public
(
    cd "$backup"
    gzip -t database.sql.gz
    tar -tzf files.tar.gz >/dev/null
    tar -tzf code.tar.gz >/dev/null
    sha256sum previous-sha target-sha database.sql.gz code.tar.gz files.tar.gz > SHA256SUMS
    sha256sum -c SHA256SUMS
)

switching=true
umask "$previous_umask"
git checkout --detach "$target"
"$php_bin" "$composer_bin" install --no-dev --prefer-dist --no-interaction --optimize-autoloader
artisan optimize:clear
artisan migrate --force
artisan salon:install-demo-tenants
artisan filament:assets
if [[ ! -e public/storage && ! -L public/storage ]]; then artisan storage:link; fi
[[ -L public/storage && -d public/storage && "$(realpath public/storage)" == "$(realpath storage/app/public)" ]] || fail 'Hibás a public/storage hivatkozás.'
artisan config:cache
artisan route:cache
artisan view:cache
artisan schedule:list > "$backup/schedule.txt"
grep -Fq salon:google-sync "$backup/schedule.txt" || fail 'Hiányzik a naptárszinkron ütemezése.'
if [[ -n "$pause_for_links" ]]; then
    echo 'A demók elkészültek. A második munkamenetben végezd el a dokumentált symlinkcserét.'
    read -r -p 'A két hivatkozás ellenőrzése után nyomj Entert. '
    for slug in barber nails; do
        [[ -L "$slug" && "$(realpath "$slug")" == "$app_root" ]] || fail "A(z) $slug még nem a közös gyökérre mutat."
    done
fi
artisan queue:restart
artisan up
maintenance=false
artisan salon:tenants --smoke | tee "$backup/tenant-smoke.txt"
printf 'Sikeres kiadás: %s\nMentés és ellenőrzések: %s\n' "$target" "$backup"
