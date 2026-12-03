<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Pendaftaran;
use App\Models\Pembayaran;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Admin
        User::create([
            'name' => 'Administrator',
            'email' => 'admin@stit.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // 2. Create Calon Mahasiswa (Rian)
        $rian = User::create([
            'name' => 'Rian Andrianto',
            'jenis_kelamin' => 'L',
            'email' => 'rian@example.com',
            'password' => Hash::make('password'),
            'nik' => '3524101088000001',
            'no_hp' => '081234567890',
            'role' => 'calon_mahasiswa',
        ]);

        Pendaftaran::create([
            'user_id' => $rian->id,
            'no_pendaftaran' => 'PMB-2024-001',
            'prodi' => 'pai',
            'gelombang' => '1',
            'is_payment_uploaded' => true,
            'status_kelulusan' => 'pending',
        ]);

        // Pembayaran
        Pembayaran::create(['user_id' => $rian->id, 'jenis_pembayaran' => 'pendaftaran', 'jumlah' => 250000, 'bukti_path' => 'bukti/tf_1.jpg', 'status' => 'valid']);
        Pembayaran::create(['user_id' => $rian->id, 'jenis_pembayaran' => 'spp', 'jumlah' => 2500000, 'bukti_path' => null, 'status' => 'belum_bayar']);

        // 3. Create another Calon Mahasiswa (Siti - Not complete)
        $siti = User::create([
            'name' => 'Siti Aminah',
            'jenis_kelamin' => 'P',
            'email' => 'siti@example.com',
            'password' => Hash::make('password'),
            'nik' => '3524101088000002',
            'no_hp' => '081987654321',
            'role' => 'calon_mahasiswa',
        ]);

        Pendaftaran::create([
            'user_id' => $siti->id,
            'no_pendaftaran' => 'PMB-2024-002',
            'prodi' => 'pba',
            'gelombang' => '1',
            'is_payment_uploaded' => false,
            'status_kelulusan' => 'pending',
        ]);
    }
}
