<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Services\SmsGateway;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guest extends Model
{
    use BelongsToTenant;
    use HasFactory;

    public const SampleNames = [
        'Kovács Anna', 'Nagy Eszter', 'Szabó Petra', 'Tóth Barbara', 'Horváth Dóra', 'Varga Zsófia', 'Kiss Bence', 'Molnár Gergő',
        'Farkas Lilla', 'Papp Réka', 'Takács Mónika', 'Juhász Noémi', 'Lakatos Márk', 'Simon Kata', 'Rácz Dávid', 'Fehér Orsolya',
        'Balogh Tamás', 'Gál Vivien', 'Oláh Bálint', 'Pintér Hanna', 'Kelemen Ádám', 'Hegedűs Fanni', 'Szűcs Júlia', 'Mészáros Levente',
    ];

    protected $guarded = ['id'];

    protected $hidden = ['notes'];

    protected static function booted(): void
    {
        static::saving(function (self $guest): void {
            $guest->phone_normalized = app(SmsGateway::class)->normalizeNumber($guest->phone);
        });
    }

    protected function casts(): array
    {
        return ['notes' => 'encrypted', 'anonymized_at' => 'datetime', 'review_opt_in_at' => 'immutable_datetime', 'review_opt_out_at' => 'immutable_datetime', 'last_review_requested_at' => 'immutable_datetime'];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    protected function name(): Attribute
    {
        return Attribute::get(function (?string $value): ?string {
            if (auth()->user()?->isDemoViewer()) {
                $number = $this->demo_sample_number ?: $this->id;

                return self::SampleNames[($number - 1) % count(self::SampleNames)];
            }
            if ($this->anonymized_at && $value === 'Törölt vendég #'.$this->id) {
                return __('admin_messages.deleted_guest', ['number' => $this->id]);
            }

            return $value;
        });
    }

    protected function email(): Attribute
    {
        return Attribute::get(fn (?string $value): ?string => auth()->user()?->isDemoViewer() ? 'vendeg-'.$this->id.'@example.test' : $value);
    }

    protected function phone(): Attribute
    {
        return Attribute::get(fn (?string $value): ?string => auth()->user()?->isDemoViewer() ? '+36 00 000 0000' : $value);
    }

    public function scopeMatchingDemoIdentity(Builder $query, string $search): void
    {
        $prefix = preg_quote(__('admin_messages.sample_guest', ['number' => '']), '/');
        if (preg_match('/^(?:'.$prefix.'|Minta vendég #|vendeg-)?([1-9][0-9]*)(?:@example\.test)?$/iu', trim($search), $matches)) {
            $query->whereKey((int) $matches[1]);
        } elseif (($index = array_search(mb_strtolower(trim($search)), array_map('mb_strtolower', self::SampleNames), true)) !== false) {
            $query->whereRaw('(COALESCE(demo_sample_number, id) - 1) % ? = ?', [count(self::SampleNames), $index]);
        } else {
            $query->whereRaw('1 = 0');
        }
    }
}
