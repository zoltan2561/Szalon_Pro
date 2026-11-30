<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salons', function (Blueprint $table): void {
            $table->json('enabled_locales')->nullable();
            $table->string('default_locale', 2)->default('hu');
            $table->char('currency', 3)->default('HUF');
        });
        DB::table('salons')->update(['enabled_locales' => json_encode(['hu'])]);

        foreach (['users', 'bookings', 'guests', 'waitlist_entries'] as $tableName) {
            Schema::table($tableName, fn (Blueprint $table) => $table->string('locale', 2)->nullable());
        }
    }

    public function down(): void
    {
        foreach (['users', 'bookings', 'guests', 'waitlist_entries'] as $tableName) {
            Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn('locale'));
        }
        Schema::table('salons', fn (Blueprint $table) => $table->dropColumn(['enabled_locales', 'default_locale', 'currency']));
    }
};
