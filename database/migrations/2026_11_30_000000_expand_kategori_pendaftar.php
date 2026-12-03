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
            $table->string('kategori', 32)->default('umum')->change();
        });
    }

    public function down(): void
    {
        DB::table('users')->where('kategori', 'alumni_pengurus')->update(['kategori' => 'santri']);
        DB::table('users')->whereIn('kategori', ['alumni', 'kerja_sama'])->update(['kategori' => 'umum']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('kategori', ['umum', 'santri'])->default('umum')->change();
        });
    }
};
