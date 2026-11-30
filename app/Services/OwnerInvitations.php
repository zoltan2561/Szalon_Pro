<?php

namespace App\Services;

use App\Mail\OwnerInvitation;
use App\Models\Salon;
use App\Models\Tenant;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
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

        if ($tenant->invite_sent_at) {
            return 'Elküldve';
        }

        return $tenant->invite_issued_at ? 'Link létrehozva' : 'Nincs elküldve';
    }

    public static function lastDelivery(Tenant $tenant): ?string
    {
        if (! $tenant->invite_sent_at) {
            return null;
        }

        $when = Carbon::parse($tenant->invite_sent_at)->setTimezone('Europe/Budapest')->format('Y. m. d. H:i');

        return ($tenant->invite_recipient_masked ?? 'Korábbi küldés').' · '.$when.' (budapesti idő)';
    }

    public static function ownerQuery(Tenant $tenant): Builder
    {
        return User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('role', 'owner')
            ->where('is_demo_viewer', false)->where('is_super_admin', false)->orderBy('id');
    }

    public function send(Tenant $tenant, ?string $recipient = null, bool $updateLogin = false): void
    {
        if ($recipient !== null) {
            Validator::make(['recipient' => $recipient], ['recipient' => ['required', 'email', 'max:200']])->validate();
        }

        $localMailer = app()->environment(['local', 'testing']) && in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['smtp', 'array'], true);
        if (! $localMailer && ! app(OperationsHealth::class)->mailReady()) {
            throw ValidationException::withMessages(['invitation' => 'A levélküldés nincs beállítva. Ellenőrizd a levélküldő kapcsolatot.']);
        }

        $this->issue($tenant, $updateLogin ? $recipient : null, function (Tenant $record, User $owner, OwnerInvitation $mail, string $locale) use ($recipient): void {
            $email = $recipient ?? $owner->email;
            $record->update(['invite_sent_at' => $record->invite_issued_at, 'invite_recipient_masked' => mb_substr($email, 0, 1).'***@'.Str::afterLast($email, '@')]);
            try {
                Mail::to($email)->locale($locale)->send($mail);
            } catch (TransportExceptionInterface) {
                throw ValidationException::withMessages(['invitation' => 'A levélküldő nem fogadta el a meghívót. Ellenőrizd a kapcsolatot, majd próbáld újra.']);
            }

        });
    }

    public function generateLink(Tenant $tenant, User $actor): string
    {
        abort_unless($actor->is_super_admin && (int) $actor->tenant_id === 1 && ! $actor->isDemoViewer() && app(TenantContext::class)->isCentralHost(), 403);

        $url = $this->issue($tenant);
        Log::info('Tulajdonosi meghívó link megjelenítve.', ['tenant_id' => $tenant->id, 'actor_id' => $actor->id, 'requested_at' => now()->toIso8601String()]);

        return $url;
    }

    /** @param  (Closure(Tenant, User, OwnerInvitation, string): void)|null  $deliver */
    private function issue(Tenant $tenant, ?string $newLogin = null, ?Closure $deliver = null): string
    {
        abort_unless(TenantReachability::canCheck($tenant), 403);
        if ($tenant->invite_accepted_at) {
            throw ValidationException::withMessages(['invitation' => 'A tulajdonos már elfogadta a meghívót.']);
        }

        $status = app(TenantReachability::class)->check($tenant);
        if ($status !== 'ready') {
            throw ValidationException::withMessages(['invitation' => TenantReachability::label($status).'. '.TenantReachability::guidance($status)]);
        }

        return DB::transaction(function () use ($tenant, $newLogin, $deliver): string {
            $record = Tenant::lockForUpdate()->findOrFail($tenant->id);
            abort_unless(TenantReachability::canCheck($record) && $record->reachability_status === 'ready' && ! $record->invite_accepted_at, 409);

            return app(TenantContext::class)->run($record, function () use ($record, $newLogin, $deliver): string {
                $owner = self::ownerQuery($record)->lockForUpdate()->firstOrFail();
                if ($newLogin !== null && $owner->email !== mb_strtolower($newLogin)) {
                    $this->updateLogin($owner, mb_strtolower($newLogin));
                }

                $token = bin2hex(random_bytes(32));
                $origin = 'https://'.$record->domain;
                $salon = Salon::current();
                $locale = MessageLocale::stored($salon->default_locale);
                $url = $origin.route('owner-invite.show', ['token' => $token] + MessageLocale::query($locale), false);
                $issuedAt = now();
                $record->update(['invite_user_id' => $owner->id, 'invite_token_hash' => $this->digest($owner, $token), 'invite_issued_at' => $issuedAt]);
                if ($deliver) {
                    $deliver($record, $owner, new OwnerInvitation($salon, $origin, $url, $issuedAt->copy()->addDays(7)), $locale);
                }

                return $url;
            });
        });
    }

    private function updateLogin(User $owner, string $email): void
    {
        $conflict = ['recipient' => 'Ez az e-mail-cím már foglalt ennél a szalonnál. Válassz másik címet.'];
        if (User::whereKeyNot($owner->id)->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages($conflict);
        }
        Password::broker()->deleteToken($owner);
        try {
            $owner->forceFill(['email' => $email, 'email_verified_at' => null])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages($conflict);
        }
    }

    public function recipient(Tenant $tenant, string $token): User
    {
        $issuedAt = $tenant->invite_issued_at ?? $tenant->invite_sent_at;
        abort_unless($issuedAt && ! $tenant->invite_accepted_at && $tenant->invite_token_hash
            && now()->subDays(7)->lt(Carbon::parse($issuedAt)), 410);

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
