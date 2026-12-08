<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class SubdomainLinker
{
    public function isLinked(Tenant $tenant): bool
    {
        $configured = config('salon.subdomain_root');
        $root = $configured ? realpath($configured) : false;
        if (! $root || basename($root) !== 'public_html' || ! preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $tenant->slug)
            || $tenant->domain !== $tenant->slug.'.'.config('tenancy.base_domain')) {
            return false;
        }
        $directory = $root.DIRECTORY_SEPARATOR.$tenant->slug;

        return is_link($directory) && realpath($directory) === $root;
    }

    public function link(Tenant $tenant, bool $dryRun): string
    {
        $slug = $tenant->slug;
        if (! $tenant->exists || (int) $tenant->id === 1 || ! preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $slug)
            || $tenant->domain !== $slug.'.'.config('tenancy.base_domain')) {
            throw new RuntimeException('A példány webcíme nem köthető be.');
        }

        return Cache::lock('subdomain-link:'.$slug, 60)->block(5, function () use ($slug, $dryRun): string {
            $configured = config('salon.subdomain_root');
            $root = $configured ? realpath($configured) : false;
            if (! $root || basename($root) !== 'public_html' || ! is_dir($root)) {
                throw new RuntimeException('Állítsd be a SALON_SUBDOMAIN_ROOT értékét a közös public_html mappára.');
            }
            $source = $root.DIRECTORY_SEPARATOR.$slug;
            $file = $source.'/default.php';
            if (is_link($source) || ! is_dir($source) || realpath($source) !== $source
                || array_values(array_diff(scandir($source), ['.', '..'])) !== ['default.php']
                || is_link($file) || ! is_file($file) || filesize($file) > 1048576) {
                throw new RuntimeException('Csak az egyetlen Hostinger-helykitöltőt tartalmazó mappa köthető be.');
            }
            $contents = file_get_contents($file);
            if (! is_string($contents) || ! $this->isHostingPlaceholder($contents)) {
                throw new RuntimeException('A default.php nem azonosítható Hostinger-helykitöltőként.');
            }
            $directory = dirname($root).'/subdomain-placeholders';
            $backup = $directory.'/'.$slug.'-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4));
            if (! $this->canCreateSymlink()) {
                $message = $this->shellInstructions($root, $slug, hash('sha256', $contents));
                if ($dryRun) {
                    return $message;
                }

                throw new RuntimeException($message);
            }
            if ($dryRun) {
                return 'Próba: '.$source.' mentése ide: '.$backup.'; utána hivatkozás a közös gyökérre.';
            }
            if (is_link($directory) || (! is_dir($directory) && ! mkdir($directory, 0700))) {
                throw new RuntimeException('A mentési mappa nem elérhető.');
            }
            if (! rename($source, $backup)) {
                throw new RuntimeException('A helykitöltő mentése sikertelen.');
            }
            try {
                if (! symlink('.', $source)) {
                    throw new RuntimeException('A hivatkozás létrehozása sikertelen.');
                }
            } catch (\Throwable $exception) {
                if (! file_exists($source) && ! is_link($source)) {
                    rename($backup, $source);
                }
                throw $exception;
            }

            return 'Aldomain bekötve. A helykitöltő mentése: '.$backup;
        });
    }

    protected function canCreateSymlink(): bool
    {
        return function_exists('symlink');
    }

    private function shellInstructions(string $root, string $slug, string $digest): string
    {
        return strtr(<<<'BASH'
A PHP symlink() függvénye le van tiltva. A helykitöltő az eredeti helyén van. Futtasd SSH-n, Bash alatt az alábbi blokkot, majd ellenőrizd újra az elérhetőséget.
(
set -eu
cd -- ROOT
test "$(pwd -P)" = "$(git rev-parse --show-toplevel)"
slug=SLUG
test -d "$slug" && test ! -L "$slug" || exit 1
test "$(find "$slug" -mindepth 1 -maxdepth 1 -printf x)" = x
test -f "$slug/default.php" && test ! -L "$slug/default.php" || exit 1
printf '%s  %s\n' DIGEST "$slug/default.php" | sha256sum -c -
test ! -L ../subdomain-placeholders
mkdir -p -m 700 ../subdomain-placeholders
backup=$(mktemp -d "../subdomain-placeholders/$slug-XXXXXXXX")
exclude=$(git rev-parse --git-path info/exclude)
grep -Fqx -- "/$slug" "$exclude" || printf '\n/%s\n' "$slug" >> "$exclude"
mv -T -- "$slug" "$backup"
if ! ln -sT . "$slug"; then mv -Tn -- "$backup" "$slug"; exit 1; fi
test "$(realpath "$slug")" = "$(pwd -P)"
printf 'Helykitöltő mentése: %s\n' "$backup"
)
BASH, ['ROOT' => escapeshellarg($root), 'SLUG' => $slug, 'DIGEST' => $digest]);
    }

    private function isHostingPlaceholder(string $contents): bool
    {
        $expected = config('salon.subdomain_placeholder_sha256');
        if (filled($expected)) {
            return hash_equals(strtolower(trim((string) $expected)), hash('sha256', $contents));
        }

        return ! str_contains($contents, '<?')
            && preg_match('~<title>\s*(?:Hostinger[^<]*|Coming soon|Default (?:web)?page|Parked domain|Website is ready)\s*</title>~i', $contents)
            && preg_match('~https://(?:[a-z0-9-]+\.)*hostinger\.com/~i', $contents)
            && preg_match('~coming soon|default (?:web)?page|parked domain|website is ready|all set~i', $contents);
    }
}
