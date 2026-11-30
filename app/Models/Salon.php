<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Salon extends Model
{
    use BelongsToTenant;
    use HasFactory;

    protected $table = 'salons';

    protected $guarded = ['id'];

    public const SupportedLocales = ['hu', 'en', 'uk'];

    protected $attributes = ['enabled_locales' => '["hu"]', 'default_locale' => 'hu', 'currency' => 'HUF'];

    public function languages(): array
    {
        return array_values(array_intersect(self::SupportedLocales, $this->enabled_locales ?? [])) ?: ['hu'];
    }

    protected $hidden = ['billing_agent_key'];

    protected function casts(): array
    {
        return ['enabled_locales' => 'array', 'opening_hours' => 'array', 'gallery' => 'array', 'appearance' => 'array', 'content' => 'array', 'features' => 'array', 'published' => 'boolean', 'demo' => 'boolean', 'billing_agent_key' => 'encrypted', 'billing_sending_enabled' => 'boolean', 'billing_approved_at' => 'immutable_datetime', 'content_rights_accepted_at' => 'immutable_datetime'];
    }

    public function featureEnabled(string $key): bool
    {
        if ($key === 'billing' && $this->currency !== 'HUF') {
            return false;
        }

        return (bool) ($this->features[$key] ?? false);
    }

    public static function current(): self
    {
        if (app()->runningInConsole()) {
            return self::query()->firstOrFail();
        }
        $request = request();
        $salon = $request->attributes->get('current_salon');
        if (! $salon instanceof self) {
            $salon = self::query()->firstOrFail();
            $request->attributes->set('current_salon', $salon);
        }

        return $salon;
    }

    protected static function booted(): void
    {
        static::saved(function (): void {
            if (! app()->runningInConsole()) {
                request()->attributes->remove('current_salon');
            }
        });
    }
}
