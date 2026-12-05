<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 5)->unique();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('status_id')->constrained('statuses')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('guest_name');
            $table->string('guest_email');
            $table->string('guest_phone', 40)->nullable();
            $table->unsignedInteger('guests_count')->default(1);
            $table->date('check_in_date');
            $table->date('check_out_date');
            $table->string('check_in_time', 10)->nullable();
            $table->unsignedInteger('nights')->default(1);
            $table->decimal('base_amount', 10, 2)->default(0);
            $table->decimal('price', 10, 2);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'check_in_date', 'check_out_date'], 'reservations_room_dates_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
