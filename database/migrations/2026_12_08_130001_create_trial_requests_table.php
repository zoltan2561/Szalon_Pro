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
        Schema::create('trial_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 40);
            $table->string('email', 200);
            $table->string('phone', 32)->nullable();
            $table->string('theme', 16);
            $table->timestamp('consented_at');
            $table->string('status', 16)->default('new')->index();
            $table->string('open_email', 200)->nullable()->unique();
            $table->string('open_slug', 40)->nullable()->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trial_requests');
    }
};
