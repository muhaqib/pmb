@extends('layouts.dashboard')

@section('title', 'Unduh Berkas')

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <header>
        <h2 class="text-h2">Unduh Berkas</h2>
        <p class="text-body-sm text-on-surface-variant">Kartu pendaftaran dan pakta integritas sudah diisi dengan data Anda. PDF terbuka di tab baru. Cetak dan tanda tangani pakta integritas sebelum menyerahkannya kepada panitia.</p>
    </header>
    <section class="card rounded-2xl">
        <h3 class="text-h3 mb-4">Berkas Pendaftaran</h3>
        @include('partials.unduh-berkas', [
            'kartuUrl' => route('dashboard.berkas.download', 'kartu'),
            'paktaUrl' => route('dashboard.berkas.download', 'pakta'),
        ])
    </section>
    <section class="card rounded-2xl">
        <h3 class="text-h3 mb-4">Data pada Berkas</h3>
        @include('partials.data-pendaftaran', ['user' => auth()->user()])
    </section>
</div>
@endsection
