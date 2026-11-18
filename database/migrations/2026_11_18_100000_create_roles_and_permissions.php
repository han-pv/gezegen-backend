<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->boolean('is_super')->default(false);   // true = can do everything, cannot be edited or deleted
            $table->timestamps();
        });

        // One row per ticked box: role "Support" + section "bookings" + action "view".
        // Which sections and actions exist is defined in config/permissions.php.
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->string('section', 50);
            $table->string('action', 20);

            $table->unique(['role_id', 'section', 'action']);
        });

        Schema::table('admins', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('password')->constrained('roles')->restrictOnDelete();
            $table->boolean('is_active')->default(true)->after('role_id');   // false = cannot log in
        });

        // Keep the panel working: create the Super Admin role and give it to every admin that exists now.
        $now = now();
        $superId = DB::table('roles')->insertGetId([
            'name' => 'Super Admin',
            'description' => 'Can do everything. Cannot be edited or deleted.',
            'is_super' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('admins')->update(['role_id' => $superId]);
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn('is_active');
        });

        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('roles');
    }
};
