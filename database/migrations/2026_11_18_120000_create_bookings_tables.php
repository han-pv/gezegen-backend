<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();                              // what the customer sees: GZ-7K3M9Q
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('flight_id')->constrained()->restrictOnDelete(); // a flight with bookings cannot be deleted for good
            $table->unsignedTinyInteger('passengers_count');
            $table->decimal('price_per_passenger', 10, 2);                     // copied from the flight, so a later price change does not touch this booking
            $table->decimal('total_price', 10, 2);
            $table->string('status', 20)->default('pending');                  // pending, confirmed, cancelled
            $table->dateTime('expires_at')->nullable();                        // pending only: pay before this time
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason', 20)->nullable();                   // customer, staff, payment_timeout
            $table->foreignId('cancelled_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->decimal('cancellation_fee', 10, 2)->nullable();            // what the company keeps
            $table->decimal('refund_amount', 10, 2)->nullable();               // what the customer gets back
            $table->string('refund_status', 20)->nullable();                   // "paid": only a record, no real money moves
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('admins')->nullOnDelete();

            $table->index(['user_id', 'created_at']);
            $table->index(['flight_id', 'status']);
            $table->index(['status', 'expires_at']);
        });

        Schema::create('booking_passengers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('full_name');
            $table->string('passport_number', 20);
            $table->date('birth_date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_passengers');
        Schema::dropIfExists('bookings');
    }
};
