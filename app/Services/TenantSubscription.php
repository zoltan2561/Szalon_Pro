<?php

namespace App\Services;

use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TenantSubscription
{
    public static function days(Tenant $tenant): ?int
    {
        if (! $tenant->trial_ends_on || $tenant->subscription_status !== 'trial') {
            return null;
        }

        return (int) CarbonImmutable::today('Europe/Budapest')->diffInDays(CarbonImmutable::parse($tenant->trial_ends_on, 'Europe/Budapest'), false);
    }

    public static function label(Tenant $tenant): string
    {
        $days = self::days($tenant);

        return __('subscription.statuses.'.($tenant->subscription_status ?? 'trial')).($days === null ? '' : ' · '.__($days < 0 ? 'subscription.overdue' : 'subscription.days', ['days' => abs($days)]));
    }

    public function save(Tenant $tenant, array $data): void
    {
        abort_if((int) $tenant->id === 1, 403);
        $fields = Validator::make($data, [
            'subscription_plan' => 'required|alpha_dash:ascii|max:40',
            'subscription_status' => ['required', Rule::in(['trial', 'active', 'past_due', 'suspended'])],
            'trial_ends_on' => 'nullable|date_format:Y-m-d', 'next_billing_on' => 'nullable|date_format:Y-m-d', 'billing_note' => 'nullable|string|max:2000',
        ])->validate();
        DB::transaction(function () use ($tenant, $fields): void {
            $locked = Tenant::lockForUpdate()->findOrFail($tenant->id);
            if ($fields['subscription_status'] === 'suspended') {
                $fields['status'] = 'suspended';
            } elseif ($locked->subscription_status === 'suspended') {
                $fields['status'] = 'active';
            }
            if (($fields['trial_ends_on'] ?? null) !== $locked->trial_ends_on) {
                $fields['trial_reminder_key'] = null;
            }
            $locked->update($fields);
        });
    }
}
