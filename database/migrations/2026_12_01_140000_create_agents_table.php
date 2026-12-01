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
        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('business_unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->string('phone', 30);
            $table->string('office_address', 500)->nullable();
            $table->string('state');
            $table->string('city');
            $table->boolean('city_is_other')->default(false);
            $table->string('country')->default('India');
            $table->text('description')->nullable();
            $table->string('work_location')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('twitter_url')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['business_unit_id', 'email']);
            $table->index(['business_unit_id', 'state', 'city']);
        });

        if (Schema::hasTable('permissions')) {
            foreach (Permissions::all() as $name) {
                if (str_starts_with($name, 'agents.')) {
                    Permission::findOrCreate($name);
                }
            }

            foreach (Roles::all() as $roleName) {
                $names = array_values(array_filter(
                    Permissions::forRole($roleName),
                    fn (string $name): bool => str_starts_with($name, 'agents.'),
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
        Schema::dropIfExists('agents');

        if (Schema::hasTable('permissions')) {
            Permission::query()->where('name', 'like', 'agents.%')->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
