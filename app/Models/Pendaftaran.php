<?php

namespace App\Models;

use App\Support\PmbSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Pendaftaran extends Model
{
    public const PRODI = [
        'pai' => 'S1 Pendidikan Agama Islam (PAI)',
        'pba' => 'S1 Pendidikan Bahasa Arab (PBA)',
    ];

    public const STATUS_BERKAS = [
        'valid' => 'Benar',
        'ditolak' => 'Salah',
        'pending' => 'Belum diperiksa',
    ];

    protected $fillable = [
        'user_id',
        'period_year',
        'no_pendaftaran',
        'prodi',
        'gelombang',
        'registration_fee',
        'is_payment_uploaded',
        'status_kelulusan',
        'status_berkas',
        'berkas_dikonfirmasi_at',
    ];

    protected function casts(): array
    {
        return ['period_year' => 'integer', 'siakad_synced_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $registration) {
            $registration->period_year ??= PmbSettings::activeYear();
        });
    }

    public function scopeForPeriod(Builder $query, int $year): Builder
    {
        return $query->where('period_year', $year);
    }

    public function getNomorPesertaAttribute(): string
    {
        return 'PMB-' . $this->period_year . '-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function scopeCariNomorPeserta(Builder $query, string $search): Builder
    {
        if (preg_match('/^PMB-(\d{4})-0*([1-9]\d*)$/i', $search, $parts)) {
            return $query->forPeriod((int) $parts[1])->whereKey($parts[2]);
        }

        return $query->where('no_pendaftaran', 'like', '%' . $search . '%');
    }

    public function getProdiLabelAttribute(): string
    {
        return self::PRODI[$this->prodi] ?? $this->prodi;
    }

    public function getBerkasLabelAttribute(): string
    {
        return self::STATUS_BERKAS[$this->status_berkas] ?? self::STATUS_BERKAS['pending'];
    }

    public function registrationFee(): int
    {
        return (int) ($this->registration_fee
            ?? PmbSettings::waves($this->period_year)->firstWhere('number', $this->gelombang)?->fee
            ?? 150000);
    }

    public function getPembayaranLabelAttribute(): string
    {
        return match ($this->user->pembayaranPendaftaran?->status) {
            'valid' => 'Terverifikasi',
            'ditolak' => 'Ditolak',
            'pending' => 'Menunggu verifikasi',
            default => 'Belum bayar',
        };
    }

    public function getKelulusanLabelAttribute(): string
    {
        return match ($this->status_kelulusan) {
            'lulus' => 'Lulus',
            'tidak_lulus' => 'Tidak Lulus',
            default => 'Menunggu hasil',
        };
    }

    public function dataMahasiswa()
    {
        return $this->hasOne(DataMahasiswa::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
