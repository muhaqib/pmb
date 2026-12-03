@extends('layouts.dashboard')

@section('title', 'Data Mahasiswa')

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    <header>
        <a href="{{ route('dashboard') }}" class="text-primary hover:underline">← Kembali ke Dashboard</a>
        <h2 class="text-h2 mt-2">Lengkapi Data Mahasiswa</h2>
        <p class="text-body-sm text-on-surface-variant mt-1">Kolom bertanda * wajib diisi.</p>
    </header>
    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            <ul class="list-disc list-inside">
                @foreach (array_unique($errors->all()) as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('dashboard.data-mahasiswa.update') }}" class="space-y-5">
        @csrf
        @method('PATCH')

        @foreach ($sections as $section)
            <section class="card rounded-2xl">
                <p class="text-label-sm text-primary font-semibold">BAGIAN {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</p>
                <h3 class="text-h3">{{ $section['title'] }}</h3>
                <p class="text-body-sm text-on-surface-variant mb-4">{{ $section['description'] }}</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    @if ($loop->first)
                        <div>
                            @include('dashboard.partials.mahasiswa-input', [
                                'field' => ['name' => 'nik', 'label' => 'Nomor Induk Kependudukan (NIK)', 'digits' => 16, 'required' => blank($user->nik)],
                                'stored' => $user->nik,
                                'readonly' => filled($user->nik),
                            ])
                            @if (filled($user->nik))
                                <p class="text-body-sm text-on-surface-variant mt-1">NIK diambil dari data pendaftaran. Hubungi panitia jika perlu dikoreksi.</p>
                            @endif
                        </div>
                    @endif
                    @foreach ($section['fields'] as $field)
                        @if (isset($field['heading']))
                            <h4 class="font-semibold sm:col-span-2 border-t border-outline-variant/40 pt-3">{{ $field['heading'] }}</h4>
                        @else
                            @php($stored = $dataMahasiswa?->getAttribute($field['name']))
                            @include('dashboard.partials.mahasiswa-input', [
                                'stored' => $legacyValues[$field['name']][$stored] ?? $stored,
                            ])
                        @endif
                    @endforeach
                </div>
                @if (isset($section['note']))
                    <p class="mt-4 rounded-xl bg-surface-low p-3 text-body-sm">{{ $section['note'] }}</p>
                @endif
            </section>
        @endforeach

        <section class="card rounded-2xl">
            <p class="text-label-sm text-primary font-semibold">BAGIAN 05</p>
            <h3 class="text-h3 mb-2">Dokumen Persyaratan</h3>
            <p class="text-body-sm text-on-surface-variant">Unggah dokumen persyaratan melalui Google Form. Simpan data mahasiswa untuk melanjutkan ke tahap berkas di dashboard.</p>
        </section>

        <button type="submit" class="btn btn-primary">Simpan Data Mahasiswa</button>
    </form>
</div>
@endsection
