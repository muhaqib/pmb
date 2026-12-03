<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const KATEGORI_PENDAFTAR = [
        'santri' => 'Santri Aktif',
        'alumni' => 'Alumni',
        'alumni_pengurus' => 'Alumni Pengurus',
        'umum' => 'Masyarakat Umum',
        'kerja_sama' => 'Kerja Sama',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'nik',
        'no_hp',
        'role',
        'kategori',
        'jenis_kelamin',
        'google_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getJenisKelaminLabelAttribute(): ?string
    {
        return match ($this->jenis_kelamin) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => null,
        };
    }

    public function pendaftaran()
    {
        return $this->hasOne(Pendaftaran::class);
    }

    public function pembayaranPendaftaran()
    {
        return $this->hasOne(Pembayaran::class)->ofMany(
            ['created_at' => 'max', 'id' => 'max'],
            fn ($query) => $query->where('jenis_pembayaran', 'pendaftaran')
        );
    }

    public function pembayarans()
    {
        return $this->hasMany(Pembayaran::class);
    }
}
