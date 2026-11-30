<?php

namespace App\Services;

use App\Models\Salon;
use App\Models\Service;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SalonInstaller
{
    public function __construct(private Availability $availability, private BookingService $bookings) {}

    public function install(string $email, string $password, ?string $demo, bool $sampleBooking): void
    {
        DB::transaction(function () use ($password, $email, $demo, $sampleBooking): void {
            $hours = [1 => [['09:00', '18:00']], 2 => [['09:00', '18:00']], 3 => [['09:00', '18:00']], 4 => [['09:00', '18:00']], 5 => [['09:00', '18:00']], 6 => [['09:00', '14:00']], 7 => []];
            $preset = app(Branding::class)->preset($demo ?: 'salon');
            $terms = $demo
                ? 'A bemutatóban a foglalás az időpont előtt legalább 24 órával módosítható vagy lemondható a kezelési linken. Valódi szolgáltatás nem jön létre.'
                : 'Online lemondás és áthelyezés az időpont előtt legalább 24 órával lehetséges. Ezt követően kérjük, keress telefonon.';
            $salon = Salon::create(['name' => $demo ? __('showroom.'.$demo.'_name', [], 'hu') : $preset['name'], 'tagline' => $preset['tagline'], 'about' => $preset['about'], 'phone' => '+36 00 000 0000', 'email' => $email, 'address' => 'Bemutató helyszín – nem valódi szalon', 'theme' => $demo ?: 'salon', 'accent' => $preset['accent'], 'font' => $preset['font'], 'appearance' => $preset['appearance'], 'opening_hours' => $hours, 'demo' => (bool) $demo, 'terms' => $terms, 'privacy' => 'BEMUTATÓ TÁJÉKOZTATÓ – ÉLES HASZNÁLATRA NEM ALKALMAS. A rendszer a foglalás teljesítéséhez nevet, e-mail-címet és opcionálisan telefonszámot kezel. Ne adj meg valódi személyes adatot a bemutatóban. Élesítés előtt a szolgáltatónak a saját működésére szabott adatkezelési tájékoztatót kell megadnia.']);
            $owner = User::create(['name' => 'Tulajdonos', 'email' => $email, 'password' => $password, 'role' => 'owner', 'can_manage_bookings' => true, 'can_view_notes' => true]);
            if (! $demo) {
                $salon->update(['name' => 'Saját szalonom', 'address' => null, 'demo' => false, 'opening_hours' => []]);

                return;
            }
            $team = [];
            foreach (config('showroom.team.'.$demo) as $name => [$title, $bio]) {
                $team[] = Staff::create(['name' => $name, 'title' => $title, 'bio' => $bio, 'weekly_hours' => $hours]);
            }
            [$a, $b] = $team;
            $catalog = match ($demo) {
                'barber' => [['Hajvágás', 'Barber', 30, 6500, 'Precíz vágás a saját stílusodhoz.'], ['Hajvágás és szakáll', 'Barber', 60, 9900, 'Összehangolt vágás és szakálligazítás.'], ['Szakálligazítás', 'Barber', 20, 3900, 'Tiszta kontúr és ápolt forma.']],
                'nails' => [['Géllakk és manikűr', 'Kézápolás', 60, 8500, 'Króm- és aura felületek, gondos kézápolással.'], ['Műkörömépítés', 'Műköröm', 120, 12500, 'Választott forma és hossz a saját stílusodhoz.'], ['Műköröm töltés', 'Műköröm', 90, 10500, 'Friss forma és rendezett összhatás.']],
                default => [['Női hajvágás és szárítás', 'Hajápolás', 60, 12000, 'Személyre szabott vágás és befejező szárítás.'], ['Férfi hajvágás', 'Hajápolás', 30, 6500, 'Precíz, jól viselhető frizura a mindennapokra.'], ['Alkalmi frizura', 'Hajformázás', 75, 14500, 'Formázás különleges alkalmakra.']],
            };
            if ($demo === 'salon') {
                $catalog[] = ['Személyes konzultáció', 'Tanácsadás', 15, 3000, config('showroom.consultation')];
            }

            foreach ($catalog as $i => $row) {
                $service = Service::create(['name' => $row[0], 'category' => $row[1], 'description' => $row[4], 'duration_minutes' => $row[2], 'price' => $row[3], 'price_kind' => $i === 2 ? 'from' : 'fixed', 'buffer_after' => 15]);
                $service->staff()->attach($i === 1 ? $b->id : $a->id);
            }
            $salon->update(['published' => true]);
            if (! $sampleBooking) {
                return;
            }
            $service = Service::first();
            $date = now($salon->timezone)->toDateString();
            $slots = $this->availability->slots($service, $date, $a->id);
            foreach (array_slice($slots, 0, 1) as $slot) {
                $this->bookings->create(['service_id' => $service->id, 'staff_id' => $slot['staff_id'], 'starts_at' => $slot['starts_at'], 'name' => 'Minta Vendég', 'email' => 'guest@example.test', 'phone' => null, 'request_key' => Str::uuid()->toString()], $owner);
            }
        });
    }
}
