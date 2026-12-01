<?php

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
        Schema::table('leads', function (Blueprint $table) {
            $table->string('job_title')->nullable();
            $table->text('first_venture')->nullable();
            $table->string('meta_name_flag', 20)->nullable();
            $table->unique(['external_platform', 'external_id']);
        });

        Schema::create('meta_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_unit_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('app_id');
            $table->string('graph_version', 20)->default('v26.0');
            $table->string('page_id');
            $table->string('ad_account_id');
            $table->text('app_secret');
            $table->text('access_token');
            $table->string('webhook_verify_token');
            $table->foreignId('default_owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('meta_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meta_connection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_unit_id')->constrained()->cascadeOnDelete();
            $table->string('external_id');
            $table->string('name');
            $table->string('effective_status')->nullable();
            $table->string('name_flag', 20)->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
            $table->unique(['business_unit_id', 'external_id']);
        });

        Schema::create('meta_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meta_connection_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20);
            $table->unsignedInteger('campaigns_seen')->default(0);
            $table->unsignedInteger('leads_created')->default(0);
            $table->unsignedInteger('repeats_attached')->default(0);
            $table->unsignedInteger('reviews_opened')->default(0);
            $table->text('message')->nullable();
            $table->timestamps();
        });

        Schema::create('meta_lead_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meta_connection_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('business_unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('email_lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('mobile_lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->string('reason', 40);
            $table->string('campaign_name')->nullable();
            $table->string('ad_set_name')->nullable();
            $table->json('answers')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        if (Schema::hasTable('permissions')) {
            $permission = Permission::findOrCreate('meta.manage');
            foreach (['Super Admin', 'Admin'] as $roleName) {
                Role::findOrCreate($roleName)->givePermissionTo($permission);
            }
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_lead_reviews');
        Schema::dropIfExists('meta_sync_logs');
        Schema::dropIfExists('meta_campaigns');
        Schema::dropIfExists('meta_connections');

        Schema::table('leads', function (Blueprint $table) {
            $table->dropUnique(['external_platform', 'external_id']);
            $table->dropColumn(['job_title', 'first_venture', 'meta_name_flag']);
        });
    }
};
