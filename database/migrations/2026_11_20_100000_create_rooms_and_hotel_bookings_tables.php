<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A room TYPE of a hotel ("Double room"). "quantity" = how many such rooms the hotel has.
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('max_guests');                 // in ONE room
            $table->string('beds', 100)->nullable();                   // "1 double bed"
            $table->unsignedSmallInteger('size_m2')->nullable();
            $table->decimal('price_per_night', 10, 2);                 // for ONE room, TMT
            $table->unsignedSmallInteger('quantity');                  // how many rooms of this type
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['hotel_id', 'is_active']);
        });

        // One booking = one room type, X rooms, from check_in to check_out (check_out night is not slept).
        Schema::create('hotel_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();                                // GH-7K3M9Q
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hotel_id')->constrained()->restrictOnDelete();    // a hotel with bookings cannot be deleted
            $table->foreignId('room_id')->constrained()->restrictOnDelete();     // a room with bookings cannot be deleted
            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedTinyInteger('nights');
            $table->unsignedTinyInteger('rooms_count');
            $table->unsignedTinyInteger('guests_count');
            $table->string('guest_name');                                        // the main guest
            $table->string('guest_phone', 30)->nullable();
            $table->decimal('price_per_night', 10, 2);                           // copied from the room
            $table->decimal('total_price', 10, 2);
            $table->string('status', 20)->default('pending');                    // pending, confirmed, cancelled
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason', 20)->nullable();                     // customer, staff, payment_timeout
            $table->foreignId('cancelled_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->decimal('cancellation_fee', 10, 2)->nullable();
            $table->decimal('refund_amount', 10, 2)->nullable();
            $table->string('refund_status', 20)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('admins')->nullOnDelete();

            $table->index(['room_id', 'status', 'check_in', 'check_out']);
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_bookings');
        Schema::dropIfExists('rooms');
    }
};
