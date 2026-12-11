<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PCIC_NAME = 'Philippine Crop Insurance Corporation (PCIC)';

    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->timestamp('pcic_reapplication_reset_at')->nullable();
        });

        $pcic = DB::table('programs')->where('name', self::PCIC_NAME)->whereNull('archived_at');

        DB::table('applications')
            ->whereIn('program_id', (clone $pcic)->select('id'))
            ->update(['pcic_reapplication_reset_at' => now()]);

        $pcic->update(['is_active' => true]);

        Schema::table('programs', function (Blueprint $table) {
            $table->dropColumn('pcic_requires_schedule');
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->boolean('pcic_requires_schedule')->default(false);
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn('pcic_reapplication_reset_at');
        });
    }
};
