<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\Salon;
use App\Models\Service;
use App\Models\Staff;
use App\Models\WaitlistEntry;
use App\Models\WaitlistOffer;
use App\Services\WaitlistOffers;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WaitlistController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureEnabled();
        $user = $request->user();
        $entries = WaitlistEntry::visibleTo($user)->with('guest', 'service', 'staff')
            ->where('status', 'waiting')->orderBy('preferred_date')->orderBy('created_at')->paginate(30);
        $recent = WaitlistEntry::visibleTo($user)->with('guest', 'service', 'booking')
            ->whereIn('status', ['booked', 'cancelled'])->orderByDesc('updated_at')->limit(12)->get();
        $services = Service::where('active', true)->when($user->role !== 'owner', fn ($query) => $query->whereHas('staff', fn ($staff) => $staff->where('staff.id', $user->staff_id)))->with('staff')->get();
        $staff = $user->role === 'owner' ? Staff::where('active', true)->orderBy('name')->get() : Staff::whereKey($user->staff_id)->get();
        $guests = Guest::whereNull('anonymized_at')->when($user->role !== 'owner', fn ($query) => $query->where(fn ($visible) => $visible->whereHas('bookings', fn ($bookings) => $bookings->visibleTo($user))->orWhereIn('id', WaitlistEntry::visibleTo($user)->select('guest_id'))))
            ->orderBy('name')->get();

        $offers = WaitlistOffer::with('entry.guest', 'entry.service', 'staff')->whereIn('waitlist_entry_id', WaitlistEntry::visibleTo($user)->select('id'))->orderByDesc('id')->limit(20)->get();

        return view('admin.waitlist', compact('entries', 'recent', 'services', 'staff', 'guests', 'offers') + ['automatic' => app(WaitlistOffers::class)->enabled()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $user = $request->user();
        abort_unless($user->role === 'owner' || $user->can_manage_bookings, 403);
        abort_if($user->role !== 'owner' && ! $user->staff_id, 403);
        $data = $request->validate([
            'guest_id' => 'nullable|integer|exists:guests,id',
            'name' => 'required_without:guest_id|nullable|string|max:120',
            'email' => 'nullable|email:rfc|max:200',
            'phone' => 'nullable|string|max:40',
            'service_id' => 'required|integer|exists:services,id',
            'staff_id' => 'nullable|integer|exists:staff,id',
            'preferred_date' => 'nullable|required_with:preferred_until|date_format:Y-m-d',
            'preferred_until' => 'nullable|date_format:Y-m-d|after_or_equal:preferred_date',
            'time_from' => 'nullable|required_with:time_until|date_format:H:i',
            'time_until' => 'nullable|required_with:time_from|date_format:H:i|after:time_from',
            'notify_consent' => 'sometimes|boolean',
            'note' => 'nullable|string|max:255',
        ]);
        $service = Service::where('active', true)->findOrFail($data['service_id']);
        $staffId = $user->role === 'owner' ? ($data['staff_id'] ?? null) : $user->staff_id;
        if ($staffId && ! $service->staff()->whereKey($staffId)->where('active', true)->exists()) {
            throw ValidationException::withMessages(['staff_id' => __('admin_messages.this_specialist_cannot_provide_the_selected_service')]);
        }
        DB::transaction(function () use ($user, $data, $service, $staffId): void {
            Salon::whereKey(Salon::current()->id)->increment('lock_version');
            if (! empty($data['guest_id'])) {
                $guest = Guest::findOrFail($data['guest_id']);
                abort_if($guest->anonymized_at, 422);
                abort_unless($user->role === 'owner' || $guest->bookings()->visibleTo($user)->exists() || WaitlistEntry::visibleTo($user)->where('guest_id', $guest->id)->exists(), 403);
            } else {
                if (empty($data['email']) && empty($data['phone'])) {
                    throw ValidationException::withMessages(['phone' => __('admin_messages.enter_a_phone_number_or_email_address_so_you_can_contact_the_waitlisted_client')]);
                }
                $guest = Guest::create(['locale' => app()->getLocale(), 'name' => $data['name'], 'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null]);
            }
            if (! $guest->email && ! $guest->phone) {
                throw ValidationException::withMessages(['guest_id' => __('admin_messages.this_client_has_no_contact_details_update_their')]);
            }
            $token = bin2hex(random_bytes(32));
            WaitlistEntry::create([
                'locale' => $guest->locale ?? 'hu',
                'guest_id' => $guest->id, 'service_id' => $service->id, 'staff_id' => $staffId,
                'preferred_date' => $data['preferred_date'] ?? null, 'note' => $data['note'] ?? null,
                'status' => 'waiting', 'created_by_id' => $user->id,
                'preferred_until' => $data['preferred_until'] ?? null, 'time_from' => $data['time_from'] ?? null, 'time_until' => $data['time_until'] ?? null,
                'notification_consent_at' => ! empty($data['notify_consent']) ? now() : null,
                'token_hash' => hash('sha256', $token), 'manage_token' => $token, 'token_expires_at' => now()->addDays(Salon::current()->horizon_days + 7),
            ]);
        }, 5);

        return redirect()->route('admin.waitlist.index')->with('success', __('admin_messages.client_added_to_the_waitlist_when_a_slot'));
    }

    public function cancel(WaitlistEntry $entry, Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $user = $request->user();
        abort_unless(($user->role === 'owner' || $user->can_manage_bookings) && WaitlistEntry::visibleTo($user)->whereKey($entry->id)->exists(), 403);
        DB::transaction(function () use ($entry): void {
            Salon::whereKey(Salon::current()->id)->increment('lock_version');
            $entry = WaitlistEntry::lockForUpdate()->findOrFail($entry->id);
            abort_unless($entry->status === 'waiting', 422);
            $entry->update(['status' => 'cancelled']);
            WaitlistOffer::where('waitlist_entry_id', $entry->id)->whereIn('status', ['pending', 'retry', 'sent'])->update(['status' => 'obsolete']);
        }, 5);

        return back()->with('success', __('admin_messages.waitlist_request_closed'));
    }

    public function consent(WaitlistEntry $entry, Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $user = $request->user();
        abort_unless(($user->role === 'owner' || $user->can_manage_bookings) && WaitlistEntry::visibleTo($user)->whereKey($entry->id)->exists(), 403);
        $request->validate(['notify_consent' => 'accepted']);
        abort_unless($entry->status === 'waiting' && ! $entry->guest->anonymized_at, 422);
        $entry->update(['notification_consent_at' => now()]);

        return back()->with('success', __('admin_messages.notification_preferences_saved_automatic_offers_require_a_configured'));
    }

    private function ensureEnabled(): void
    {
        abort_unless(Salon::current()->featureEnabled('waitlist'), 404);
    }
}
