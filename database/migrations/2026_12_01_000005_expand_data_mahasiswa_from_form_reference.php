<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TEXT = [
        'nama_ibu_kandung', 'kewarganegaraan', 'status_perkawinan', 'provinsi', 'kabupaten',
        'kecamatan', 'kelurahan', 'status_tempat_tinggal', 'pendidikan_ayah', 'penghasilan_ayah',
        'pendidikan_ibu', 'penghasilan_ibu', 'hubungan_wali', 'telepon_wali', 'status_kelulusan',
        'npsn', 'jurusan_asal', 'nomor_ijazah', 'pt_asal', 'prodi_asal', 'nim_asal',
        'status_pendidikan_sebelumnya',
    ];

    public function up(): void
    {
        Schema::table('data_mahasiswa', function (Blueprint $table) {
            foreach (self::TEXT as $field) {
                $table->string($field)->nullable();
            }

            foreach (['no_kk', 'nik_ayah', 'nik_ibu'] as $field) {
                $table->string($field, 16)->nullable();
            }

            $table->string('kode_pos', 5)->nullable();
            $table->unsignedSmallInteger('jumlah_saudara')->nullable();
            $table->unsignedSmallInteger('tahun_masuk')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('data_mahasiswa', fn (Blueprint $table) => $table->dropColumn([
            ...self::TEXT, 'no_kk', 'nik_ayah', 'nik_ibu', 'kode_pos', 'jumlah_saudara', 'tahun_masuk',
        ]));
    }
};
