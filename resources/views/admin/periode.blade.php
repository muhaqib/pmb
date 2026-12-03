@extends('layouts.admin')

@section('title', 'Periode Pendaftaran')

@section('content')
<div class="space-y-5">
    <h2 class="text-h2">Periode Pendaftaran</h2>
    @if ($errors->any())
        <ul class="alert alert-error list-disc list-inside" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
    <section class="card rounded-2xl space-y-3">
        <h3 class="text-h3">Tambah Periode</h3>
        <p>Periode baru langsung aktif. Pendaftaran, pembayaran, hasil seleksi, dan jadwal tes dimulai dari data kosong.</p>
        <form method="POST" action="{{ route('admin.periode.store') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label class="block mb-1" for="period-year">Tahun mulai</label>
                <input class="form-input" id="period-year" name="year" type="number" min="2000" max="2100"
                    value="{{ old('year') }}" placeholder="{{ $activeYear + 1 }}" required>
                @error('year')
                    <p class="text-body-sm text-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="btn btn-primary">Tambah dan Aktifkan</button>
        </form>
    </section>

    <section class="card rounded-2xl space-y-3">
        <h3 class="text-h3">Daftar Periode</h3>
        <ul class="divide-y divide-outline-variant/40">
            @foreach ($periods as $year)
                <li class="space-y-3 py-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <strong>{{ $year }}/{{ $year + 1 }}</strong>
                        @if ((int) $year === $activeYear)
                            <span class="chip chip-success">Aktif</span>
                        @else
                            <div class="flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('admin.periode.archive', $year) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-secondary">Buka Arsip</button>
                                </form>
                                <form method="POST" action="{{ route('admin.periode.activate', $year) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-primary">Aktifkan Pendaftaran</button>
                                </form>
                            </div>
                        @endif
                    </div>
                    @foreach (($wavesByYear->get($year) ?? collect())->concat([null]) as $wave)
                        <details class="rounded-xl border border-outline-variant p-3">
                            <summary class="cursor-pointer font-semibold">
                                @if ($wave)
                                    Gelombang {{ $wave->number }} · Rp{{ number_format($wave->fee, 0, ',', '.') }}
                                @else
                                    Tambah Gelombang
                                @endif
                            </summary>
                            <form method="POST" action="{{ route('admin.periode.waves.save', $year) }}" class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                @csrf
                                @method('PUT')
                                @if ($wave)
                                    <input type="hidden" name="number" value="{{ $wave->number }}">
                                @else
                                    <label class="block">
                                        <span class="block mb-1">Nomor Gelombang</span>
                                        <input class="form-input w-full" name="number" type="number" min="1" max="99"
                                            value="{{ ($wavesByYear->get($year)?->max('number') ?? 0) + 1 }}" required>
                                    </label>
                                @endif
                                @foreach ([
                                    'starts_on' => 'Awal Pendaftaran',
                                    'ends_on' => 'Akhir Pendaftaran',
                                    'fee' => 'Biaya Pendaftaran (Rp)',
                                    'test_on' => 'Tes Masuk',
                                    'results_on' => 'Pengumuman Hasil Tes',
                                    'reenroll_starts_on' => 'Awal Daftar Ulang',
                                    'reenroll_ends_on' => 'Akhir Daftar Ulang',
                                ] as $field => $label)
                                    <label class="block">
                                        <span class="block mb-1">{{ $label }}</span>
                                        <input class="form-input w-full" name="{{ $field }}" value="{{ $wave?->{$field} }}"
                                            @if ($field === 'fee') type="number" min="0" max="1000000000" @else type="date" @endif required>
                                    </label>
                                @endforeach
                                <div class="flex items-end">
                                    <button class="btn btn-primary">Simpan Gelombang</button>
                                </div>
                            </form>
                        </details>
                    @endforeach
                </li>
            @endforeach
        </ul>
    </section>
</div>
@endsection
