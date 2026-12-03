<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Support\PmbSettings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $pendaftaran = $user->pendaftaran;
        
        $dataMahasiswaComplete = $pendaftaran?->dataMahasiswa?->isComplete() ?? false;
        $needsBerkas = $dataMahasiswaComplete && $pendaftaran->status_berkas !== 'valid' && !$pendaftaran->berkas_dikonfirmasi_at;

        return view('dashboard.index', [
            'user' => $user,
            'pendaftaran' => $pendaftaran,
            'dataMahasiswaComplete' => $dataMahasiswaComplete,
            'needsBerkas' => $needsBerkas,
            'googleFormFields' => $this->googleFormFields($user),
            'schedule' => PmbSettings::schedule($pendaftaran?->period_year),
        ]);
    }

    public function confirmGoogleForm(Request $request)
    {
        $pendaftaran = $request->user()->pendaftaran()->firstOrFail();
        if (!$pendaftaran->dataMahasiswa?->isComplete()) {
            return redirect()->route('dashboard.data-mahasiswa.edit');
        }

        $request->user()->pendaftaran()
            ->where('status_berkas', '!=', 'valid')
            ->whereNull('berkas_dikonfirmasi_at')
            ->update(['berkas_dikonfirmasi_at' => now()]);

        return redirect()->route('dashboard')->with('berkas_confirmed', 'Konfirmasi diterima. Panitia akan memeriksa berkas Anda.');
    }

    private function googleFormFields(User $user): array
    {
        $values = [
            'nama_lengkap' => $user->name,
            'email' => $user->email,
            'no_hp' => $user->no_hp,
            'jenis_kelamin' => $user->jenis_kelamin_label,
            'prodi' => $user->pendaftaran?->prodi_label,
            'kategori' => User::KATEGORI_PENDAFTAR[$user->kategori] ?? null,
        ];

        $fields = [];
        foreach ((array) config('services.pmb_google_form.entries') as $name => $entry) {
            if ((is_int($entry) || is_string($entry)) && ctype_digit((string) $entry) && filled($values[$name] ?? null)) {
                $fields['entry.' . $entry] = $values[$name];
            }
        }

        return $fields;
    }

    public function pembayaran()
    {
        $user = Auth::user();
        $pembayarans = $user->pembayarans;
        
        return view('dashboard.pembayaran', compact('user', 'pembayarans'));
    }

    public function uploadPembayaran(Request $request)
    {
        return $this->uploadPembayaranAwal($request);
    }

    public function pembayaranAwal()
    {
        $user = Auth::user();
        $pendaftaran = $user->pendaftaran()->firstOrFail();
        $pembayaran = $user->pembayaranPendaftaran;

        if ($pembayaran?->status === 'valid') {
            return redirect()->route('dashboard');
        }

        return view('dashboard.pembayaran_awal', [
            'user' => $user,
            'pembayaran' => $pembayaran,
            'pendaftaran' => $pendaftaran,
            'fee' => $pembayaran?->jumlah ?? $pendaftaran->registrationFee(),
            'schedule' => PmbSettings::schedule($pendaftaran->period_year),
        ]);
    }

    public function uploadPembayaranAwal(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        $user = $request->user();

        return DB::transaction(function () use ($request, $user) {
            $pendaftaran = $user->pendaftaran()->lockForUpdate()->firstOrFail();
            $payment = $user->pembayaranPendaftaran()->lockForUpdate()->first();
            if ($payment?->status === 'valid') {
                return redirect()->route('dashboard');
            }

            $path = $request->file('file')->store('pembayaran', 'public');
            if (!$path) {
                return back()->withErrors(['file' => 'Bukti pembayaran gagal disimpan. Silakan coba kembali.']);
            }

            $data = [
                'jumlah' => $payment?->jumlah ?? $pendaftaran->registrationFee(),
                'bukti_path' => 'storage/' . $path,
                'status' => 'pending',
            ];

            if ($payment) {
                $payment->update($data);
            } else {
                $user->pembayarans()->create(['jenis_pembayaran' => 'pendaftaran', ...$data]);
            }

            $pendaftaran->update(['is_payment_uploaded' => true]);

            return back()->with('success', 'Bukti pembayaran berhasil diunggah dan sedang diverifikasi.');
        });
    }

    public function pengumuman()
    {
        return view('dashboard.pengumuman');
    }

    public function jadwal()
    {
        return view('dashboard.jadwal', ['schedule' => PmbSettings::schedule(Auth::user()->pendaftaran?->period_year)]);
    }
}
