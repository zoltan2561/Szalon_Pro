<?php

namespace App\Http\Controllers;

use App\Models\Salon;
use App\Models\TrialRequest;
use App\Models\User;
use App\Notifications\TrialRequestReceived;
use App\Services\TenantProvisioner;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TrialRequestController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(config('salon.trial_requests') && config('salon.demo_hub') && Salon::current()->demo && Salon::current()->theme === 'salon', 404);
        $redirect = redirect()->route('home')->withFragment('megrendeles');
        if ($request->filled('website')) {
            return $redirect->with('trial_received', true);
        }
        foreach (['email', 'slug'] as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => mb_strtolower(trim($request->input($field)))]);
            }
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => [...TenantProvisioner::slugRules(), Rule::unique('trial_requests', 'open_slug')],
            'email' => ['required', 'email', 'max:200', Rule::unique('trial_requests', 'open_email')],
            'theme' => ['required', Rule::in(['salon', 'barber', 'nails'])],
            'phone' => ['nullable', 'string', 'max:32'],
            'consent' => ['accepted'],
        ]);
        TenantProvisioner::ensureDomainAvailable($data['slug']);
        unset($data['consent']);
        try {
            DB::transaction(function () use ($data): void {
                $trial = TrialRequest::create($data + ['consented_at' => now()]);
                $recipients = User::withoutGlobalScopes()->where('tenant_id', 1)->where('is_super_admin', true)->where('is_demo_viewer', false)->get();
                Notification::send($recipients, new TrialRequestReceived($trial->id));
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => __('trial.duplicate')]);
        }

        return $redirect->with('trial_received', true);
    }
}
