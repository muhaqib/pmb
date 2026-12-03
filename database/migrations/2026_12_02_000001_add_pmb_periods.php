<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pmb_periods', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->text('schedule')->nullable();
        });

        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->unsignedSmallInteger('period_year')->nullable()->index();
        });

        $yearExpression = DB::getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', created_at) AS INTEGER)"
            : 'EXTRACT(YEAR FROM created_at)';
        DB::table('pendaftarans')->update(['period_year' => DB::raw($yearExpression)]);

        $activeYear = DB::table('pendaftarans')->max('period_year') ?? now()->year;
        DB::table('pendaftarans')->whereNull('period_year')->update(['period_year' => $activeYear]);
        $years = DB::table('pendaftarans')->distinct()->pluck('period_year')->push($activeYear)->unique();
        $schedule = DB::table('pmb_settings')->where('name', 'jadwal_tes')->value('value')
            ?? config('services.pmb_selection.schedule');

        DB::table('pmb_periods')->insert($years->map(fn ($year) => [
            'year' => $year, 'schedule' => (int) $year === (int) $activeYear ? $schedule : null,
        ])->all());
        DB::table('pmb_settings')->insert(['name' => 'periode_aktif', 'value' => $activeYear]);

        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->unsignedSmallInteger('period_year')->nullable(false)->change();
            $table->foreign('period_year')->references('year')->on('pmb_periods');
        });
    }

    public function down(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->dropForeign(['period_year']);
        });
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->dropIndex(['period_year']);
            $table->dropColumn('period_year');
        });
        DB::table('pmb_settings')->where('name', 'periode_aktif')->delete();
        Schema::dropIfExists('pmb_periods');
    }
};
