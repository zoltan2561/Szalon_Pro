<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\LoyaltyEntryFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltyEntry extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<LoyaltyEntryFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['points_delta' => 'integer'];
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    protected function description(): Attribute
    {
        return Attribute::get(function (?string $value): ?string {
            if ($this->kind === 'earned' && str_starts_with($value ?? '', 'Elvégzett látogatás: ')) {
                return __('admin_messages.completed_visit', ['service' => substr($value, strlen('Elvégzett látogatás: '))]);
            }
            if ($this->kind === 'reversed' && $value === 'Látogatás jóváírásának visszavonása') {
                return __('admin_messages.reversed_credit');
            }

            return $value;
        });
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
