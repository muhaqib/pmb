<?php

namespace App\Support;

use App\Models\Pendaftaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PmbSettings
{
    public static function activeYear(bool $lock = false): int
    {
        return (int) DB::table('pmb_settings')->where('name', 'periode_aktif')
            ->when($lock, fn ($query) => $query->lockForUpdate())->value('value');
    }

    public static function waves(int $year): Collection
    {
        return DB::table('pmb_waves')->where('year', $year)->orderBy('number')->get();
    }

    public static function openWave(Collection $waves): ?object
    {
        $today = now('Asia/Jakarta')->toDateString();

        return $waves->first(fn ($wave) => $wave->starts_on <= $today && $wave->ends_on >= $today);
    }

    public static function adminYear(): int
    {
        return (int) (session('admin_period_year') ?? self::activeYear());
    }

    public static function prodi(?int $year = null): array
    {
        $limits = DB::table('pmb_prodi')->pluck('kuota', 'kode');
        $counts = Pendaftaran::forPeriod($year ?? self::activeYear())->selectRaw('prodi, count(*) as jumlah')->groupBy('prodi')->pluck('jumlah', 'prodi');

        $programs = [];
        foreach (Pendaftaran::PRODI as $code => $label) {
            $limit = $limits[$code] ?? null;
            $count = (int) ($counts[$code] ?? 0);

            $programs[$code] = [
                'label' => $label,
                'limit' => $limit,
                'count' => $count,
                'full' => $limit !== null && $count >= $limit,
            ];
        }

        return $programs;
    }

    // Dipanggil di dalam transaksi yang menyimpan atau memindahkan pendaftar.
    public static function reserveProdi(string $code, int $year): void
    {
        $program = DB::table('pmb_prodi')->where('kode', $code)->lockForUpdate()->first();

        if ($program->kuota !== null && Pendaftaran::forPeriod($year)->where('prodi', $code)->count() >= $program->kuota) {
            throw ValidationException::withMessages(['prodi' => 'Kuota program studi ini sudah penuh. Pilih program studi lain.']);
        }
    }

    public static function schedule(?int $year = null): ?string
    {
        return DB::table('pmb_periods')->where('year', $year ?? self::activeYear())->value('schedule');
    }
}
