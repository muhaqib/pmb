<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataMahasiswa extends Model
{
    protected $table = 'data_mahasiswa';

    protected $fillable = [
        'no_kk', 'nisn', 'nama_ibu_kandung', 'tempat_lahir',
        'tanggal_lahir', 'agama', 'kewarganegaraan', 'status_perkawinan',
        'jumlah_saudara', 'alamat', 'provinsi', 'kabupaten',
        'kecamatan', 'kelurahan', 'kode_pos', 'status_tempat_tinggal',
        'nama_ayah', 'nik_ayah', 'pendidikan_ayah', 'pekerjaan_ayah',
        'penghasilan_ayah', 'nama_ibu', 'nik_ibu', 'pendidikan_ibu',
        'pekerjaan_ibu', 'penghasilan_ibu', 'nama_wali', 'hubungan_wali',
        'telepon_wali', 'jenjang_pendidikan', 'status_kelulusan', 'nama_sekolah',
        'npsn', 'jurusan_asal', 'tahun_masuk', 'tahun_lulus',
        'nomor_ijazah', 'pt_asal', 'prodi_asal', 'nim_asal',
        'status_pendidikan_sebelumnya',
    ];

    public function isComplete(): bool
    {
        foreach (config('data-mahasiswa') as $section) {
            foreach ($section['fields'] as $field) {
                if (($field['required'] ?? false) && blank($this->getAttribute($field['name']))) {
                    return false;
                }
            }
        }

        return true;
    }
}
