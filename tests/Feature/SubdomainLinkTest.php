<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SubdomainLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_recognised_placeholder_is_moved_and_dry_run_preserves_it(): void
    {
        $directory = storage_path('framework/testing/link-'.bin2hex(random_bytes(8)));
        $root = $directory.'/public_html';
        $source = $root.'/pilot';
        File::ensureDirectoryExists($source);
        config(['salon.subdomain_root' => $root]);
        Tenant::factory()->create(['slug' => 'pilot', 'domain' => 'pilot.'.config('tenancy.base_domain')]);
        try {
            file_put_contents($source.'/default.php', '<title>Coming soon</title><a href="https://www.hostinger.com/">Hostinger</a>');
            $this->artisan('salon:link-subdomain pilot --dry-run')->assertSuccessful();
            $this->assertDirectoryDoesNotExist($directory.'/subdomain-placeholders');
            file_put_contents($source.'/additional', 'customer');
            $this->artisan('salon:link-subdomain pilot')->assertFailed();
            $this->assertFileExists($source.'/additional');
            unlink($source.'/additional');
            file_put_contents($source.'/default.php', '<?php /* Hostinger Coming soon */ echo "Saját alkalmazás";');
            $this->artisan('salon:link-subdomain pilot')->assertFailed();
            file_put_contents($source.'/default.php', 'Hostinger ügyfél saját alkalmazása');
            $this->artisan('salon:link-subdomain pilot')->assertFailed();
            file_put_contents($source.'/default.php', '<title>Coming soon</title><a href="https://www.hostinger.com/">Hostinger</a>');
            config(['salon.subdomain_placeholder_sha256' => str_repeat('1', 64)]);
            $this->artisan('salon:link-subdomain pilot --dry-run')->assertFailed();
            config(['salon.subdomain_placeholder_sha256' => hash_file('sha256', $source.'/default.php')]);
            $this->artisan('salon:link-subdomain pilot --dry-run')->assertSuccessful();
            $this->artisan('salon:link-subdomain missing')->assertFailed();
            if (PHP_OS_FAMILY !== 'Windows') {
                $this->artisan('salon:link-subdomain pilot')->assertSuccessful();
                $this->assertSame('.', readlink($source));
                $this->assertCount(1, glob($directory.'/subdomain-placeholders/pilot-*/default.php'));
                $this->artisan('salon:link-subdomain pilot')->assertFailed();
            }
        } finally {
            if (is_link($source)) {
                unlink($source);
            }
            File::deleteDirectory($directory);
        }
    }
}
