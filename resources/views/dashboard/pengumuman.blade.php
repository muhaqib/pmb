@extends('layouts.dashboard')

@section('title', 'Hasil Seleksi')

@section('content')
@php($pendaftaran = auth()->user()->pendaftaran)
<div class="max-w-3xl space-y-4">
    <a href="{{ route('dashboard') }}" class="text-primary hover:underline">Kembali ke Dashboard</a>

    @if ($pendaftaran?->status_kelulusan === 'lulus')
        <section class="selection-celebration">
            <div class="selection-confetti" aria-hidden="true">
                @for ($piece = 0; $piece < 16; $piece++)
                    <i style="--piece: {{ $piece }}; --position: {{ 4 + $piece * 6 }}%; --turn: {{ $piece % 2 ? 1 : -1 }};"></i>
                @endfor
            </div>
            <div class="selection-celebration-content">
                <span class="material-symbols-outlined selection-celebration-icon" aria-hidden="true">check_circle</span>
                <p class="selection-reveal selection-kicker">Hasil Seleksi · Lulus</p>
                <h2 class="selection-reveal selection-headline">
                    Alhamdulillah!<br>
                    <span>Kamu telah diterima di STIT Mambaul Hikmah.</span>
                </h2>
                <p class="selection-reveal selection-message">
                    Selamat, {{ auth()->user()->name }}! Semangat belajar, teruslah bertumbuh, dan jadikan ilmu yang kamu pelajari bermanfaat bagi banyak orang.
                </p>
                <div class="selection-reveal selection-next">
                    <p>{{ $pendaftaran->prodi_label }} · Gelombang {{ $pendaftaran->gelombang }}</p>
                    <a class="btn btn-secondary mt-3" href="{{ route('dashboard.berkas') }}">Lihat Berkas Pendaftaran</a>
                </div>
            </div>
        </section>
    @else
        <section class="card rounded-2xl">
            <h2 class="text-h2 mb-3">Hasil Seleksi</h2>
            <p class="text-body-md">{{ $pendaftaran?->kelulusan_label ?? 'Menunggu hasil' }}</p>
        </section>
    @endif
</div>
@endsection
