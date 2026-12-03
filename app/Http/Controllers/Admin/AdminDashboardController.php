<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use App\Support\FonnteToken;
use App\Support\PmbSettings;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $year = PmbSettings::adminYear();
        $stats = [
            'total_pendaftar' => Pendaftaran::forPeriod($year)->count(),
            'sudah_bayar' => Pendaftaran::forPeriod($year)->whereHas('user.pembayaranPendaftaran', fn ($query) =>
                $query->where('status', 'valid')
            )->count(),
            'tidak_lulus' => Pendaftaran::forPeriod($year)->where('status_kelulusan', 'tidak_lulus')->count(),
            'pembayaran_pending' => Pembayaran::forPeriod($year)->where('jenis_pembayaran', 'pendaftaran')->where('status', 'pending')->count(),
            'lulus' => Pendaftaran::forPeriod($year)->where('status_kelulusan', 'lulus')->count(),
            'pendapatan' => Pembayaran::forPeriod($year)->where('status', 'valid')->sum('jumlah'),
        ];

        // Get recent registrations
        $recentPendaftar = Pendaftaran::forPeriod($year)->with('user')->latest()->take(5)->get();

        $fonnteConfigured = filled(FonnteToken::current());

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentPendaftar' => $recentPendaftar,
            'fonnteConfigured' => $fonnteConfigured,
            'programs' => PmbSettings::prodi($year),
            'schedule' => PmbSettings::schedule($year),
        ]);
    }

    public function saveSchedule(Request $request)
    {
        $data = $request->validate(['jadwal_tes' => ['nullable', 'string', 'max:3000']]);
        DB::table('pmb_periods')->where('year', PmbSettings::adminYear())
            ->update(['schedule' => $data['jadwal_tes'] ?? null]);

        return redirect()->to(route('admin.dashboard') . '#jadwal-tes')
            ->with('success', 'Jadwal tes berhasil diperbarui.');
    }

    public function saveQuota(Request $request)
    {
        $rules = [];
        foreach (array_keys(Pendaftaran::PRODI) as $code) {
            $rules['kuota.' . $code] = ['present', 'nullable', 'integer', 'min:0', 'max:1000000'];
        }
        $data = $request->validate($rules);

        DB::transaction(function () use ($data) {
            foreach (array_keys(Pendaftaran::PRODI) as $code) {
                DB::table('pmb_prodi')->where('kode', $code)->update(['kuota' => $data['kuota'][$code]]);
            }
        }, 3);

        return redirect()->to(route('admin.dashboard') . '#kuota-prodi')
            ->with('success', 'Kuota program studi berhasil disimpan.');
    }

    public function saveFonnteToken(Request $request)
    {
        $data = $request->validate([
            'fonnte_token' => ['required', 'string', 'max:255', 'regex:/^[!-~]+$/'],
        ], [
            'fonnte_token.regex' => 'Token Fonnte harus diisi tanpa spasi.',
        ]);

        FonnteToken::store($data['fonnte_token']);

        return redirect()->to(route('admin.dashboard') . '#pengaturan-fonnte')
            ->with('success', 'Token Fonnte berhasil disimpan.');
    }
}
