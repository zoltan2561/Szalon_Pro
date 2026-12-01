<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\GoogleCalendarBusy;
use App\Models\Guest;
use App\Models\Salon;
use App\Models\Service;
use App\Models\Staff;
use App\Models\TimeBlock;
use App\Models\WorkException;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Signature('salon:demo-data {--refresh : A mai nap körüli mintanaptár szabad helyeit frissíti} {--repair-showroom : Csak a bemutató szakembereket és a konzultáció leírását javítja}')]
#[Description('Élethű, szintetikus foglalásokkal tölti fel a publikált demó szalont (valós telepítésen nem fut)')]
class PopulateDemoData extends Command
{
    private const GuestEmailPrefix = 'demo-minta-';

    private const GuestEmailDomain = '@example.test';

    private const PastDays = 21;

    private const FutureDays = 14;

    private const MinimumExistingBookings = 20;

    public function handle(): int
    {
        return DB::transaction(function (): int {
            if ($this->option('repair-showroom')) {
                return $this->repairShowroom();
            }

            if (! Salon::where('published', true)->where('demo', true)->increment('lock_version')) {
                $this->error('Mintaadat csak publikált demó telepítésen hozható létre.');

                return self::FAILURE;
            }

            $salon = Salon::current();
            $services = Service::where('active', true)->with('staff')->orderBy('sort_order')->orderBy('id')->get()
                ->filter(fn (Service $service): bool => $service->staff->where('active', true)->isNotEmpty())->values();
            if ($services->isEmpty()) {
                $this->error('A demóhoz legalább egy aktív szolgáltatás és egy hozzá tartozó aktív szakember szükséges.');

                return self::FAILURE;
            }
            if ($salon->name === config('branding.presets.'.$salon->theme.'.name')) {
                $salon->update(['name' => __('showroom.'.$salon->theme.'_name', [], 'hu')]);
            }
            if (! $this->option('refresh') && (Guest::whereNotNull('demo_sample_number')->exists() || Booking::count() >= self::MinimumExistingBookings)) {
                $this->info('A demó már tartalmaz mintafoglalásokat.');

                return self::SUCCESS;
            }

            $now = CarbonImmutable::now($salon->timezone);
            $this->pruneUnusedSamples($now->startOfDay()->subDays(self::PastDays));
            $created = $this->populate($salon, $services, $now);
            $this->info($created.' szintetikus mintafoglalás készült.');

            return self::SUCCESS;
        }, 5);
    }

    private function repairShowroom(): int
    {
        $salon = Salon::where('demo', true)->where('published', true)->lockForUpdate()->first();
        if (! $salon) {
            $this->error('A javítás csak publikált demó szalonon futtatható.');

            return self::FAILURE;
        }

        foreach (config('showroom.team.'.$salon->theme, []) as $name => [$title, $bio]) {
            foreach (Staff::where('name', $name)->get() as $person) {
                $person->fill(['title' => $title, 'bio' => $bio]);
                if ($person->isDirty()) {
                    $person->save();
                }
            }
        }
        Staff::where('name', 'Szalon munkatársa')->where('title', 'IT')->update(['name' => 'Fekete Andrea', 'title' => 'Szakember', 'active' => false]);
        Staff::where('name', 'Adrienn')->whereIn('title', ['Manikür', 'Manikűr'])->update(['name' => 'Kertész Adrienn', 'title' => 'Manikűrös', 'active' => false]);
        Staff::where('name', 'Teszt Zoli')->update(['name' => 'Varga Zoltán']);
        Service::where('name', 'Tesz Szolgáltatás')->update(['name' => $salon->theme === 'nails' ? 'Kézápolás' : 'Frizuraigazítás']);
        Guest::where('name', 'like', 'Minta vendég #%')->chunkById(100, function (Collection $guests): void {
            foreach ($guests as $guest) {
                if (preg_match('/^Minta vendég #([1-9][0-9]*)$/u', $guest->name, $match)) {
                    $guest->update(['name' => Guest::SampleNames[((int) $match[1] - 1) % count(Guest::SampleNames)]]);
                }
            }
        });
        if ($salon->theme === 'salon') {
            foreach (Service::where('name', 'Személyes konzultáció')->get() as $service) {
                $service->description = config('showroom.consultation');
                if ($service->isDirty()) {
                    $service->save();
                }
            }
        }
        $samples = Booking::where('request_key', 'like', 'demo-seed:%')->where('revision', 1)
            ->whereHas('guest', fn ($query) => $query->whereNotNull('demo_sample_number'));
        foreach ((clone $samples)->where('service_name', 'Tesz Szolgáltatás')->with('service')->get() as $booking) {
            if ($booking->service) {
                $booking->updateQuietly(['service_name' => $booking->service->name]);
            }
        }
        foreach ($samples->where('status', 'confirmed')->where('starts_at', '>', now())->with('staff')->orderBy('id')->get() as $booking) {
            $overlaps = Booking::where('guest_id', $booking->guest_id)->whereKeyNot($booking->id)->where('status', 'confirmed')
                ->where('starts_at', '<', $booking->ends_at)->where('ends_at', '>', $booking->starts_at)->exists();
            if (! $booking->staff?->active || $overlaps) {
                $booking->updateQuietly(['status' => 'cancelled']);
            }
        }
        $this->info('A bemutató vendégoldalának adatai rendben vannak.');

        return self::SUCCESS;
    }

