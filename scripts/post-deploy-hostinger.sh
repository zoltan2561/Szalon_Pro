#!/usr/bin/env bash
set -euo pipefail
set +x

fail() { echo "$*" >&2; exit 1; }
usage='Használat: post-deploy-hostinger.sh <telepített teljes SHA> [--down] [--allow-qa-dns-failure]'
[[ $# -ge 1 && $1 =~ ^[0-9a-f]{40}$ ]] || fail "$usage"
target=$1
shift
manage_maintenance=false
smoke_args=(--smoke)
for option in "$@"; do
    case "$option" in
        --down) manage_maintenance=true ;;
        --allow-qa-dns-failure) smoke_args+=(--allow-qa-dns-failure) ;;
        *) fail "$usage" ;;
    esac
done

app_root=$(pwd -P)
domain_root=$(realpath -e "$HOME/domains/szalon.pro")
[[ "$app_root" == "$domain_root/public_html" && "$app_root" == "$(git rev-parse --show-toplevel)" ]] || fail 'A szalon.pro public_html Git-gyökeréből futtasd.'
[[ -f .env && -f artisan && -f vendor/autoload.php ]] || fail 'Várd meg a hPanel telepítését és a Composer befejezését.'
check_revision() {
    [[ "$(git rev-parse --verify HEAD)" == "$target" ]] || fail 'A kiszolgált HEAD eltér a jóváhagyott kiadástól.'
}
check_revision
git diff --quiet HEAD -- || fail 'A követett állományok eltérnek a telepített committól.'
[[ ! -f storage/framework/down || "$manage_maintenance" == true ]] || fail 'Aktív karbantartás. Migrációs kiadás átvételéhez add meg a --down kapcsolót.'
php_bin=${PHP_BIN:-/opt/alt/php84/usr/bin/php}
dump_bin=${MYSQLDUMP_BIN:-mysqldump}
"$php_bin" -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);' || fail 'PHP 8.4 vagy újabb szükséges.'
command -v "$dump_bin" >/dev/null || fail 'A mysqldump nem elérhető.'
previous_umask=$(umask)
umask 077
backup_root="$domain_root/backups"
[[ ! -L "$backup_root" ]] || fail 'A mentési mappa nem lehet szimbolikus hivatkozás.'
mkdir -p -- "$backup_root"
exec 9>"$backup_root/.deploy.lock"
flock -n 9 || fail 'Egy másik utótelepítés fut.'
backup=$(mktemp -d "$backup_root/$(date -u +%Y%m%dT%H%M%SZ)-post-XXXXXX")
credentials=$(mktemp "$backup/.db-client-XXXXXX")
artisan() { "$php_bin" artisan "$@" --no-interaction; }
finish() {
    status=$?
    rm -f -- "$credentials"
    if (( status != 0 )); then
        echo "A kiadás ellenőrzése sikertelen. Mentési könyvtár: $backup" >&2
        if [[ -f storage/framework/down ]]; then
            echo 'Karbantartás aktív. Kövesd a docs/tenancy.md visszaállítási lépéseit.' >&2
        else
            echo 'A webhely nyitva van. Vesd össze a hibát a push előtti mentési ponttal.' >&2
        fi
    fi
}
trap finish EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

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

if [[ "$manage_maintenance" == true && ! -f storage/framework/down ]]; then
    artisan down --retry=60
fi
check_revision
printf '%s\n' "$target" > "$backup/deployed-sha"
"$dump_bin" --defaults-extra-file="$credentials" --single-transaction --quick --no-tablespaces --triggers "$database" | gzip > "$backup/database.sql.gz"
rm -f -- "$credentials"
git archive --format=tar.gz -o "$backup/code.tar.gz" "$target"
tar --exclude='storage/app/private/backups' -czf "$backup/files.tar.gz" storage/app public
(
    cd "$backup"
    gzip -t database.sql.gz
    gzip -dc database.sql.gz | awk '/^CREATE TABLE / {found=1} END {exit !found}'
    tar -tzf files.tar.gz >/dev/null
    tar -tzf code.tar.gz >/dev/null
    sha256sum deployed-sha database.sql.gz code.tar.gz files.tar.gz > SHA256SUMS
    sha256sum -c SHA256SUMS
)

check_revision
umask "$previous_umask"
artisan migrate --force
artisan optimize:clear
artisan filament:assets
if [[ ! -e public/storage && ! -L public/storage ]]; then
    ln -s ../storage/app/public public/storage
fi
[[ -L public/storage && -d public/storage && "$(realpath public/storage)" == "$(realpath storage/app/public)" ]] || fail 'Hibás a public/storage hivatkozás.'
artisan config:cache
artisan route:cache
artisan view:cache
artisan schedule:list > "$backup/schedule.txt"
grep -Fq salon:google-sync "$backup/schedule.txt" || fail 'Hiányzik a naptárszinkron ütemezése.'
artisan queue:restart
check_revision
bash scripts/hostinger-subdomains.sh --restore-missing
if [[ "$manage_maintenance" == true ]]; then
    artisan up
fi
artisan salon:tenants "${smoke_args[@]}" 2>&1 | tee "$backup/tenant-smoke.txt"
check_revision
printf 'Kiadás ellenőrizve: %s\nMentés: %s\n' "$target" "$backup"
