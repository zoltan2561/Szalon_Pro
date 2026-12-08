<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class BackupSalon extends Command
{
    public const LEGACY_TABLES = ['salons', 'staff', 'services', 'service_staff', 'guests', 'users', 'bookings', 'time_blocks', 'work_exceptions', 'outbox_messages', 'booking_events'];

    public const V2_TABLES = [
        ...self::LEGACY_TABLES,
        'google_calendar_connections', 'google_calendar_events', 'google_calendar_busies',
        'sms_outbox_messages', 'waitlist_entries', 'benefit_settings', 'pass_plans',
        'guest_passes', 'pass_uses', 'loyalty_entries',
    ];

    public const V3_TABLES = [...self::V2_TABLES, 'gift_vouchers', 'voucher_redemptions', 'fiscal_documents'];

    public const V4_TABLES = ['salons', 'staff', 'services', 'service_staff', 'guests', 'users', 'bookings', 'time_blocks', 'leave_requests', 'work_exceptions', 'outbox_messages', 'booking_events', 'google_calendar_connections', 'google_calendar_events', 'google_calendar_busies', 'sms_outbox_messages', 'waitlist_entries', 'waitlist_offers', 'benefit_settings', 'pass_plans', 'guest_passes', 'pass_uses', 'loyalty_entries', 'gift_vouchers', 'voucher_redemptions', 'fiscal_documents'];

    public const TABLES = [...self::V4_TABLES, 'notifications'];

    public const SHARED_TABLES = ['tenants', ...self::TABLES, 'salon_regional_changes', 'tenant_impersonations'];

    public const CURRENT_TABLES = [...self::SHARED_TABLES, 'trial_requests'];

    public const PUBLIC_MEDIA_PATTERN = '#^(?:tenants/[0-9]+/)?(?:branding|gallery)/[A-Za-z0-9_-]+\.(?:jpg|jpeg|png|webp)$#D';

    protected $signature = 'salon:backup {--path= : Titkosított mentés célfájlja}';

    protected $description = 'Tranzakciós, titkosított adatmentés; a visszaállításhoz az eredeti APP_KEY szükséges';

    public function handle(): int
    {
        try {
            return $this->backup();
        } catch (\Throwable $error) {
            $reason = $error instanceof QueryException
                ? ($error->getPrevious()?->getMessage() ?? 'Adatbázishiba')
                : $error->getMessage();
            Log::error('salon:backup sikertelen: '.$reason);
            $this->error('A mentés sikertelen: '.$reason);

            return self::FAILURE;
        }
    }

    private function backup(): int
    {
        $path = $this->option('path') ?: config('salon.backup_directory').'/'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.backup';
        if (file_exists($path)) {
            throw new \RuntimeException('A célfájl már létezik.');
        }
        $snapshot = DB::transaction(function (): array {
            $tables = [];
            foreach (self::CURRENT_TABLES as $table) {
                $tables[$table] = DB::table($table)->get()->map(fn ($r) => (array) $r)->all();
            }
            $media = [];
            foreach ($tables['salons'] as $salon) {
                $gallery = json_decode($salon['gallery'] ?? '[]', true, flags: JSON_THROW_ON_ERROR);
                foreach (array_filter([$salon['logo'], $salon['hero_image'], ...($gallery ?? [])]) as $file) {
                    if (! preg_match(self::PUBLIC_MEDIA_PATTERN, $file)) {
                        throw new \RuntimeException('Érvénytelen márkaképútvonal: '.$file);
                    }
                    $media[$file] = $this->readMedia('public', $file);
                    if (preg_match('/^r\d+x[A-Za-z0-9]{40}\.webp$/D', basename($file))) {
                        foreach ([480, 800] as $width) {
                            $variant = substr($file, 0, -5).'-'.$width.'.webp';
                            if (Storage::disk('public')->exists($variant)) {
                                $media[$variant] = $this->readMedia('public', $variant);
                            }
                        }
                    }
                }
            }

            $privateMedia = [];
            foreach ($tables['bookings'] as $booking) {
                foreach (json_decode($booking['work_photos'] ?? '[]', true, flags: JSON_THROW_ON_ERROR) ?? [] as $file) {
                    if (! preg_match('#^visit-photos/'.$booking['id'].'/[A-Za-z0-9]+\.(jpg|jpeg|png|webp)$#', $file) || ! Storage::disk('local')->exists($file)) {
                        throw new \RuntimeException('Invalid private media path');
                    }
                    $privateMedia[$file] = $this->readMedia('local', $file);
                }
            }

            return ['format' => 7, 'created_at' => now()->toIso8601String(), 'tables' => $tables, 'media' => $media, 'private_media' => $privateMedia];
        }, 5);
        File::ensureDirectoryExists(dirname($path));
        $encrypted = Crypt::encryptString(json_encode($snapshot, JSON_THROW_ON_ERROR));
        $temporary = tempnam(dirname($path), '.backup-');
        try {
            if ($temporary === false || file_put_contents($temporary, $encrypted) !== strlen($encrypted) || ! link($temporary, $path)) {
                throw new \RuntimeException('A mentés írása sikertelen.');
            }
        } finally {
            if ($temporary !== false) {
                unlink($temporary);
            }
        }
        $this->info('A titkosított mentés elkészült: '.$path);

        return self::SUCCESS;
    }

    private function readMedia(string $disk, string $file): string
    {
        $contents = Storage::disk($disk)->get($file);
        if ($contents === null) {
            throw new \RuntimeException('Hiányzó médiafájl: '.$file);
        }

        return base64_encode($contents);
    }
}
