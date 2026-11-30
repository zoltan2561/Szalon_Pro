<?php

namespace App\Http\Controllers;

use App\Models\GoogleCalendarConnection;
use App\Models\Salon;
use App\Models\Staff;
use App\Services\GoogleCalendarClient;
use App\Services\GoogleCalendarRelay;
use App\Services\GoogleCalendarSync;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

class GoogleCalendarController extends Controller
{
    public function index(Request $request, GoogleCalendarClient $client): View
    {
        return view('admin.google-calendar', [
            'staff' => Staff::when($request->user()->role !== 'owner', fn ($query) => $query->whereKey($request->user()->staff_id))->orderBy('name')->get(),
            'connections' => GoogleCalendarConnection::withCount('busyEvents')->when($request->user()->role !== 'owner', fn ($query) => $query->where('staff_id', $request->user()->staff_id))->get()->keyBy('staff_id'),
            'configured' => $client->configured(),
        ]);
    }

    public function connect(Staff $staff, Request $request, GoogleCalendarClient $client, GoogleCalendarRelay $relay): RedirectResponse
    {
        $this->authorizeStaff($request, $staff->id);
        abort_unless($staff->active, 422);
        if (! $client->configured()) {
            return back()->withErrors(['google' => __('admin_messages.the_google_calendar_connection_has_not_been_configured')]);
        }
        try {
            $state = $relay->state(Str::random(64));
        } catch (\RuntimeException) {
            return back()->withErrors(['google' => __('admin_messages.the_shared_google_connection_settings_are_incomplete_contact')]);
        }
        $request->session()->put('google_calendar_oauth', ['state' => $state, 'tenant_id' => app(TenantContext::class)->id(), 'staff_id' => $staff->id, 'user_id' => $request->user()->id, 'started_at' => now()->timestamp]);

        return redirect()->away($client->authorizationUrl($state));
    }

    public function callback(Request $request, GoogleCalendarClient $client, GoogleCalendarSync $sync): RedirectResponse
    {
        $pending = $request->session()->get('google_calendar_oauth');
        if (! is_array($pending) || ! is_string($pending['state'] ?? null) || ! is_string($request->query('state'))
            || ! hash_equals($pending['state'], $request->query('state')) || ($pending['user_id'] ?? null) !== $request->user()->id
            || ($pending['tenant_id'] ?? 1) !== app(TenantContext::class)->id()
            || ($pending['started_at'] ?? 0) < now()->subMinutes(10)->timestamp) {
            return redirect()->route('admin.google.index')->withErrors(['google' => __('admin_messages.this_connection_request_has_expired_or_is_invalid')]);
        }
        $request->session()->forget('google_calendar_oauth');
        if ($request->filled('error')) {
            return redirect()->route('admin.google.index')->withErrors(['google' => __('admin_messages.access_to_google_calendar_was_not_granted')]);
        }
        $code = $request->query('code');
        if (! is_string($code) || strlen($code) > 4096 || ! $code) {
            return redirect()->route('admin.google.index')->withErrors(['google' => __('admin_messages.the_authorisation_code_is_missing')]);
        }
        $staff = Staff::whereKey($pending['staff_id'])->where('active', true)->first();
        if (! $staff) {
            return redirect()->route('admin.google.index')->withErrors(['google' => __('admin_messages.the_calendar_connection_for_this_specialist_has_changed')]);
        }
        $this->authorizeStaff($request, $staff->id);
        try {
            $token = $client->exchangeCode($code);
            $calendar = $client->primaryCalendar($token['access_token']);
            if ($calendar['timeZone'] !== Salon::current()->timezone) {
                return redirect()->route('admin.google.index')->withErrors(['google' => __('admin_messages.the_google_calendar_time_zone_differs_from_the')]);
            }
            $calendarId = $calendar['id'];
            $connection = GoogleCalendarConnection::where('staff_id', $staff->id)->first();
            if ($connection && $connection->calendar_id !== $calendarId) {
                return redirect()->route('admin.google.index')->withErrors(['google' => __('admin_messages.you_selected_a_different_google_account_reauthorise_this')]);
            }
            if (GoogleCalendarConnection::where('calendar_id', $calendarId)->where('staff_id', '!=', $staff->id)->exists()) {
                return redirect()->route('admin.google.index')->withErrors(['google' => __('admin_messages.this_google_calendar_is_already_linked_to_another')]);
            }
            $values = [
                'calendar_id' => $calendarId,
                'access_token' => $token['access_token'],
                'refresh_token' => $token['refresh_token'],
                'token_expires_at' => now()->addSeconds($token['expires_in']),
                'sync_status' => 'pending',
                'last_error_code' => null,
                'consecutive_failures' => 0,
                'next_retry_at' => null,
                'last_imported_at' => null,
            ];
            if ($connection) {
                $connection->update($values);
            } else {
                $connection = GoogleCalendarConnection::create(['staff_id' => $staff->id] + $values);
            }
        } catch (Throwable) {
            return redirect()->route('admin.google.index')->withErrors(['google' => __('admin_messages.the_google_connection_could_not_be_established_try')]);
        }
        try {
            $sync->sync($connection);
        } catch (Throwable) {
            return redirect()->route('admin.google.index')->withErrors(['google' => __('admin_messages.the_calendar_is_connected_but_the_sync_failed')]);
        }

        return redirect()->route('admin.google.index')->with('success', __('admin_messages.google_calendar_connected_for_name', ['name' => $staff->name]));
    }

    public function syncNow(GoogleCalendarConnection $connection, Request $request, GoogleCalendarSync $sync): RedirectResponse
    {
        $this->authorizeStaff($request, $connection->staff_id);
        try {
            $sync->sync($connection);
        } catch (Throwable) {
            return back()->withErrors(['google' => __('admin_messages.sync_failed_see_the_status_below_for_details')]);
        }

        return back()->with('success', __('admin_messages.google_calendar_updated'));
    }

    public function disconnect(GoogleCalendarConnection $connection, Request $request, GoogleCalendarClient $client): RedirectResponse
    {
        $this->authorizeStaff($request, $connection->staff_id);
        $request->validate(['confirm' => 'accepted', 'leave_events' => 'sometimes|accepted']);
        $lock = Cache::lock('google-calendar-sync-'.$connection->id, 600);
        if (! $lock->get()) {
            return back()->withErrors(['google' => __('admin_messages.a_calendar_update_is_in_progress_try_disconnecting')]);
        }
        try {
            if (! $request->boolean('leave_events')) {
                foreach ($connection->events as $mapping) {
                    $client->deleteBooking($connection, $mapping->event_id);
                }
            }
            $connection->delete();
        } catch (Throwable) {
            return back()->withErrors(['google' => __('admin_messages.exported_google_events_could_not_be_deleted_refresh')]);
        } finally {
            $lock->release();
        }

        return back()->with('success', $request->boolean('leave_events') ? __('admin_messages.calendar_disconnected_locally_delete_earlier_events_in_google') : __('admin_messages.the_connection_and_the_exported_google_events_have'));
    }

    private function authorizeStaff(Request $request, int $staffId): void
    {
        abort_unless($request->user()->role === 'owner' || (int) $request->user()->staff_id === $staffId, 403);
    }
}
