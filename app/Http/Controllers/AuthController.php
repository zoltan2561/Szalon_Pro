<?php

namespace App\Http\Controllers;

use App\Services\DemoAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function demo(Request $request, DemoAccess $access): RedirectResponse
    {
        $viewer = $access->viewer();
        abort_unless($viewer, 404);
        Auth::login($viewer);
        $this->regenerateSession($request);

        $destination = in_array($request->input('destination'), ['admin.today', 'admin.calendar', 'admin.guests'], true)
            ? $request->input('destination') : 'admin.today';
        $date = is_string($request->input('date')) ? $request->input('date') : '';
        $parameters = $destination === 'admin.calendar' && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? ['date' => $date] : [];

        return redirect()->route($destination, $parameters);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($data)) {
            throw ValidationException::withMessages(['email' => __('authui.wrong_login')]);
        }
        if ($request->user()->isDemoViewer() && app(DemoAccess::class)->viewer()?->id !== $request->user()->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(404);
        }
        $this->regenerateSession($request);

        return redirect()->intended(route('admin.today'));
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($request->session()->has('impersonator_id')) {
            return app(TenantImpersonationController::class)->stop($request);
        }
        $returnToGuestHome = $request->user()?->isDemoViewer() && $request->input('return_to') === 'guest';
        $destination = $request->user()?->isDemoViewer()
            ? ($request->input('return_to') === 'booking' ? 'booking.form' : 'home')
            : 'login';
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($destination, $returnToGuestHome ? ['view' => 'guest'] : []);
    }

    private function regenerateSession(Request $request): void
    {
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', Auth::guard()->hashPasswordForCookie($request->user()->getAuthPassword()));
    }
}
