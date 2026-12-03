<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pmb_prodi', function (Blueprint $table) {
            $table->string('kode', 10)->primary();
            $table->unsignedInteger('kuota')->nullable();
        });

        DB::table('pmb_prodi')->insert([['kode' => 'pai'], ['kode' => 'pba']]);

        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->string('status_berkas', 12)->default('pending');
            $table->index('prodi');
        });
    }

    public function down(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->dropIndex(['prodi']);
            $table->dropColumn('status_berkas');
        });

        Schema::dropIfExists('pmb_prodi');
    }
};