    private function pruneUnusedSamples(CarbonImmutable $before): void
    {
        $query = Booking::where('request_key', 'like', 'demo-seed:%')->where('starts_at', '<', $before->utc())
            ->where('revision', 1)->whereNull('work_notes')->whereNull('work_photos')->whereNull('started_at')->whereNull('arrived_at')
            ->whereDoesntHave('events', fn ($events) => $events->where('action', '!=', 'created')->orWhereNotNull('actor_id'));
        foreach (['outbox_messages', 'sms_outbox_messages', 'google_calendar_events', 'pass_uses', 'loyalty_entries', 'voucher_redemptions', 'fiscal_documents', 'waitlist_offers', 'waitlist_entries'] as $table) {
            $column = $table === 'waitlist_entries' ? 'booked_booking_id' : 'booking_id';
            $query->whereNotExists(fn ($linked) => $linked->selectRaw('1')->from($table)->whereColumn($table.'.'.$column, 'bookings.id'));
        }
        $query->chunkById(250, function (Collection $bookings): void {
            $ids = $bookings->pluck('id');
            BookingEvent::whereIn('booking_id', $ids)->delete();
            Booking::whereIn('id', $ids)->delete();
        });
    }

    /** @param  Collection<int, Service>  $services */
    private function populate(Salon $salon, Collection $services, CarbonImmutable $now): int
    {
        $guests = collect(Guest::SampleNames)->map(fn (string $name, int $index): Guest => Guest::firstOrCreate(['demo_sample_number' => $index + 1], [
            'name' => $name,
            'email' => self::GuestEmailPrefix.($index + 1).self::GuestEmailDomain,
            'phone' => '+3620000'.str_pad((string) (100 + $index), 4, '0', STR_PAD_LEFT),
        ]));
        $staffMembers = Staff::where('active', true)->with('googleCalendarConnection')->orderBy('sort_order')->orderBy('id')->get();
        $first = $now->startOfDay()->subDays(self::PastDays);
        $end = $now->startOfDay()->addDays(self::FutureDays + 1);
        $busy = Booking::where('busy_from', '<', $end->utc())->where('busy_until', '>', $first->utc())
            ->get(['staff_id', 'busy_from as starts_at', 'busy_until as ends_at'])->toBase()
            ->concat(TimeBlock::where('starts_at', '<', $end->utc())->where('ends_at', '>', $first->utc())->get())
            ->groupBy('staff_id');
        $googleBusy = GoogleCalendarBusy::where('starts_at', '<', $end->utc())->where('ends_at', '>', $first->utc())->get()->groupBy('google_calendar_connection_id');
        $exceptions = WorkException::whereBetween('date', [$first->toDateString(), $end->toDateString()])->get()->groupBy('date');
        $existingKeys = Booking::where('request_key', '>=', 'demo-seed:'.$first->toDateString().':')->where('request_key', '<', 'demo-seed:'.$end->toDateString().':')->pluck('request_key')->flip();
        $created = 0;

        for ($offset = -self::PastDays; $offset <= self::FutureDays; $offset++) {
            $day = $now->startOfDay()->addDays($offset);
            $open = $salon->opening_hours[$day->isoWeekday()] ?? [];
            if ($open === []) {
                continue;
            }
            foreach ($staffMembers as $staff) {
                $sequence = $day->dayOfYear + $staff->id;
                $occupied = $busy->get($staff->id, collect())->concat($googleBusy->get($staff->googleCalendarConnection?->id, collect()))
                    ->filter(fn ($period): bool => $period->starts_at->lt($day->addDay()) && $period->ends_at->gt($day));
                $exception = $exceptions->get($day->toDateString(), collect())->firstWhere('staff_id', $staff->id);
                $staffServices = $services->filter(fn (Service $service): bool => $service->staff->contains('id', $staff->id))->values();
                $ranges = $this->workingRanges($exception?->hours ?? $staff->weekly_hours[$day->isoWeekday()] ?? [], $open, $day);
                if ($staffServices->isEmpty() || $ranges === []) {
                    continue;
                }
                foreach ($ranges as [$rangeStart, $rangeEnd]) {
                    $cursor = $rangeStart->addMinutes((($sequence + $day->dayOfYear) % 3) * 15);
                    while (true) {
                        $sequence++;
                        $service = $staffServices[$sequence % $staffServices->count()];
                        $start = $cursor->addMinutes((int) ceil($service->buffer_before / 15) * 15);
                        $busyFrom = $start->subMinutes($service->buffer_before);
                        $busyUntil = $start->addMinutes($service->duration_minutes + $service->buffer_after);
                        if ($busyUntil->greaterThan($rangeEnd)) {
                            break;
                        }
                        $key = 'demo-seed:'.$day->toDateString().':'.$staff->id.':'.$start->timestamp;
                        if ($sequence % 4 !== 0 && ! $existingKeys->has($key) && ! $occupied->contains(fn ($period): bool => $period->starts_at->lt($busyUntil) && $period->ends_at->gt($busyFrom))) {
                            $guest = $guests[($sequence * 7) % $guests->count()];
                            if (Booking::where('guest_id', $guest->id)->where('status', 'confirmed')
                                ->where('starts_at', '<', $busyUntil->utc())->where('ends_at', '>', $busyFrom->utc())->exists()) {
                                $cursor = $busyUntil;
                                continue;
                            }
                            $this->createBooking($staff, $service, $guest, $start, $sequence, $now, $key);
                            $occupied->push((object) ['starts_at' => $busyFrom, 'ends_at' => $busyUntil]);
                            $existingKeys->put($key, true);
                            $created++;
                        }
                        $cursor = $busyUntil->addMinutes(($sequence % 4) * 15);
                    }
                }
            }
        }

        return $created;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $staffRanges
     * @param  list<array{0: string, 1: string}>  $openRanges
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    private function workingRanges(array $staffRanges, array $openRanges, CarbonImmutable $day): array
    {
        $ranges = [];
        foreach ($staffRanges as $work) {
            foreach ($openRanges as $opening) {
                $start = max($work[0], $opening[0]);
                $end = min($work[1], $opening[1]);
                if ($start < $end) {
                    $ranges[] = [$day->setTimeFromTimeString($start), $day->setTimeFromTimeString($end)];
                }
            }
        }

        return $ranges;
    }

    private function createBooking(Staff $staff, Service $service, Guest $guest, CarbonImmutable $start, int $sequence, CarbonImmutable $now, string $key): void
    {
        $end = $start->addMinutes($service->duration_minutes);
        $busyUntil = $end->addMinutes($service->buffer_after);
        $status = match (true) {
            $end->greaterThan($now) => $sequence % 10 === 0 ? 'cancelled' : 'confirmed',
            default => ['completed', 'completed', 'completed', 'completed', 'completed', 'completed', 'no_show', 'cancelled'][$sequence % 8],
        };
        $token = bin2hex(random_bytes(32));
        $booking = Booking::create([
            'service_id' => $service->id, 'staff_id' => $staff->id, 'guest_id' => $guest->id, 'service_name' => $service->name,
            'duration_minutes' => $service->duration_minutes, 'price' => $service->price, 'price_kind' => $service->price_kind,
            'buffer_before' => $service->buffer_before, 'buffer_after' => $service->buffer_after,
            'starts_at' => $start->utc(), 'ends_at' => $end->utc(), 'busy_from' => $start->subMinutes($service->buffer_before)->utc(), 'busy_until' => $busyUntil->utc(),
            'status' => $status, 'source' => ['online', 'online', 'admin', 'phone'][$sequence % 4],
            'request_key' => $key, 'request_hash' => hash('sha256', (string) Str::uuid()),
            'token_hash' => hash('sha256', $token), 'manage_token' => $token, 'token_expires_at' => $start->addDays(30)->utc(),
            'actual_amount' => $status === 'completed' ? $service->price : null, 'revision' => 1,
        ]);
        BookingEvent::create(['booking_id' => $booking->id, 'action' => 'created', 'changes' => []]);
    }
}
