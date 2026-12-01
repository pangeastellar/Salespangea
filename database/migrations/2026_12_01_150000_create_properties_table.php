<?php

use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('business_unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('agent_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('location');
            $table->text('nearby_places')->nullable();
            $table->string('type', 20);
            $table->string('landlord_name')->nullable();
            $table->string('floor', 20);
            $table->decimal('area_sqft', 12, 2);
            $table->decimal('rent_asking', 12, 2);
            $table->decimal('security_deposit', 12, 2)->nullable();
            $table->boolean('negotiable')->default(false);
            $table->boolean('fire_exit')->default(false);
            $table->boolean('ownership_clear')->default(false);
            $table->string('status', 20)->default('available');
            $table->date('available_from')->nullable();
            $table->unsignedSmallInteger('parking_spaces')->nullable();
            $table->unsignedSmallInteger('washrooms')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['business_unit_id', 'type']);
            $table->index(['agent_id', 'floor']);
        });

        Schema::create('property_discussions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        if (Schema::hasTable('permissions')) {
            foreach (Permissions::all() as $name) {
                if (str_starts_with($name, 'properties.')) {
                    Permission::findOrCreate($name);
                }
            }

            foreach (Roles::all() as $roleName) {
                $names = array_values(array_filter(
                    Permissions::forRole($roleName),
                    fn (string $name): bool => str_starts_with($name, 'properties.'),
                ));

                if ($names !== []) {
                    Role::findOrCreate($roleName)->givePermissionTo($names);
                }
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('property_discussions');
        Schema::dropIfExists('properties');

        if (Schema::hasTable('permissions')) {
            Permission::query()->where('name', 'like', 'properties.%')->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
