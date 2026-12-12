<?php

use App\Models\LeadStage;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        LeadStage::query()->updateOrCreate(['slug' => 'disqualified'], [
            'name' => 'Disqualified',
            'sort_order' => 7,
            'is_active' => true,
            'is_converted' => false,
            'is_system' => true,
        ]);
    }

    public function down(): void
    {
        LeadStage::query()->where('slug', 'disqualified')->update(['is_active' => false]);
    }
};
