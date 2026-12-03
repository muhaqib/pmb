<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use Illuminate\Http\Client\ConnectionException;
use App\Support\PmbSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AdminSiakadController extends Controller
{
    public function index()
    {
        $year = PmbSettings::adminYear();
        $passed = Pendaftaran::forPeriod($year)->where('status_kelulusan', 'lulus');

        return view('admin.siakad', [
            'year' => $year,
            'pending' => (clone $passed)->whereNull('siakad_synced_at')->orderBy('id')->pluck('id'),
            'synced' => Pendaftaran::forPeriod($year)->whereNotNull('siakad_synced_at')
                ->with('user')->orderByDesc('siakad_synced_at')->paginate(15),
        ]);
    }

    public function store(Request $request, Pendaftaran $pendaftaran): JsonResponse|RedirectResponse
    {
        abort_unless($pendaftaran->period_year === PmbSettings::adminYear(), 404);

        $result = function (string $message, int $status = 200) use ($request, $pendaftaran) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], $status);
            }

            return to_route('admin.pendaftar.show', $pendaftaran)
                ->withInput($request->only('angkatan'))
                ->with($status === 200 ? 'success' : 'siakad_error', $message);
        };
        if ($pendaftaran->status_kelulusan !== 'lulus') {
            return $result('Hanya pendaftar yang lulus PMB yang dapat dikirim ke SIAKAD.', 422);
        }

        if ($pendaftaran->siakad_synced_at !== null) {
            return $result('Pendaftar sudah terdaftar di SIAKAD.');
        }

        $data = $request->validate([
            'angkatan' => ['required', 'integer', 'between:2000,' . (now()->year + 1)],
        ], [], ['angkatan' => 'angkatan']);

        $token = config('services.siakad.token');
        if (blank($token)) {
            return $result('Token integrasi SIAKAD belum dikonfigurasi di PMB.', 503);
        }

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->withoutRedirecting()
                ->connectTimeout(3)
                ->timeout(10)
                ->post('https://siakad.stitmambaulhikmah.com/api/v1/pmb/mahasiswa', [
                    'nomor_peserta' => $pendaftaran->nomor_peserta,
                    'status_kelulusan' => 'lulus',
                    'name' => $pendaftaran->user->name,
                    'email' => $pendaftaran->user->email,
                    'prodi' => $pendaftaran->prodi,
                    'angkatan' => (int) $data['angkatan'],
                ]);
        } catch (ConnectionException) {
            return $result('SIAKAD tidak dapat dihubungi. Coba kirim ulang.', 503);
        }

        $nim = $response->json('data.nim');
        if (in_array($response->status(), [200, 201], true)
            && $response->json('data.nomor_peserta') === $pendaftaran->nomor_peserta
            && is_string($nim) && trim($nim) !== '' && mb_strlen($nim) <= 64) {
            Pendaftaran::whereKey($pendaftaran)->whereNull('siakad_synced_at')->update([
                'siakad_nim' => $nim,
                'siakad_synced_at' => now(),
            ]);

            return $result('Data pendaftar berhasil disinkronkan ke SIAKAD.');
        }

        $message = match ($response->status()) {
            401, 403 => 'Token integrasi ditolak oleh SIAKAD.',
            404 => 'Endpoint integrasi belum tersedia di SIAKAD.',
            409 => 'Terjadi konflik data di SIAKAD. Periksa akun atau data mahasiswa di SIAKAD.',
            422 => 'Data pendaftar ditolak SIAKAD. Periksa data dan pemetaan prodi di SIAKAD.',
            429 => 'Batas permintaan SIAKAD tercapai. Coba lagi nanti.',
            default => 'SIAKAD belum mengonfirmasi penerimaan data. Coba kirim ulang.',
        };

        return $result($message, match ($response->status()) {
            409, 422, 429 => $response->status(),
            default => 503,
        });
    }
}
