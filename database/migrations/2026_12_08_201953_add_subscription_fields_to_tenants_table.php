<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('subscription_plan', 40)->default('standard');
            $table->string('subscription_status', 16)->default('trial');
            $table->date('trial_ends_on')->nullable()->index();
            $table->date('next_billing_on')->nullable();
            $table->text('billing_note')->nullable();
            $table->string('trial_reminder_key', 24)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropIndex(['trial_ends_on']);
            $table->dropColumn(['subscription_plan', 'subscription_status', 'trial_ends_on', 'next_billing_on', 'billing_note', 'trial_reminder_key']);
        });
    }
};
