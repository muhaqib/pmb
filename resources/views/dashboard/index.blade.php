@extends('layouts.dashboard')

@section('title', 'Dashboard Pendaftar')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <header>
        <h2 class="text-h2 text-on-surface">Dashboard Pendaftar</h2>
        <p class="text-body-sm text-on-surface-variant mt-1">Selamat datang, {{ $user->name }}.</p>
    </header>

    @if (session('berkas_confirmed'))
        <p class="alert alert-success" role="status">{{ session('berkas_confirmed') }}</p>
    @endif

    @if ($pendaftaran && !$dataMahasiswaComplete)
        <section class="rounded-2xl border border-primary/30 bg-primary-fixed/40 p-4 sm:p-6">
            <h3 class="text-h3 mb-2">Lengkapi Data Mahasiswa</h3>
            <p class="text-body-sm mb-3">Isi biodata dan riwayat pendidikan sebelum melanjutkan ke Google Form.</p>
            <a class="btn btn-primary" href="{{ route('dashboard.data-mahasiswa.edit') }}">Lengkapi Data</a>
        </section>
    @elseif ($needsBerkas)
        <section class="rounded-2xl border border-primary/30 bg-primary-fixed/40 p-4 sm:p-6" aria-labelledby="berkas-cta-title">
            <h3 class="text-h3 mb-2" id="berkas-cta-title">
                {{ $pendaftaran->status_berkas === 'ditolak' ? 'Perbaiki Berkas Pendaftaran' : 'Lengkapi Berkas Pendaftaran' }}
            </h3>
            @if ($pendaftaran->status_berkas === 'ditolak')
                <p class="text-body-sm mb-3">Panitia meminta perbaikan. Kirim ulang berkas yang sudah diperbaiki melalui Google Form.</p>
            @endif
            <div class="flex flex-wrap items-end gap-3">
                @include('partials.google-form')
                <form action="{{ route('dashboard.berkas.confirm') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-secondary">
                        <span class="material-symbols-outlined" aria-hidden="true">check</span>
                        Saya Sudah Mengisi
                    </button>
                </form>
            </div>
        </section>
    @endif

    <section id="data-pendaftaran" class="card rounded-2xl scroll-mt-24">
        <h3 class="text-h3 mb-4">Data Pendaftaran</h3>
        @include('partials.data-pendaftaran', ['showNik' => true])

        @if (session('data_mahasiswa_saved'))
            <p class="alert alert-success mt-4" role="status">{{ session('data_mahasiswa_saved') }}</p>
        @endif
        @if ($pendaftaran)
            <div class="mt-4 flex justify-end">
                <a class="btn btn-secondary" href="{{ route('dashboard.data-mahasiswa.edit') }}">Lengkapi Data</a>
            </div>
        @endif
    </section>

    <section class="card rounded-2xl">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <h3 class="text-h3">Tahapan Seleksi</h3>
            @if ($pendaftaran)
                <a class="btn btn-secondary min-h-11" href="{{ route('dashboard.berkas') }}">
                    <span class="material-symbols-outlined" aria-hidden="true">download</span>
                    Unduh Berkas
                </a>
            @endif
        </div>
        <ol class="divide-y divide-outline-variant/40">
            <li class="flex flex-wrap justify-between gap-2 py-3">
                <span>1. Data awal pendaftaran</span>
                <span class="chip {{ $pendaftaran ? 'chip-success' : 'chip-warning' }}">
                    @if ($pendaftaran)<span class="material-symbols-outlined icon-filled text-base" aria-hidden="true">check_circle</span>@endif
                    {{ $pendaftaran ? 'Terisi' : 'Belum terisi' }}
                </span>
            </li>
            <li class="flex flex-wrap justify-between gap-2 py-3">
                <span>2. Biaya pendaftaran</span>
                <span class="chip chip-success"><span class="material-symbols-outlined icon-filled text-base" aria-hidden="true">check_circle</span> Terverifikasi</span>
            </li>
            <li class="flex flex-wrap justify-between gap-2 py-3">
                <span>3. Melengkapi Data Mahasiswa</span>
                <span class="chip {{ $dataMahasiswaComplete ? 'chip-success' : 'chip-warning' }}">
                    @if ($dataMahasiswaComplete)<span class="material-symbols-outlined icon-filled text-base" aria-hidden="true">check_circle</span>@endif
                    {{ $dataMahasiswaComplete ? 'Lengkap' : 'Belum lengkap' }}
                </span>
            </li>
            <li class="py-4 flex flex-wrap justify-between gap-3">
                <div>
                    <h4 class="font-semibold mb-2">4. Isi Berkas di Google Form</h4>
                    @if ($pendaftaran)
                        @if ($pendaftaran->berkas_dikonfirmasi_at && $pendaftaran->status_berkas !== 'valid')
                            <p class="text-body-sm">Anda sudah mengonfirmasi pengisian formulir.</p>
                        @endif
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-body-sm">Verifikasi panitia: <strong>{{ $pendaftaran->berkas_label }}</strong></p>
                            @if (!$needsBerkas && ($dataMahasiswaComplete || $pendaftaran->status_berkas === 'valid' || $pendaftaran->berkas_dikonfirmasi_at))
                                @include('partials.google-form', ['compact' => true])
                            @endif
                        </div>
                    @endif
                </div>
                @if ($pendaftaran?->status_berkas === 'valid')
                    <span class="chip chip-success self-start"><span class="material-symbols-outlined icon-filled text-base" aria-hidden="true">check_circle</span> Terverifikasi</span>
                @endif
            </li>
            <li class="py-4 flex flex-wrap justify-between gap-3">
                <div>
                    <h4 class="font-semibold mb-2">5. Ikuti Tes Seleksi</h4>
                    <p class="text-body-sm whitespace-pre-line mb-3">{{ $schedule ?: 'Jadwal tes belum diumumkan.' }}</p>
                    <div class="flex flex-wrap gap-3 items-center">
                        <a class="btn btn-secondary btn-sm" href="{{ route('dashboard.jadwal') }}">Lihat Jadwal Tes</a>
                        <a class="btn btn-secondary btn-sm" href="{{ route('dashboard.pengumuman') }}">Lihat Pengumuman</a>
                    </div>
                </div>
                <span class="chip self-start {{ match ($pendaftaran?->status_kelulusan) {
                    'lulus' => 'chip-success', 'tidak_lulus' => 'chip-error', default => 'chip-warning',
                } }}">
                    @if ($pendaftaran?->status_kelulusan === 'lulus')
                        <span class="material-symbols-outlined icon-filled text-base" aria-hidden="true">check_circle</span>
                    @endif
                    {{ $pendaftaran?->kelulusan_label ?? 'Menunggu hasil' }}
                </span>
            </li>
        </ol>
    </section>
</div>
@endsection
