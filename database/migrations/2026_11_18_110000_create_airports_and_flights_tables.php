<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained()->restrictOnDelete();   // a city with airports cannot be deleted
            $table->string('name');
            $table->string('code', 3)->unique();                               // IATA code: IST, CDG ...
            $table->timestamps();
            $table->softDeletes();                                             // "trash": deleted_at
            $table->foreignId('deleted_by')->nullable()->constrained('admins')->nullOnDelete();   // who put it in the trash
        });

        Schema::create('flights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_airport_id')->constrained('airports')->restrictOnDelete();
            $table->foreignId('to_airport_id')->constrained('airports')->restrictOnDelete();
            $table->string('airline');
            $table->string('flight_number', 10);
            $table->dateTime('departs_at');
            $table->dateTime('arrives_at');
            $table->decimal('price', 10, 2);                                   // price for ONE passenger
            $table->unsignedInteger('seats_total');                            // the limit for this flight
            $table->unsignedInteger('seats_left');                             // goes down when a booking is made, up when it is cancelled
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('admins')->nullOnDelete();

            $table->index('departs_at');
            $table->index(['from_airport_id', 'to_airport_id', 'departs_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flights');
        Schema::dropIfExists('airports');
    }
};
