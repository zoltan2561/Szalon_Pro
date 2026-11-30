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
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('reachability_status', 16)->nullable();
            $table->timestamp('reachability_checked_at')->nullable();
            $table->timestamp('invite_sent_at')->nullable();
            $table->timestamp('invite_accepted_at')->nullable();
            $table->unsignedBigInteger('invite_user_id')->nullable();
            $table->string('invite_token_hash', 64)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn(['reachability_status', 'reachability_checked_at', 'invite_sent_at', 'invite_accepted_at', 'invite_user_id', 'invite_token_hash']);
        });
    }
};
