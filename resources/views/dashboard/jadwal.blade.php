@extends('layouts.dashboard')

@section('title', 'Jadwal Tes Seleksi')

@section('content')
<div class="max-w-3xl space-y-4">
    <a href="{{ route('dashboard') }}" class="text-primary hover:underline">Kembali ke Dashboard</a>
    <section class="card rounded-2xl schedule-entrance">
        <div class="flex items-center gap-3 mb-4">
            <span class="material-symbols-outlined schedule-icon" aria-hidden="true">event</span>
            <h2 class="text-h2">Jadwal Tes Seleksi</h2>
        </div>
        <p class="text-body-md whitespace-pre-line schedule-message">{{ $schedule ?: 'Jadwal tes belum diumumkan. Silakan cek kembali untuk informasi dari panitia PMB.' }}</p>
    </section>
</div>
@endsection
