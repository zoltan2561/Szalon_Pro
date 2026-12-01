<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\FiscalDocument;
use App\Models\GoogleCalendarBusy;
use App\Models\Guest;
use App\Models\GuestPass;
use App\Models\LoyaltyEntry;
use App\Models\OutboxMessage;
use App\Models\PassUse;
use App\Models\Salon;
use App\Models\Service;
use App\Models\SmsOutboxMessage;
use App\Models\Staff;
use App\Models\TimeBlock;
use App\Models\User;
use App\Models\VoucherRedemption;
use App\Models\WaitlistEntry;
use App\Models\WaitlistOffer;
use App\Models\WorkException;
use App\Services\Availability;
use App\Services\BenefitsService;
use App\Services\BookingReorganization;
use App\Services\BookingSeries;
use App\Services\BookingService;
use App\Services\BookingWorkNotes;
use App\Services\Branding;
use App\Services\NotificationSender;
use App\Services\OperationsHealth;
use App\Services\PublicContent;
use App\Services\ResponsiveSalonImages;
use App\Services\SalonRegionalSettings;
use App\Services\ServiceSelection;
use App\Services\SmsGateway;
use App\Services\SmsNotificationSender;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function today(Request $request): View
    {
        $filters = $request->validate(['staff_id' => 'nullable|integer|exists:staff,id']);
        $selectedStaffId = isset($filters['staff_id']) ? (int) $filters['staff_id'] : null;
        abort_if($selectedStaffId && $request->user()->role !== 'owner' && $selectedStaffId !== (int) $request->user()->staff_id, 403);
        $staffOptions = Staff::query()->when($request->user()->role !== 'owner', fn ($query) => $query->whereKey($request->user()->staff_id ?? 0))->orderBy('sort_order')->orderBy('id')->get();
        $visibleStaffIds = $selectedStaffId ? [$selectedStaffId] : $staffOptions->modelKeys();
        $date = $request->query('date', now(Salon::current()->timezone)->toDateString());
        try {
            $day = CarbonImmutable::createFromFormat('!Y-m-d', $date, Salon::current()->timezone);
        } catch (\Throwable) {
            abort(422);
        }
        abort_unless($day && $day->format('Y-m-d') === $date, 422);
        $week = $request->query('view') === 'week';
        if ($week) {
            $day = $day->startOfWeek(CarbonImmutable::MONDAY);
        }
        $end = $week ? $day->addDays(7) : $day->addDay();
        $bookings = Booking::visibleTo($request->user())->whereIn('staff_id', $visibleStaffIds)->with(['guest' => fn ($query) => $query->withCount(['bookings as no_show_count' => fn ($bookings) => $bookings->visibleTo($request->user())->where('status', 'no_show')]), 'staff', 'events'])
            ->when($week, fn ($query) => $query->where('ends_at', '>', $day->utc()), fn ($query) => $query->where('starts_at', '>=', $day->utc()))
            ->where('starts_at', '<', $end->utc())->orderBy('starts_at')->get();
        $today = CarbonImmutable::now(Salon::current()->timezone)->startOfDay();
        $activeBookings = Booking::visibleTo($request->user())->whereIn('staff_id', $visibleStaffIds)->with('guest', 'staff')->where('status', 'confirmed')
            ->where('starts_at', '>=', $today->utc())->where('starts_at', '<', $today->addDay()->utc())
            ->where(function (Builder $query): void {
                $query->whereNotNull('arrived_at')->orWhereNotNull('started_at')->orWhere(fn (Builder $query) => $query->where('starts_at', '<=', now())->where('ends_at', '>', now()));
            })->orderBy('starts_at')->get();
        $next = Booking::visibleTo($request->user())->whereIn('staff_id', $visibleStaffIds)->with('guest', 'staff')->where('status', 'confirmed')->whereNull('arrived_at')->whereNull('started_at')->where('starts_at', '>', now())->orderBy('starts_at')->first();
        $calendarStaff = Staff::whereIn('id', $visibleStaffIds)->orderBy('sort_order')->orderBy('id')->get();
        $blocks = TimeBlock::with('staff')->whereIn('staff_id', $visibleStaffIds)->where('starts_at', '<', $end->utc())->where('ends_at', '>', $day->utc())->orderBy('starts_at')->get();
        $exceptions = WorkException::with('staff')->whereIn('staff_id', $visibleStaffIds)->where('date', '>=', $day->toDateString())->where('date', '<', $end->toDateString())->orderBy('date')->get();
        $googleBusy = GoogleCalendarBusy::with('connection.staff')->whereHas('connection', fn ($query) => $query->whereIn('staff_id', $visibleStaffIds))->where('starts_at', '<', $end->utc())->where('ends_at', '>', $day->utc())->orderBy('starts_at')->get();
        $weekStart = $day->startOfWeek(CarbonImmutable::MONDAY);
        $occupiedDays = $week ? [] : Booking::visibleTo($request->user())->whereIn('staff_id', $visibleStaffIds)
            ->where('status', '!=', 'cancelled')->where('starts_at', '>=', $weekStart->utc())
            ->where('starts_at', '<', $weekStart->addWeek()->utc())->get(['starts_at'])
            ->map(fn (Booking $booking): string => $booking->starts_at->setTimezone($day->timezone)->toDateString())->flip()->all();
        $reviewBookings = $bookings->filter(fn (Booking $booking): bool => $booking->isAutomaticallyCompleted());

        return view('admin.calendar', compact('occupiedDays', 'bookings', 'next', 'activeBookings', 'selectedStaffId', 'staffOptions', 'date', 'week', 'day', 'blocks', 'exceptions', 'googleBusy', 'calendarStaff', 'reviewBookings') + ['failed' => $request->user()->role === 'owner' ? OutboxMessage::whereIn('status', ['failed', 'retry'])->count() + SmsOutboxMessage::whereIn('status', ['failed', 'retry'])->count() : 0]);
    }

    public function create(Request $request, Availability $availability, SmsGateway $smsGateway): View|JsonResponse
    {
        if ($request->boolean('quick_preview')) {
            return $this->quickPreview($request, $availability);
        }
        $request->validate(['date' => 'nullable|date_format:Y-m-d', 'extra_service_ids' => 'nullable|array|max:4', 'extra_service_ids.*' => 'integer|distinct|exists:services,id']);
        $services = Service::where('active', true)->when($request->user()->role !== 'owner', fn ($q) => $q->whereHas('staff', fn ($q) => $q->where('staff.id', $request->user()->staff_id)))->with('staff')->orderBy('sort_order')->orderBy('id')->get();
        $calendarStart = null;
        $calendarStaffId = null;
        if ($request->filled('calendar_start')) {
            abort_unless($request->user()->role === 'owner' || $request->user()->can_manage_bookings, 403);
            $request->validate(['calendar_start' => 'required|string', 'date' => 'required|date_format:Y-m-d', 'staff_id' => 'required|integer']);
            $calendarStaffId = $request->integer('staff_id');
            abort_unless($request->user()->role === 'owner' || $calendarStaffId === (int) $request->user()->staff_id, 403);
            abort_unless(Staff::whereKey($calendarStaffId)->where('active', true)->exists(), 404);
            $calendarStart = $availability->parse($request->query('calendar_start'));
            abort_unless($calendarStart->setTimezone(Salon::current()->timezone)->toDateString() === $request->query('date'), 422);
        }
        $preferredStaffId = $calendarStaffId ?? ($request->user()->role === 'owner' ? $request->integer('staff_id') : $request->user()->staff_id);
        $service = $services->firstWhere('id', $request->integer('service_id'))
            ?? ($preferredStaffId ? $services->first(fn ($item) => $item->staff->contains($preferredStaffId)) : $services->first());
        if ($service) {
            $service = app(ServiceSelection::class)->combine($service, $request->input('extra_service_ids', []));
        }
        $date = $request->query('date', now(Salon::current()->timezone)->addDay()->toDateString());
        $staffId = $request->user()->role === 'owner' ? ($request->integer('staff_id') ?: null) : $request->user()->staff_id;
        if ($staffId && ! $service?->staff->contains($staffId)) {
            $staffId = null;
        }
        $guests = $this->guestQuery($request)->whereNull('anonymized_at')->orderBy('name')->get();
        if (Salon::current()->featureEnabled('waitlist') && $request->integer('waitlist_entry_id')) {
            $entry = WaitlistEntry::visibleTo($request->user())->whereKey($request->integer('waitlist_entry_id'))->where('status', 'waiting')->first();
            if ($entry && ($request->user()->role === 'owner' || $request->user()->can_manage_bookings) && ! $guests->contains('id', $entry->guest_id)) {
                $guests->push($entry->guest);
            }
        }

        $slots = $service ? $availability->slots($service, $date, $staffId) : [];
        if (($request->boolean('nearest') || ! $request->filled('date')) && $service) {
            $salon = Salon::current();
            $today = CarbonImmutable::now($salon->timezone)->startOfDay();
            $slots = [];
            for ($daysAhead = 0; $daysAhead <= $salon->horizon_days; $daysAhead++) {
                $candidate = $today->addDays($daysAhead);
                if (! ($salon->opening_hours[$candidate->isoWeekday()] ?? [])) {
                    continue;
                }
                $date = $candidate->toDateString();
                $slots = $availability->slots($service, $date, $staffId);
                if ($slots) {
                    break;
                }
            }
        }

        $selectedSlot = null;
        if ($calendarStart && $staffId === $calendarStaffId) {
            foreach ($slots as $slot) {
                if ($slot['staff_id'] === $calendarStaffId && CarbonImmutable::parse($slot['starts_at'])->equalTo($calendarStart)) {
                    $selectedSlot = $slot['staff_id'].'|'.$slot['starts_at'];
                    break;
                }
            }
        }

        return view('admin.create', compact('services', 'service', 'date', 'staffId', 'guests', 'slots', 'selectedSlot', 'calendarStart') + ['requestKey' => old('request_key', Str::uuid()->toString()), 'smsReady' => Salon::current()->featureEnabled('sms') && $smsGateway->configured()]);
    }

    public function quickPreview(Request $request, Availability $availability): JsonResponse
    {
        abort_unless($request->user()->role === 'owner' || $request->user()->can_manage_bookings, 403);
        $quick = $request->validate(['quick_time' => ['required', Rule::in(['now', 'plus15', 'nearest'])], 'quick_date' => 'nullable|date_format:Y-m-d', 'service_id' => 'required|integer|exists:services,id']);
        $service = Service::findOrFail($quick['service_id']);
        $staffId = $request->user()->role === 'owner' ? null : $request->user()->staff_id;
        if ($request->user()->role !== 'owner') {
            abort_unless($staffId && $service->staff()->whereKey($staffId)->exists(), 403);
        }
        $salon = Salon::current();
        $now = CarbonImmutable::now($salon->timezone);
        if (! empty($quick['quick_date'])) {
            $candidates = $availability->slots($service, $quick['quick_date'], $staffId);
            $ambiguous = collect($candidates)->groupBy(fn (array $candidate): string => $candidate['staff_id'].'|'.$candidate['label'])->filter(fn ($group): bool => $group->count() > 1);
            $slots = array_map(function (array $candidate) use ($request, $service, $quick, $salon, $ambiguous): array {
                $slot = $candidate['staff_id'].'|'.$candidate['starts_at'];
                $token = Crypt::encryptString(json_encode(['actor' => $request->user()->id, 'service' => $service->id, 'time' => $quick['quick_time'], 'date' => $quick['quick_date'], 'slot' => $slot], JSON_THROW_ON_ERROR));
                $local = CarbonImmutable::parse($candidate['starts_at'])->setTimezone($salon->timezone);
                $offset = $ambiguous->has($candidate['staff_id'].'|'.$candidate['label']) ? ' · UTC'.$candidate['offset'] : '';

                return ['token' => $token, 'label' => $local->format('H:i').' · '.$candidate['staff_name'].$offset];
            }, $candidates);

            return response()->json(['slots' => $slots])->header('Cache-Control', 'no-store');
        }
        $threshold = $quick['quick_time'] === 'plus15' ? $now->addMinutes(15) : $now;
        $lastDay = $quick['quick_time'] === 'nearest' ? $salon->horizon_days : 0;
        for ($day = 0; $day <= $lastDay; $day++) {
            foreach ($availability->slots($service, $now->addDays($day)->toDateString(), $staffId) as $candidate) {
                if (CarbonImmutable::parse($candidate['starts_at'])->gte($threshold)) {
                    $slot = $candidate['staff_id'].'|'.$candidate['starts_at'];
                    $token = Crypt::encryptString(json_encode(['actor' => $request->user()->id, 'service' => $service->id, 'time' => $quick['quick_time'], 'slot' => $slot], JSON_THROW_ON_ERROR));
                    $local = CarbonImmutable::parse($candidate['starts_at'])->setTimezone($salon->timezone);

                    return response()->json(['token' => $token, 'label' => $local->locale(app()->getLocale())->isoFormat(app()->getLocale() === 'hu' ? 'YYYY. MMMM D., dddd' : 'dddd, LL').' · '.$local->format('H:i').' · '.$candidate['staff_name']])->header('Cache-Control', 'no-store');
                }
            }
        }

        return response()->json(['message' => __('admin_messages.no_suitable_appointment_time_was_found_try_another')], 422)->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, PublicController $public, BookingService $bookings): RedirectResponse
    {
        if ($request->filled('quick_time')) {
            abort_unless($request->user()->role === 'owner' || $request->user()->can_manage_bookings, 403);
            $quick = $request->validate(['quick_time' => ['required', Rule::in(['now', 'plus15', 'nearest'])], 'quick_date' => 'nullable|date_format:Y-m-d', 'service_id' => 'required|integer|exists:services,id', 'preview_token' => 'required|string']);
            try {
                $preview = json_decode(Crypt::decryptString($quick['preview_token']), true, flags: JSON_THROW_ON_ERROR);
            } catch (\Throwable) {
                throw ValidationException::withMessages(['preview_token' => __('admin_messages.this_preview_has_expired_or_is_invalid_search')]);
            }
            if (! is_array($preview) || ($preview['actor'] ?? null) !== $request->user()->id || ($preview['service'] ?? null) !== (int) $quick['service_id'] || ($preview['time'] ?? null) !== $quick['quick_time'] || ($preview['date'] ?? null) !== ($quick['quick_date'] ?? null) || ! is_string($preview['slot'] ?? null)) {
                throw ValidationException::withMessages(['preview_token' => __('admin_messages.the_preview_has_changed_search_for_the_appointment')]);
            }
            $request->merge(['slot' => $preview['slot']]);
        }
        $booking = $bookings->create($public->bookingData($request, true), $request->user());

        return redirect()->route('admin.booking', $booking)->with('success', __('admin_messages.booking_saved'));
    }

    public function booking(Booking $booking, Request $request, Availability $availability, BenefitsService $benefits): View
    {
        $this->authorizeBooking($booking, $request);
        $date = $request->query('date', $booking->starts_at->setTimezone(Salon::current()->timezone)->toDateString());
        $service = app(ServiceSelection::class)->forBooking($booking);
        $staffId = $request->user()->role === 'owner' ? null : $request->user()->staff_id;

        $seriesBookings = $booking->series_key ? Booking::visibleTo($request->user())->with('staff')->where('series_key', $booking->series_key)->where('guest_id', $booking->guest_id)->orderBy('starts_at')->get() : collect();

        $swapDate = $request->validate(['swap_date' => 'nullable|date_format:Y-m-d'])['swap_date'] ?? $booking->starts_at->setTimezone(Salon::current()->timezone)->toDateString();
        $swapCandidates = ($request->user()->role === 'owner' || $request->user()->can_manage_bookings) && $booking->status === 'confirmed'
            ? app(BookingReorganization::class)->candidates($booking, $request->user(), $swapDate) : collect();

        $previousWorkNotes = null;
        if ($request->user()->canViewGuestNotes() && ! $booking->guest->anonymized_at) {
            $previousWorkNotes = Booking::visibleTo($request->user())->where('guest_id', $booking->guest_id)->where('status', 'completed')
                ->where('starts_at', '<', $booking->starts_at)->where('ends_at', '<=', now())->whereKeyNot($booking->id)
                ->where(fn (Builder $query) => $query->whereNotNull('work_notes')->orWhereNotNull('work_photos'))
                ->orderByDesc('starts_at')->get()->first(fn (Booking $visit): bool => collect($visit->work_notes ?? [])->contains(fn ($note): bool => filled($note)) || filled($visit->work_photos));
        }

        return view('admin.booking', compact('previousWorkNotes', 'booking', 'date', 'seriesBookings', 'swapDate', 'swapCandidates') + ['slots' => $availability->slotsForMoving($service, $date, $staffId, $booking), 'usablePasses' => $benefits->usablePassesFor($booking)]);
    }

    public function updateBooking(Booking $booking, Request $request, BookingService $bookings): RedirectResponse
    {
        $this->authorizeBooking($booking, $request, true);
        $data = $request->validate(['action' => ['required', Rule::in(['move', 'cancel', 'complete', 'no_show', 'arrive', 'start'])], 'revision' => 'required|integer', 'slot' => 'required_if:action,move|string', 'actual_amount' => 'nullable|integer|min:0|max:10000000', 'guest_pass_id' => 'nullable|integer|exists:guest_passes,id', 'repeat_scope' => ['nullable', Rule::in(['single', 'following'])]]);
        if (! Salon::current()->featureEnabled('financials')) {
            unset($data['actual_amount']);
        }
        if ($data['action'] === 'move') {
            $parts = explode('|', $data['slot'], 2);
            abort_unless(count($parts) === 2 && ctype_digit($parts[0]), 422);
            [$data['staff_id'],$data['starts_at']] = $parts;
        }
        if (($data['repeat_scope'] ?? 'single') === 'following') {
            app(BookingSeries::class)->changeFollowing($booking, $data, $request->user());
        } else {
            $bookings->change($booking, $data, $request->user());
        }

        return back()->with('success', __('admin_messages.booking_updated'));
    }

    public function guests(Request $request): View
    {
        $filters = $request->validate(['q' => 'nullable|string|max:120', 'sort' => ['nullable', Rule::in(['name', 'last_visit'])]]);
        $search = trim($filters['q'] ?? '');
        $sort = $filters['sort'] ?? 'name';
        $digits = preg_replace('/\D+/', '', $search);
        $visibleVisits = fn (Builder $query) => $query->visibleTo($request->user())->where('status', 'completed');
        $guests = $this->guestQuery($request)
            ->withCount(['bookings as visit_count' => $visibleVisits])
            ->withMax(['bookings as last_visit_at' => $visibleVisits], 'starts_at')
            ->when($search !== '', function ($query) use ($search, $digits, $request): void {
                if ($request->user()->isDemoViewer()) {
                    $query->matchingDemoIdentity($search);

                    return;
                }
                $query->where(function ($guest) use ($search, $digits): void {
                    $guest->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.$search.'%');
                    if ($digits !== '') {
                        $guest->orWhere('phone_normalized', 'like', '%'.$digits.'%');
                    }
                });
            });
        if ($sort === 'last_visit') {
            $guests->orderByRaw('CASE WHEN last_visit_at IS NULL THEN 1 ELSE 0 END')->orderByDesc('last_visit_at');
        }
        $guests = $guests->orderBy('name')->orderBy('id')->paginate(30)->withQueryString();

        return view('admin.guests', compact('guests', 'search', 'sort'));
    }

    public function guest(Guest $guest, Request $request): View
    {
        abort_unless($this->guestQuery($request)->whereKey($guest->id)->exists(), 403);
        $bookings = $guest->bookings()->visibleTo($request->user())->with('staff')->orderByDesc('starts_at')->get();
        $duplicates = $this->guestQuery($request)->where('id', '!=', $guest->id)->whereNull('anonymized_at')
            ->where(function ($query) use ($guest): void {
                if ($guest->email) {
                    $query->where('email', $guest->email);
                }
                if ($guest->phone) {
                    $guest->email ? $query->orWhere('phone', $guest->phone) : $query->where('phone', $guest->phone);
                }
            })->when(! $guest->email && ! $guest->phone, fn ($query) => $query->whereRaw('1 = 0'))->count();

        $benefitData = $request->user()->role === 'owner' && (Salon::current()->featureEnabled('passes') || Salon::current()->featureEnabled('loyalty'))
            ? app(BenefitsService::class)->guestData($guest) : [];

        $upcomingBookings = $bookings->filter(fn (Booking $booking): bool => $booking->status === 'confirmed' && $booking->ends_at->isAfter(now()))->sortBy('starts_at')->values();
        $pastBookings = $bookings->reject(fn (Booking $booking): bool => $upcomingBookings->contains('id', $booking->id))->values();
        $lastVisit = $bookings->where('status', 'completed')->first();

        return view('admin.guest', compact('guest', 'bookings', 'duplicates', 'upcomingBookings', 'pastBookings', 'lastVisit') + $benefitData + ['noShowCount' => $bookings->where('status', 'no_show')->count()]);
    }

    public function notes(Guest $guest, Request $request): RedirectResponse
    {
        abort_if($guest->anonymized_at, 422);
        abort_unless($request->user()->canViewGuestNotes() && $this->guestQuery($request)->whereKey($guest->id)->exists(), 403);
        $data = $request->validate(['notes' => 'nullable|string|max:3000']);
        $guest->update($data);

        return back()->with('success', __('admin_messages.note_saved'));
    }

    public function contact(Guest $guest, Request $request): RedirectResponse
    {
        abort_unless(($request->user()->role === 'owner' || $request->user()->can_manage_bookings) && $this->guestQuery($request)->whereKey($guest->id)->exists() && ! $guest->anonymized_at, 403);
        $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'nullable|email:rfc|max:200', 'phone' => 'nullable|string|max:40']);
        if (empty($data['email']) && empty($data['phone'])) {
            throw ValidationException::withMessages(['phone' => __('admin_messages.enter_a_phone_number_or_email_address_so')]);
        }
        $this->mutate(fn () => $guest->update($data));

        return back()->with('success', __('admin_messages.contact_details_saved_the_client_profile_was_not'));
    }

    public function export(Guest $guest): StreamedResponse
    {
        return response()->streamDownload(function () use ($guest): void {
            $bookingIds = $guest->bookings()->select('id');
            $passIds = GuestPass::where('guest_id', $guest->id)->select('id');
            echo json_encode([
                'guest' => $guest->makeVisible('notes')->toArray(),
                'visits' => $guest->bookings()->get()->each->makeVisible(['work_notes', 'work_photos'])->toArray(),
                'waitlist' => WaitlistEntry::where('guest_id', $guest->id)->get()->toArray(),
                'passes' => GuestPass::where('guest_id', $guest->id)->get()->toArray(),
                'pass_uses' => PassUse::whereIn('guest_pass_id', $passIds)->get()->toArray(),
                'loyalty_entries' => LoyaltyEntry::where('guest_id', $guest->id)->get()->toArray(),
                'email_notifications' => OutboxMessage::whereIn('booking_id', $bookingIds)->get()->toArray(),
                'sms_notifications' => SmsOutboxMessage::whereIn('booking_id', $bookingIds)->get()->toArray(),
                'voucher_redemptions' => VoucherRedemption::whereIn('booking_id', $bookingIds)->get()->toArray(),
                'fiscal_documents' => FiscalDocument::whereIn('booking_id', $bookingIds)->get()->toArray(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, 'vendeg-'.$guest->id.'.json', ['Content-Type' => 'application/json']);
    }

    public function anonymize(Guest $guest, Request $request): RedirectResponse
    {
        $request->validate(['password' => 'required|current_password', 'confirm' => 'accepted']);
        $this->mutate(function () use ($guest): void {
            if ($guest->bookings()->where('status', 'confirmed')->where('starts_at', '>', now())->exists()) {
                throw ValidationException::withMessages(['confirm' => __('admin_messages.resolve_this_client_s_upcoming_bookings_first')]);
            }
            app(BookingWorkNotes::class)->eraseForGuest($guest);
            $guest->update(['name' => 'Törölt vendég #'.$guest->id, 'email' => 'deleted-'.$guest->id.'@example.invalid', 'phone' => null, 'notes' => null, 'anonymized_at' => now()]);
            $guest->bookings()->update(['token_expires_at' => now(), 'manage_token' => Crypt::encryptString(bin2hex(random_bytes(32)))]);
            $guest->update(['review_opt_in_at' => null, 'review_opt_out_at' => now()]);
            OutboxMessage::whereIn('booking_id', $guest->bookings()->select('id'))->whereIn('status', ['pending', 'retry', 'failed'])->update(['status' => 'obsolete']);
            SmsOutboxMessage::whereIn('booking_id', $guest->bookings()->select('id'))->whereIn('status', ['pending', 'retry', 'failed'])->update(['status' => 'obsolete']);
            WaitlistEntry::where('guest_id', $guest->id)->where('status', 'waiting')->update(['status' => 'cancelled']);
            WaitlistEntry::where('guest_id', $guest->id)->update(['note' => null]);
            WaitlistEntry::where('guest_id', $guest->id)->update(['token_expires_at' => now(), 'manage_token' => null, 'notification_consent_at' => null]);
            WaitlistOffer::whereIn('waitlist_entry_id', WaitlistEntry::where('guest_id', $guest->id)->select('id'))->whereIn('status', ['pending', 'retry', 'sent', 'sending', 'uncertain'])->update(['status' => 'obsolete', 'expires_at' => now()]);
        });

        return back()->with('success', __('admin_messages.personal_details_deleted_the_visit_summary_has_been'));
    }

    public function services(): View
    {
        return view('admin.services', ['services' => Service::with('staff')->orderBy('sort_order')->orderBy('id')->get(), 'staff' => Staff::where('active', true)->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function saveService(Request $request, ?Service $service = null): RedirectResponse
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'category' => 'required|string|max:80', 'description' => 'nullable|string|max:1000', 'duration_minutes' => 'required|integer|min:5|max:720', 'price' => 'required|integer|min:0|max:10000000', 'price_kind' => ['required', Rule::in(['fixed', 'from', 'indicative'])], 'buffer_before' => 'required|integer|min:0|max:180', 'buffer_after' => 'required|integer|min:0|max:180', 'staff' => 'nullable|array', 'staff.*' => 'integer|exists:staff,id']);
        $this->mutate(function () use ($service, $data, $request): void {
            $ids = $data['staff'] ?? [];
            unset($data['staff']);
            $data['active'] = $request->boolean('active');
            $item = $service ?? new Service;
            if (! $item->exists) {
                $item->sort_order = (int) Service::max('sort_order') + 1;
            }
            $item->fill($data)->save();
            $item->staff()->sync($ids);
        });

        return back()->with('success', __('admin_messages.service_saved_existing_bookings_are_unchanged'));
    }

    public function staff(): View
    {
        return view('admin.staff', ['staff' => Staff::orderBy('sort_order')->orderBy('id')->get(), 'blocks' => TimeBlock::orderByDesc('starts_at')->limit(40)->get(), 'exceptions' => WorkException::orderByDesc('date')->limit(40)->get(), 'users' => User::where('role', 'staff')->get()->keyBy('staff_id')]);
    }

    public function saveStaff(Request $request, ?Staff $staff = null): RedirectResponse
    {
        $request->merge(['_hours_context' => 'staff-'.($staff?->id ?? 'new')]);
        $data = $request->validate(['name' => 'required|string|max:120', 'title' => 'nullable|string|max:120', 'bio' => 'nullable|string|max:1500', 'email' => ['nullable', 'email', Rule::unique('users')->ignore($staff ? User::where('staff_id', $staff->id)->where('role', 'staff')->value('id') : null)], 'password' => ($request->filled('email') && ! $staff ? 'required' : 'nullable').'|string|min:12|max:200', 'hours' => 'required|array']);
        $hours = $this->hours($data['hours']);
        $this->mutate(function () use ($staff, $data, $hours, $request): void {
            $item = $staff ?? new Staff;
            if (! $item->exists) {
                $item->sort_order = (int) Staff::max('sort_order') + 1;
            }
            $item->fill(['name' => $data['name'], 'title' => $data['title'], 'bio' => $data['bio'], 'active' => $request->boolean('active'), 'weekly_hours' => $hours])->save();
            if (! empty($data['email'])) {
                $user = User::firstOrNew(['staff_id' => $item->id, 'role' => 'staff']);
                if (! $user->exists && empty($data['password'])) {
                    throw ValidationException::withMessages(['password' => __('admin_messages.a_new_login_requires_a_password_of_at')]);
                }
                $user->fill(['name' => $data['name'], 'email' => $data['email'], 'can_manage_bookings' => $request->boolean('can_manage_bookings'), 'can_view_notes' => $request->boolean('can_view_notes')]);
                if (! empty($data['password'])) {
                    $user->password = $data['password'];
                }
                $user->save();
            }
        });

        return back()->with('success', __('admin_messages.staff_profile_and_working_hours_saved_existing_bookings'));
    }

    public function block(Request $request): RedirectResponse
    {
        $data = $request->validate(['staff_id' => 'required|exists:staff,id', 'starts_at' => 'required|date_format:Y-m-d\TH:i', 'ends_at' => 'required|date_format:Y-m-d\TH:i|after:starts_at', 'reason' => 'required|string|max:120']);
        $this->mutate(function () use ($data): void {
            $zone = Salon::current()->timezone;
            $from = CarbonImmutable::parse($data['starts_at'], $zone);
            $until = CarbonImmutable::parse($data['ends_at'], $zone);
            if ($from->format('Y-m-d\TH:i') !== $data['starts_at'] || $until->format('Y-m-d\TH:i') !== $data['ends_at']) {
                throw ValidationException::withMessages(['starts_at' => __('admin_messages.this_local_time_does_not_exist_because_the')]);
            }
            TimeBlock::create(['staff_id' => $data['staff_id'], 'starts_at' => $from->utc(), 'ends_at' => $until->utc(), 'reason' => $data['reason']]);
        });

        return back()->with('success', __('admin_messages.blocked_time_added_check_the_calendar_for_any'));
    }

    public function exception(Request $request): RedirectResponse
    {
        $data = $request->validate(['staff_id' => 'required|exists:staff,id', 'date' => 'required|date_format:Y-m-d', 'start' => 'required_unless:closed,1|nullable|date_format:H:i', 'end' => 'required_unless:closed,1|nullable|date_format:H:i|after:start']);
        $this->mutate(fn () => WorkException::updateOrCreate(['staff_id' => $data['staff_id'], 'date' => $data['date']], ['leave_request_id' => null, 'hours' => $request->boolean('closed') ? [] : $this->hours([1 => ['start' => $data['start'], 'end' => $data['end']]])[1]]));

        return back()->with('success', __('admin_messages.working_hours_saved_for_the_selected_day'));
    }

    public function removeBlock(TimeBlock $block): RedirectResponse
    {
        $this->mutate(fn () => $block->delete());

        return back()->with('success', __('admin_messages.time_block_removed'));
    }

    public function removeException(WorkException $exception): RedirectResponse
    {
        $this->mutate(fn () => $exception->delete());

        return back()->with('success', __('admin_messages.the_regular_weekly_schedule_now_applies_again'));
    }

    public function settings(Availability $availability): View
    {
        return view('admin.settings', ['ready' => $availability->ready(), 'contentGroups' => app(PublicContent::class)->groups(), 'contentDefaults' => app(PublicContent::class)->defaults(Salon::current())]);
    }

    public function applyPreset(Request $request, Branding $branding): RedirectResponse
    {
        $data = $request->validate(['preset' => ['required', Rule::in(array_keys(config('branding.presets')))]]);
        $preset = $branding->preset($data['preset']);
        $this->mutate(fn () => Salon::current()->update(['theme' => $data['preset'], 'accent' => $preset['accent'], 'font' => $preset['font'], 'appearance' => $preset['appearance']]));

        return back()->with('success', __('admin_messages.the_name_style_has_been_applied_your_text', ['name' => $preset['label']]));
    }

    public function saveSettings(Request $request, Availability $availability): RedirectResponse
    {
        if ($request->input('settings_section') === 'regional') {
            app(SalonRegionalSettings::class)->update([
                'enabled_locales' => $request->input('enabled_locales', []),
                'default_locale' => $request->input('default_locale'),
                'currency' => $request->input('currency'),
            ], 'owner', $request->user()->id, $request->boolean('confirm_currency'));

            return back()->with('success', __('regional.saved'));
        }
        $request->merge(['_hours_context' => 'salon']);
        $contentRightsRequired = ! Salon::current()->content_rights_accepted_at || $request->hasFile('logo') || $request->hasFile('hero_image') || $request->hasFile('gallery');
        $data = $request->validate(['name' => 'required|string|max:120', 'tagline' => 'required|string|max:150', 'about' => 'nullable|string|max:3000', 'email' => 'required|email|max:200', 'phone' => 'required|string|max:40', 'address' => 'required|string|max:200', 'theme' => ['required', Rule::in(['salon', 'barber', 'nails'])], 'accent' => 'required|regex:/^#[a-fA-F0-9]{6}$/', 'font' => ['required', Rule::in(['serif', 'sans'])], 'terms' => 'required|string|max:5000', 'privacy' => 'required|string|max:10000', 'min_notice_minutes' => 'required|integer|min:0|max:10080', 'horizon_days' => 'required|integer|min:1|max:365', 'cancel_notice_hours' => 'required|integer|min:0|max:168', 'reminder_hours' => 'required|integer|min:0|max:168', 'retention_days' => 'required|integer|min:30|max:3650', 'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048', 'hero_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096', 'appearance' => 'sometimes|array:paper,ink,muted,surface,line,layout,radius,eyebrow,cta_label,show_team,show_gallery,secondary', 'appearance.secondary' => 'sometimes|regex:/^#[a-fA-F0-9]{6}$/', 'appearance.paper' => 'required_with:appearance|regex:/^#[a-fA-F0-9]{6}$/', 'appearance.ink' => 'required_with:appearance|regex:/^#[a-fA-F0-9]{6}$/', 'appearance.muted' => 'required_with:appearance|regex:/^#[a-fA-F0-9]{6}$/', 'appearance.surface' => 'required_with:appearance|regex:/^#[a-fA-F0-9]{6}$/', 'appearance.line' => 'required_with:appearance|regex:/^#[a-fA-F0-9]{6}$/', 'appearance.layout' => ['required_with:appearance', Rule::in(['immersive', 'split'])], 'appearance.radius' => ['required_with:appearance', Rule::in(['4', '8', '16', '24'])], 'appearance.eyebrow' => 'required_with:appearance|string|max:100', 'appearance.cta_label' => 'required_with:appearance|string|max:40', 'appearance.show_team' => 'sometimes|boolean', 'appearance.show_gallery' => 'sometimes|boolean', 'gallery' => 'nullable|array|max:8', 'gallery.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096', 'hours' => 'required|array', 'content_rights' => $contentRightsRequired ? 'accepted' : 'sometimes|accepted', 'current_password' => 'nullable|required_with:new_password|current_password', 'new_password' => 'nullable|string|min:12|max:200'] + app(PublicContent::class)->rules(), ['content_rights.accepted' => __('admin_messages.confirm_that_you_have_the_right_to_use')]);
        $this->mutate(function () use ($request, $data, $availability): void {
            $salon = Salon::current();
            if ($request->boolean('published') && ! $salon->demo) {
                $privacy = strtolower(Str::ascii($data['privacy']));
                $errors = [];
                if (str_contains($privacy, 'bemutato tajekoztato') || str_contains($privacy, 'eles hasznalatra nem alkalmas')) {
                    $errors['privacy'] = __('admin_messages.before_publishing_replace_the_demo_privacy_notice_with');
                }
                if (app(SmsGateway::class)->isPlaceholderNumber($data['phone'])) {
                    $errors['phone'] = __('admin_messages.before_publishing_replace_the_sample_phone_number_with');
                }
                if ($errors) {
                    throw ValidationException::withMessages($errors);
                }
            }
            unset($data['logo'],$data['hero_image'],$data['gallery'],$data['hours'],$data['content_rights'],$data['current_password'],$data['new_password']);
            if (isset($data['appearance'])) {
                $branding = app(Branding::class);
                $data['appearance'] = $branding->appearanceForStorage($salon, $data['appearance']);
                foreach (['ink', 'muted'] as $color) {
                    if ($branding->contrast($data['appearance'][$color], $data['appearance']['paper']) < 4.5 || $branding->contrast($data['appearance'][$color], $data['appearance']['surface']) < 4.5 || $branding->contrast($data['appearance'][$color], $data['appearance']['secondary'] ?? $data['appearance']['surface']) < 4.5) {
                        throw ValidationException::withMessages(['appearance.'.$color => __('admin_messages.for_readability_text_and_background_colours_must_have')]);
                    }
                }
                $data['appearance']['show_team'] = $request->boolean('appearance.show_team');
                $data['appearance']['show_gallery'] = $request->boolean('appearance.show_gallery');
            }
            if (array_key_exists('content', $data)) {
                $data['content'] = array_filter($data['content'], static fn (mixed $value): bool => is_string($value) && trim($value) !== '');
            }
            $data['opening_hours'] = $this->hours($request->input('hours'));
            if ($request->boolean('content_rights')) {
                $data['content_rights_accepted_at'] = now();
            }
            $data['published'] = false;
            $salon->update($data);
            if ($request->boolean('reset_logo')) {
                $salon->logo = null;
            }
            if ($request->boolean('reset_hero')) {
                $salon->hero_image = null;
            }
            if ($request->hasFile('hero_image')) {
                $salon->hero_image = app(ResponsiveSalonImages::class)->store($request->file('hero_image'), ($salon->tenant_id > 1 ? 'tenants/'.$salon->tenant_id.'/' : '').'branding', 'hero_image');
            }
            if ($request->hasFile('logo')) {
                $salon->logo = $request->file('logo')->store(($salon->tenant_id > 1 ? 'tenants/'.$salon->tenant_id.'/' : '').'branding', 'public');
            }
            $gallery = $request->boolean('clear_gallery') ? [] : ($salon->gallery ?? []);
            foreach ($request->file('gallery', []) as $file) {
                $gallery[] = app(ResponsiveSalonImages::class)->store($file, ($salon->tenant_id > 1 ? 'tenants/'.$salon->tenant_id.'/' : '').'gallery', 'gallery');
            }
            $salon->gallery = array_slice($gallery, -8);
            $salon->save();
            if ($request->boolean('published')) {
                if (! $availability->ready(requireEveryService: ! $salon->demo)) {
                    throw ValidationException::withMessages(['published' => __('admin_messages.add_at_least_one_active_service_and_an')]);
                }
                $salon->update(['published' => true]);
            }
            if ($request->filled('new_password')) {
                $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                if (! Hash::check((string) $request->input('current_password'), $user->password)) {
                    throw ValidationException::withMessages(['current_password' => __('admin_messages.your_current_password_has_changed_since_you_opened')]);
                }
                $user->forceFill(['password' => $request->input('new_password'), 'remember_token' => Str::random(60)])->save();
                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
                }
            }
        });

        if ($request->filled('new_password')) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('success', __('admin_messages.settings_and_password_saved_please_sign_in_again'));
        }

        return back()->with('success', __('admin_messages.settings_saved'));
    }

    public function notifications(SmsGateway $smsGateway, OperationsHealth $health): View
    {
        return view('admin.notifications', [
            'messages' => OutboxMessage::with('booking.guest', 'booking.staff')->orderByDesc('id')->paginate(30, ['*'], 'email_page'),
            'smsMessages' => SmsOutboxMessage::with('booking.guest', 'booking.staff')->orderByDesc('id')->paginate(30, ['*'], 'sms_page'),
            'smsConfigured' => $smsGateway->configured(),
            'dueCounts' => $health->dueCounts(),
            'lastRuns' => ['email' => $health->lastRun('email'), 'sms' => $health->lastRun('sms')],
        ]);
    }

    public function retry(OutboxMessage $message): RedirectResponse
    {
        $this->mutate(function () use ($message): void {
            $message->refresh();
            abort_unless(in_array($message->status, ['failed', 'retry']), 422);
            abort_unless(app(NotificationSender::class)->current($message, $message->booking), 422);
            $message->update(['status' => 'pending', 'attempts' => 0, 'scheduled_at' => now(), 'error_code' => null]);
        });

        return back()->with('success', __('admin_messages.the_notification_has_been_queued_again'));
    }

    public function retrySms(SmsOutboxMessage $message, SmsGateway $smsGateway): RedirectResponse
    {
        abort_unless(Salon::current()->featureEnabled('sms') && $smsGateway->configured(), 422);
        $this->mutate(function () use ($message, $smsGateway): void {
            $message->refresh();
            $booking = $message->booking()->with('guest')->firstOrFail();
            abort_unless(in_array($message->status, ['failed', 'retry'], true)
                  && app(SmsNotificationSender::class)->current($message, $booking)
                && $smsGateway->normalizeNumber($booking->guest->phone), 422);
            $message->update(['status' => 'pending', 'attempts' => 0, 'scheduled_at' => now(), 'error_code' => null]);
        });

        return back()->with('success', __('admin_messages.the_sms_reminder_has_been_queued_again'));
    }

    private function guestQuery(Request $request): Builder
    {
        return Guest::query()->when($request->user()->role !== 'owner', function (Builder $query) use ($request): void {
            $query->where(function (Builder $visible) use ($request): void {
                $visible->whereHas('bookings', fn (Builder $bookings) => $bookings->visibleTo($request->user()));
                if (Salon::current()->featureEnabled('waitlist')) {
                    $visible->orWhereIn('id', WaitlistEntry::visibleTo($request->user())->select('guest_id'));
                }
            });
        });
    }

    private function authorizeBooking(Booking $booking, Request $request, bool $write = false): void
    {
        abort_unless($request->user()->role === 'owner' || ($request->user()->staff_id === $booking->staff_id && (! $write || $request->user()->can_manage_bookings)), 403);
    }

    private function mutate(\Closure $action): mixed
    {
        return DB::transaction(function () use ($action) {
            Salon::whereKey(Salon::current()->id)->increment('lock_version');

            return $action();
        }, 5);
    }

    private function hours(array $input): array
    {
        $hours = [];
        foreach (range(1, 7) as $day) {
            $row = $input[$day] ?? [];
            $hours[$day] = [];
            if (! empty($row['closed']) || empty($row['start']) && empty($row['end'])) {
                continue;
            }
            foreach (['start', 'end', 'break_start', 'break_end'] as $key) {
                if (! empty($row[$key]) && ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $row[$key])) {
                    throw ValidationException::withMessages(['hours' => __('admin_messages.invalid_working_hours')]);
                }
            }
            if (empty($row['start']) || empty($row['end']) || $row['start'] >= $row['end']) {
                throw ValidationException::withMessages(['hours' => __('admin_messages.closing_time_must_be_later_than_opening_time')]);
            }
            if (! empty($row['break_start']) || ! empty($row['break_end'])) {
                if (empty($row['break_start']) || empty($row['break_end']) || $row['break_start'] <= $row['start'] || $row['break_end'] >= $row['end'] || $row['break_start'] >= $row['break_end']) {
                    throw ValidationException::withMessages(['hours' => __('admin_messages.the_break_must_fall_within_working_hours')]);
                }
                $hours[$day] = [[$row['start'], $row['break_start']], [$row['break_end'], $row['end']]];
            } else {
                $hours[$day] = [[$row['start'], $row['end']]];
            }
        }

        return $hours;
    }
}
