<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name');                           // "Istanbul"
            $table->string('slug')->unique();                 // "istanbul" -> used in URLs: /api/cities/istanbul
            $table->string('country');                        // "Turkey"
            $table->text('description')->nullable();          // long text, can be empty
            $table->decimal('latitude', 10, 7)->nullable();   // 41.0082376  -> for the map later
            $table->decimal('longitude', 10, 7)->nullable();  // 28.9783589
            $table->boolean('is_active')->default(true);      // false = hidden from the API, still in the admin panel
            $table->timestamps();                             // created_at, updated_at
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cities');
    }
};
