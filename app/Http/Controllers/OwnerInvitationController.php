<?php

namespace App\Http\Controllers;

use App\Models\Salon;
use App\Models\Tenant;
use App\Services\OwnerInvitations;
use App\Services\SalonSetup;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class OwnerInvitationController extends Controller
{
    public function show(string $token, OwnerInvitations $invites): Response
    {
        $owner = $invites->recipient($this->tenant(), $token);

        return response()->view('auth.owner-invite', compact('owner', 'token'))
            ->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex');
    }

    public function accept(Request $request, string $token, OwnerInvitations $invites): RedirectResponse
    {
        $tenant = $this->tenant();
        $invites->recipient($tenant, $token);
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'password' => ['required', 'string', 'min:12', 'max:200', 'confirmed']]);
        $owner = $invites->accept($tenant, $token, $data['name'], $data['password']);

        $request->session()->invalidate();
        Auth::login($owner);
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', Auth::guard()->hashPasswordForCookie($owner->getAuthPassword()));

        $salon = Salon::current();
        $setup = app(SalonSetup::class);
        $showWelcome = ! $salon->demo && ! ($salon->published && $setup->ready($setup->steps($salon)));

        return redirect()->route($showWelcome ? 'admin.launch.welcome' : 'admin.today');
    }

    private function tenant(): Tenant
    {
        $tenant = app(TenantContext::class)->tenant();
        abort_unless($tenant && $tenant->domain === request()->getHost() && (int) $tenant->id !== 1, 404);

        return $tenant;
    }
}
