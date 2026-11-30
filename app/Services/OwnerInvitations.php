<?php

namespace App\Services;

use App\Mail\OwnerInvitation;
use App\Models\Salon;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class OwnerInvitations
{
    public static function label(Tenant $tenant): string
    {
        if ($tenant->invite_accepted_at) {
            return 'Elfogadva';
        }

        return $tenant->invite_sent_at ? 'Elküldve' : 'Nincs elküldve';
    }

    public function send(Tenant $tenant): void
    {
        abort_unless(TenantReachability::canCheck($tenant), 403);
        if ($tenant->invite_accepted_at) {
            throw ValidationException::withMessages(['invitation' => 'A tulajdonos már elfogadta a meghívót.']);
        }

        $status = app(TenantReachability::class)->check($tenant);
        if ($status !== 'ready') {
            throw ValidationException::withMessages(['invitation' => TenantReachability::label($status).'. '.TenantReachability::guidance($status)]);
        }
        $localMailer = app()->environment(['local', 'testing']) && in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['smtp', 'array'], true);
        if (! $localMailer && ! app(OperationsHealth::class)->mailReady()) {
            throw ValidationException::withMessages(['invitation' => 'A levélküldés nincs beállítva. Ellenőrizd a levélküldő kapcsolatot.']);
        }

        DB::transaction(function () use ($tenant): void {
            $record = Tenant::lockForUpdate()->findOrFail($tenant->id);
            abort_unless(TenantReachability::canCheck($record) && $record->reachability_status === 'ready' && ! $record->invite_accepted_at, 409);
            app(TenantContext::class)->run($record, function () use ($record): void {
                $owner = User::where('role', 'owner')->where('is_demo_viewer', false)->where('is_super_admin', false)->orderBy('id')->lockForUpdate()->firstOrFail();
                $token = bin2hex(random_bytes(32));
                $origin = 'https://'.$record->domain;
                $salon = Salon::current();
                $locale = MessageLocale::stored($salon->default_locale);
                $sentAt = now();
                $record->update(['invite_user_id' => $owner->id, 'invite_token_hash' => $this->digest($owner, $token), 'invite_sent_at' => $sentAt]);
                try {
                    Mail::to($owner->email)->locale($locale)->send(new OwnerInvitation($salon, $origin, $origin.route('owner-invite.show', ['token' => $token] + MessageLocale::query($locale), false), $sentAt->copy()->addDays(7)));
                } catch (TransportExceptionInterface) {
                    throw ValidationException::withMessages(['invitation' => 'A levélküldő nem fogadta el a meghívót. Ellenőrizd a kapcsolatot, majd próbáld újra.']);
                }
            });
        });
    }

    public function recipient(Tenant $tenant, string $token): User
    {
        abort_unless($tenant->invite_sent_at && ! $tenant->invite_accepted_at && $tenant->invite_token_hash
            && now()->subDays(7)->lt(Carbon::parse($tenant->invite_sent_at)), 410);

        $owner = User::where('role', 'owner')->where('is_demo_viewer', false)->where('is_super_admin', false)
            ->find($tenant->invite_user_id);
        abort_unless($owner && hash_equals($tenant->invite_token_hash, $this->digest($owner, $token)), 410);

        return $owner;
    }

    public function accept(Tenant $tenant, string $token, string $name, string $password): User
    {
        return DB::transaction(function () use ($tenant, $token, $name, $password): User {
            $record = Tenant::where('status', 'active')->lockForUpdate()->findOrFail($tenant->id);
            $owner = $this->recipient($record, $token);
            $owner->forceFill(['name' => $name, 'password' => $password, 'locale' => app()->getLocale(), 'email_verified_at' => now(), 'remember_token' => Str::random(60)])->save();
            Password::broker()->deleteToken($owner);
            DB::table(config('session.table', 'sessions'))->where('user_id', $owner->id)->delete();
            $record->update(['invite_token_hash' => null, 'invite_accepted_at' => now()]);

            return $owner;
        });
    }

    private function digest(User $owner, string $token): string
    {
        return hash('sha256', $owner->email.'|'.$token);
    }
}
