<?php

namespace App\Console\Commands;

use App\Models\Salon;
use App\Models\User;
use App\Services\SalonInstaller;
use Illuminate\Console\Command;

class InstallSalon extends Command
{
    protected $signature = 'salon:install {--demo= : salon, barber vagy nails; kizárólag üres demó-adatbázisban} {--email= : Tulajdonos e-mail-címe}';

    protected $description = 'Üres telepítés inicializálása tulajdonosi hozzáféréssel; a jelszót a SALON_ADMIN_PASSWORD változó adja';

    public function handle(SalonInstaller $installer): int
    {
        if (Salon::exists() || User::exists()) {
            $this->error('A telepítés már tartalmaz adatot; nem írtunk felül semmit.');

            return self::FAILURE;
        }
        $password = config('salon.admin_password');
        $email = $this->option('email');
        $demo = $this->option('demo');
        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $password || strlen($password) < 12 || ($demo && ! in_array($demo, ['salon', 'barber', 'nails']))) {
            $this->error('Érvényes --email és legalább 12 karakteres SALON_ADMIN_PASSWORD szükséges. A --demo értéke salon, barber vagy nails lehet.');

            return self::FAILURE;
        }
        $installer->install($email, $password, $demo, true);
        $this->info('A telepítés elkészült. Belépés a /belepes oldalon, a megadott e-maillel és a környezeti változóban megadott jelszóval.');

        return self::SUCCESS;
    }
}
