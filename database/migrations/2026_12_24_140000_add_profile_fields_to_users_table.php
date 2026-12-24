<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name')->nullable()->after('name');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('profile_photo_path')->nullable()->after('phone');
        });

        foreach (DB::table('users')->orderBy('id')->get() as $user) {
            $parts = preg_split('/\s+/', trim((string) $user->name), 2) ?: [];
            DB::table('users')->where('id', $user->id)->update([
                'first_name' => $parts[0] ?? '',
                'last_name' => $parts[1] ?? '',
                'phone' => filled($user->phone) ? trim((string) $user->phone) : null,
            ]);
        }

        $duplicatePhones = DB::table('users')
            ->select('phone')
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->groupBy('phone')
            ->havingRaw('count(*) > 1')
            ->pluck('phone');

        foreach ($duplicatePhones as $phone) {
            $ids = DB::table('users')->where('phone', $phone)->orderBy('id')->pluck('id');
            $ids->shift();
            if ($ids->isNotEmpty()) {
                DB::table('users')->whereIn('id', $ids)->update(['phone' => null]);
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unique('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->dropColumn(['first_name', 'last_name', 'profile_photo_path']);
        });
    }
};
