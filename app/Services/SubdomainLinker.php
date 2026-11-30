<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class SubdomainLinker
{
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
