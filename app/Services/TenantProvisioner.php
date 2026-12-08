<?php

namespace App\Services;

use App\Models\Salon;
use App\Models\Tenant;
use App\Models\TrialRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TenantProvisioner
{
    public function create(string $slug, string $name, string $email, ?string $ownerName = null, string $theme = 'salon'): Tenant
    {
        $slug = strtolower(trim($slug));
        $data = Validator::make(compact('slug', 'name', 'email', 'ownerName', 'theme'), [
            'slug' => self::slugRules(),
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:200'],
            'theme' => ['required', Rule::in(['salon', 'barber', 'nails'])],
            'ownerName' => ['nullable', 'string', 'max:120'],
        ])->validate();

        self::ensureDomainAvailable($data['slug']);

        return DB::transaction(function () use ($data): Tenant {
            $tenant = Tenant::create(['slug' => $data['slug'], 'name' => $data['name'], 'domain' => $data['slug'].'.'.config('tenancy.base_domain'), 'status' => 'active']);
            app(TenantContext::class)->run($tenant, function () use ($data): void {
                $preset = config('branding.presets.'.$data['theme']);
                Salon::create(['name' => $data['name'], 'theme' => $data['theme'], 'accent' => $preset['accent'], 'font' => $preset['font'], 'tagline' => '', 'email' => '', 'demo' => false, 'published' => false, 'opening_hours' => [], 'appearance' => array_diff_key($preset['appearance'], array_flip(['eyebrow', 'cta_label']))]);
                User::create(['name' => filled($data['ownerName']) ? trim($data['ownerName']) : 'Tulajdonos', 'email' => mb_strtolower($data['email']), 'password' => Str::random(64), 'role' => 'owner', 'can_manage_bookings' => true, 'can_view_notes' => true]);
            });

            return $tenant;
        });
    }

    public function fromTrial(TrialRequest $trial): Tenant
    {
        try {
            return DB::transaction(function () use ($trial): Tenant {
                $request = TrialRequest::lockForUpdate()->findOrFail($trial->id);
                if ($request->tenant_id || ! in_array($request->status, ['new', 'contacted'], true)) {
                    throw ValidationException::withMessages(['status' => __('trial.closed')]);
                }
                $tenant = $this->create($request->slug, $request->name, $request->email, theme: $request->theme);
                $request->forceFill(['status' => 'created', 'tenant_id' => $tenant->id])->save();

                return $tenant;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => __('trial.occupied')]);
        }
    }

    public static function slugRules(): array
    {
        return ['required', 'string', 'max:40', 'regex:/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/', Rule::notIn(['www', 'admin', 'foadmin', 'api', 'mail', 'demo', 'barber', 'nails', 'salon', 'test', 'localhost']), Rule::unique('tenants', 'slug')];
    }

    public static function ensureDomainAvailable(string $slug): void
    {
        $domain = $slug.'.'.config('tenancy.base_domain');
        $demoHosts = array_filter(array_map(fn ($url): ?string => is_string($url) ? parse_url($url, PHP_URL_HOST) : null, config('salon.demo_urls', [])));
        $reservedDomains = array_map(fn (string $host): string => strtolower(trim($host)), [...config('tenancy.central_domains'), ...config('tenancy.demo_domains'), ...$demoHosts]);
        if (in_array(strtolower($domain), $reservedDomains, true) || Tenant::where('domain', $domain)->exists()) {
            throw ValidationException::withMessages(['slug' => 'Ez a webcím már használatban van. Válassz másik aldomainnevet.']);
        }
    }

    public function update(Tenant $tenant, array $data): void
    {
        if ((int) $tenant->id === 1) {
            throw ValidationException::withMessages(['name' => 'A meglévő bemutató a főadminban csak olvasható.']);
        }
        $validated = Validator::make($data, ['name' => ['required', 'string', 'max:120'], 'status' => ['required', Rule::in(['active', 'suspended'])]])->validate();
        if ((int) $tenant->id === 1 && $validated['status'] !== 'active') {
            throw ValidationException::withMessages(['status' => 'A meglévő bemutató nem függeszthető fel.']);
        }
        DB::transaction(function () use ($tenant, $validated): void {
            if ($tenant->status !== $validated['status']) {
                $validated['subscription_status'] = $validated['status'] === 'suspended' ? 'suspended' : ($tenant->subscription_status === 'suspended' ? 'active' : $tenant->subscription_status);
            }
            $tenant->update($validated);
            app(TenantContext::class)->run($tenant, fn () => Salon::current()->update(['name' => $validated['name']]));
        });
    }
}
