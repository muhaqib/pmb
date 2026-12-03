<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Support\XlsxExport;
use App\Support\PmbSettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use App\Models\User;

class AdminPendaftarController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->filteredApplicants($request)
            ->with(['user.pembayaranPendaftaran']);
        $query->when($request->filled('status_kelulusan'), fn (Builder $query) =>
            $query->where('status_kelulusan', $request->string('status_kelulusan')->toString())
        );

        $pendaftar = $query->latest()->paginate(10)->withQueryString();

        return view('admin.pendaftar.index', compact('pendaftar'));
    }

    private function filteredApplicants(Request $request): Builder
    {
        $query = Pendaftaran::forPeriod(PmbSettings::adminYear());
        if ($request->filled('prodi')) {
            $query->where('prodi', $request->string('prodi')->toString());
        }
        if ($request->filled('kategori')) {
            $query->whereHas('user', fn (Builder $user) =>
                $user->where('kategori', $request->string('kategori')->toString())
            );
        }
        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->toString();
            $term = '%' . $search . '%';
            $query->where(fn (Builder $query) => $query
                ->cariNomorPeserta($search)
                ->orWhereHas('user', fn (Builder $user) => $user
                    ->where('name', 'like', $term)
                    ->orWhere('nik', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('no_hp', 'like', $term)
                )
            );
        }

        return $query;
    }

    public function berkas(Request $request)
    {
        $pendaftar = $this->filteredApplicants($request)->with('user')->latest()->paginate(12)->withQueryString();

        return view('admin.pendaftar.berkas', compact('pendaftar'));
    }

    public function show($id)
    {
        $pendaftaran = Pendaftaran::forPeriod(PmbSettings::adminYear())->with(['user.pembayarans', 'dataMahasiswa'])->findOrFail($id);
        
        return view('admin.pendaftar.show', compact('pendaftaran'));
    }

    public function setBerkas(Request $request, $id)
    {
        $data = $request->validate([
            'status_berkas' => ['required', Rule::in(array_keys(Pendaftaran::STATUS_BERKAS))],
        ]);

        if ($data['status_berkas'] === 'ditolak') {
            $data['berkas_dikonfirmasi_at'] = null;
        }

        Pendaftaran::forPeriod(PmbSettings::adminYear())->findOrFail($id)->update($data);

        return back()->with('success', 'Status berkas Google Form berhasil diperbarui.');
    }

    public function setKelulusan(Request $request, $id)
    {
        $request->validate([
            'status_kelulusan' => 'required|in:pending,lulus,tidak_lulus'
        ]);

        $pendaftaran = Pendaftaran::forPeriod(PmbSettings::adminYear())->findOrFail($id);
        $pendaftaran->status_kelulusan = $request->status_kelulusan;
        $pendaftaran->save();

        return back()->with('success', 'Status kelulusan berhasil diperbarui.');
    }

    public function edit($id)
    {
        $pendaftaran = Pendaftaran::forPeriod(PmbSettings::adminYear())->with('user')->findOrFail($id);
        $user = $pendaftaran->user;
        return view('admin.pendaftar.edit', compact('pendaftaran', 'user'));
    }

    public function update(Request $request, $id)
    {
        $pendaftaran = Pendaftaran::forPeriod(PmbSettings::adminYear())->with('user')->findOrFail($id);
        $user = $pendaftaran->user;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'digits:16', Rule::unique('users')->ignore($user)],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'no_hp' => ['nullable', 'string', 'max:15'],
            'kategori' => ['required', Rule::in(array_keys(User::KATEGORI_PENDAFTAR))],
            'prodi' => ['required', Rule::in(array_keys(Pendaftaran::PRODI))],
            'gelombang' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data, $user, $id, $pendaftaran) {
            $pendaftaran = Pendaftaran::forPeriod($pendaftaran->period_year)->lockForUpdate()->findOrFail($id);
            if ($pendaftaran->prodi !== $data['prodi']) {
                PmbSettings::reserveProdi($data['prodi'], $pendaftaran->period_year);
            }
            $user->update(Arr::except($data, ['prodi', 'gelombang']));
            $pendaftaran->update(Arr::only($data, ['prodi', 'gelombang']));
        }, 3);

        return redirect()->route('admin.pendaftar.show', $id)->with('success', 'Data pendaftar berhasil diperbarui.');
    }

    private const EXPORT_COLUMNS = [
        'ID Pendaftar', 'Nomor Peserta', 'Nama Lengkap', 'NIK', 'Email', 'WhatsApp',
        'Kategori', 'Program Studi', 'Gelombang', 'Status Kelulusan PMB', 'Jenis Kelamin',
        'Status Pembayaran', 'Status Berkas Google Form', 'Tanggal Pendaftaran',
    ];

    public function export(Request $request)
    {
        $fields = collect(config('data-mahasiswa'))->flatMap(fn ($section) => $section['fields'])
            ->filter(fn ($field) => isset($field['name']))
            ->mapWithKeys(fn ($field) => [
                $field['name'] => $field['name'] === 'status_kelulusan' ? 'Status Kelulusan Pendidikan Asal' : $field['label'],
            ])->all();

        return response()->download(
            XlsxExport::create('Data Pendaftar', [...self::EXPORT_COLUMNS, ...array_values($fields)], $this->exportRows($request, array_keys($fields))),
            'data-pendaftar-lengkap-' . now()->toDateString() . '.xlsx',
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store',
            ],
        )->deleteFileAfterSend();
    }

    public function exportPdf(Request $request)
    {
        return Pdf::loadView('pdf.export-pendaftar', [
            'columns' => self::EXPORT_COLUMNS,
            'rows' => $this->exportRows($request),
        ])->setPaper('a3', 'landscape')->stream('data-awal-pendaftar-' . now()->toDateString() . '.pdf')
            ->header('Cache-Control', 'private, no-store');
    }

    private function exportRows(Request $request, array $studentFields = []): iterable
    {
        $query = $this->filteredApplicants($request)->with('user.pembayaranPendaftaran');

        if ($studentFields) {
            $query->with('dataMahasiswa');
        }

        foreach ($query->lazyById() as $pendaftaran) {
            $user = $pendaftaran->user;

            $row = [
                $pendaftaran->id, $pendaftaran->nomor_peserta, $user->name, $user->nik, $user->email, $user->no_hp,
                User::KATEGORI_PENDAFTAR[$user->kategori] ?? $user->kategori,
                $pendaftaran->prodi_label, $pendaftaran->gelombang, $pendaftaran->kelulusan_label,
                $user->jenis_kelamin_label, $pendaftaran->pembayaran_label,
                $pendaftaran->berkas_label, $pendaftaran->created_at->format('d-m-Y'),
            ];

            foreach ($studentFields as $field) {
                $row[] = $pendaftaran->dataMahasiswa?->getAttribute($field);
            }

            yield $row;
        }
    }

    public function destroy($id)
    {
        $pendaftaran = Pendaftaran::forPeriod(PmbSettings::adminYear())->with(['user.pembayarans'])->findOrFail($id);
        $user = $pendaftaran->user;

        if ($user) {
            // Hapus file fisik bukti pembayaran jika ada
            if ($user->pembayarans) {
                foreach ($user->pembayarans as $pembayaran) {
                    if ($pembayaran->bukti_path && file_exists(public_path($pembayaran->bukti_path))) {
                        @unlink(public_path($pembayaran->bukti_path));
                    }
                }
            }

            // Hapus relasi pendukung dan akun user
            $user->pembayarans()?->delete();
            $user->pendaftaran()?->delete();
            $user->delete();
        } else {
            $pendaftaran->delete();
        }

        return redirect()->route('admin.pendaftar.index')->with('success', 'Data pendaftar beserta seluruh berkas terkait berhasil dihapus permanen.');
    }
}
