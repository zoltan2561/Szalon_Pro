<?php

namespace App\Models;

use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    public $incrementing = true;

    protected $keyType = 'int';

    protected $hidden = ['invite_token_hash'];

    public static function getCustomColumns(): array
    {
        return ['id', 'slug', 'name', 'domain', 'status', 'created_at', 'updated_at', 'reachability_status', 'reachability_checked_at', 'invite_sent_at', 'invite_issued_at', 'invite_recipient_masked', 'invite_accepted_at', 'invite_user_id', 'invite_token_hash', 'subscription_plan', 'subscription_status', 'trial_ends_on', 'next_billing_on', 'billing_note', 'trial_reminder_key'];
    }

    public function url(): string
    {
        $scheme = parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'https';
        $port = parse_url(config('app.url'), PHP_URL_PORT);

        return $scheme.'://'.$this->domain.($port && app()->environment(['local', 'testing']) ? ':'.$port : '');
    }
}
