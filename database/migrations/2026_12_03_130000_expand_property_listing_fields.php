<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('type', 40)->change();
            $table->string('security_deposit', 20)->nullable()->change();
            $table->string('parking_spaces', 20)->nullable()->change();
            $table->renameColumn('nearby_places', 'description');
            $table->string('area_unit', 20)->nullable()->after('area_sqft');
            $table->string('fitment_period', 20)->nullable()->after('security_deposit');
            $table->string('ceiling_height', 100)->nullable()->after('washrooms');
            $table->string('liquor_license', 10)->nullable()->after('ceiling_height');
            $table->string('google_map_location', 2000)->nullable()->after('liquor_license');
            $table->string('property_age', 30)->nullable()->after('google_map_location');
            $table->string('capex', 10)->nullable()->after('property_age');
            $table->text('capex_details')->nullable()->after('capex');
            $table->string('property_stage', 30)->nullable()->after('capex_details');
            $table->string('property_front', 255)->nullable()->after('property_stage');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn([
                'area_unit', 'fitment_period', 'ceiling_height', 'liquor_license',
                'google_map_location', 'property_age', 'capex', 'capex_details',
                'property_stage', 'property_front',
            ]);
            $table->renameColumn('description', 'nearby_places');
            $table->string('type', 20)->change();
            $table->decimal('security_deposit', 12, 2)->nullable()->change();
            $table->unsignedSmallInteger('parking_spaces')->nullable()->change();
        });
    }
};
