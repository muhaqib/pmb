@extends('layouts.admin')

@section('title', 'Periode Pendaftaran')

@section('content')
<div class="space-y-5">
    <h2 class="text-h2">Periode Pendaftaran</h2>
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
                <li class="flex items-center justify-between py-3">
                    <span>{{ $year }}/{{ $year + 1 }}</span>
                    @if ((int) $year === $activeYear)
                        <span class="chip chip-success">Aktif</span>
                    @else
                        <form method="POST" action="{{ route('admin.periode.archive', $year) }}">
                            @csrf
                            <button class="btn btn-sm btn-secondary">Buka Arsip</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
</div>
@endsection
