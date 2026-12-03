<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pmb_waves', function (Blueprint $table) {
            $table->unsignedSmallInteger('year');
            $table->unsignedSmallInteger('number');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedInteger('fee');
            $table->date('test_on');
            $table->date('results_on');
            $table->date('reenroll_starts_on');
            $table->date('reenroll_ends_on');
            $table->primary(['year', 'number']);
            $table->foreign('year')->references('year')->on('pmb_periods');
        });

        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->unsignedInteger('registration_fee')->nullable();
        });

        DB::table('pmb_periods')->insertOrIgnore(['year' => 2027]);
        foreach ([
            [1, '01-01', '03-31', 100000, '03-24', '03-27', '03-28', '04-15'],
            [2, '04-01', '06-30', 200000, '06-23', '06-26', '06-27', '07-14'],
            [3, '07-01', '08-30', 250000, '08-23', '08-26', '08-27', '09-10'],
        ] as [$number, $start, $end, $fee, $test, $results, $reenrollStart, $reenrollEnd]) {
            DB::table('pmb_waves')->insert([
                'year' => 2027,
                'number' => $number,
                'starts_on' => "2027-{$start}",
                'ends_on' => "2027-{$end}",
                'fee' => $fee,
                'test_on' => "2027-{$test}",
                'results_on' => "2027-{$results}",
                'reenroll_starts_on' => "2027-{$reenrollStart}",
                'reenroll_ends_on' => "2027-{$reenrollEnd}",
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pmb_waves');
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->dropColumn('registration_fee');
        });
    }
};
