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
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 100)->unique();
            $table->string('contribution_reference', 64);
            $table->string('type', 50);
            $table->unsignedBigInteger('amount_cents');
            $table->unsignedBigInteger('provider_created_at');
            $table->string('status', 20)->default('pending');
            $table->timestamp('processed_at')->nullable();
            $table->string('failure_code', 100)->nullable();
            $table->timestamps();

            $table->index('contribution_reference');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_events');
    }
};
