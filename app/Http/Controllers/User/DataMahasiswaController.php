<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DataMahasiswaController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $pendaftaran = $user->pendaftaran()->with('dataMahasiswa')->firstOrFail();

        return view('dashboard.data-mahasiswa', [
            'user' => $user,
            'pendaftaran' => $pendaftaran,
            'dataMahasiswa' => $pendaftaran->dataMahasiswa,
            'sections' => config('data-mahasiswa'),
            'legacyValues' => [
                'agama' => ['islam' => 'Islam'],
                'jenjang_pendidikan' => ['sma' => 'SMA', 'smk' => 'SMK', 'pesantren' => 'Paket C', 'd3' => 'Perguruan Tinggi'],
            ],
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $pendaftaran = $user->pendaftaran()->firstOrFail();
        [$rules, $labels] = $this->fieldRules();
        if (blank($user->nik)) {
            $rules['nik'] = ['bail', 'required', 'string', 'digits:16', Rule::unique('users')->ignore($user)];
            $labels['nik'] = 'NIK';
        }

        $data = $request->validate($rules, [
            'required' => ':attribute wajib diisi.',
            'digits' => ':attribute harus terdiri dari :digits digit.',
            'nik.unique' => 'NIK sudah terdaftar.',
        ], $labels);

        DB::transaction(function () use ($user, $pendaftaran, $data) {
            $nik = $data['nik'] ?? null;
            unset($data['nik']);
            if ($nik !== null) {
                $user->newQuery()->whereKey($user)->where(fn ($query) => $query->whereNull('nik')->orWhere('nik', ''))
                    ->update(['nik' => $nik]);
            }
            $pendaftaran->dataMahasiswa()->updateOrCreate([], $data);
        }, 3);

        return redirect()->to(route('dashboard') . '#data-pendaftaran')
            ->with('data_mahasiswa_saved', 'Data mahasiswa berhasil disimpan.');
    }

    private function fieldRules(): array
    {
        $rules = [];
        $labels = [];
        foreach (config('data-mahasiswa') as $section) {
            foreach ($section['fields'] as $field) {
                if (!isset($field['name'])) {
                    continue;
                }

                $key = $field['name'];
                $labels[$key] = $field['label'];
                $rules[$key] = [($field['required'] ?? false) ? 'required' : 'nullable'];

                $constraints = match (true) {
                    isset($field['options']) => ['string', Rule::in($field['options'])],
                    isset($field['digits']) => ['string', 'digits:' . $field['digits']],
                    ($field['type'] ?? '') === 'date' => ['date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:1900-01-01'],
                    ($field['type'] ?? '') === 'number' => ['integer', 'min:' . $field['min'], 'max:' . $field['max']],
                    default => ['string', 'max:' . ($field['maxlength'] ?? 255)],
                };

                $rules[$key] = [...$rules[$key], ...$constraints];
            }
        }

        return [$rules, $labels];
    }
}
