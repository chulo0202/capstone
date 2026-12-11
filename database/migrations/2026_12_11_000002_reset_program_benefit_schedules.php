<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->boolean('pcic_requires_schedule')->default(false);
        });

        $now = now();
        DB::table('benefit_configurations')
            ->whereNull('superseded_at')
            ->where('end_at', '>=', $now)
            ->update(['superseded_at' => $now]);
        DB::table('programs')->where('is_active', true)->update(['is_active' => false]);
        DB::table('programs')->where('name', 'Philippine Crop Insurance Corporation (PCIC)')
            ->update(['pcic_requires_schedule' => true]);
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropColumn('pcic_requires_schedule');
        });
    }
};
