@extends('layouts.app')

@section('body')
@php
    $activeYear = \App\Support\PmbSettings::activeYear();
    $shownYear = (int) session('admin_period_year', $activeYear);
    $navigation = [
        ['admin.dashboard', 'admin.dashboard', 'dashboard', 'Dashboard', ''],
        ['admin.periode.index', 'admin.periode.*', 'calendar_month', 'Periode Pendaftaran', ''],
        ['admin.siakad.index', 'admin.siakad.*', 'sync', 'Sinkronisasi Pendaftar', ''],
        ['admin.pendaftar.index', 'admin.pendaftar.*', 'group', 'Data Pendaftar', ''],
        ['admin.pembayaran.index', 'admin.pembayaran.*', 'payments', 'Verifikasi Pembayaran', ''],
        ['admin.berkas.index', 'admin.berkas.*', 'download', 'Unduh Berkas', ''],
        ['admin.akun.index', 'admin.akun.*', 'manage_accounts', 'Akun Admin', ''],
        ['admin.profil.edit', 'admin.profil.*', 'person', 'Profil Saya', ''],
        ['admin.dashboard', null, 'settings', 'Pengaturan Fonnte', '#pengaturan-fonnte'],
    ];
@endphp
<header class="portal-header portal-header-admin">
    @include('partials.portal-header', ['home' => 'admin.dashboard', 'portalName' => 'PMB Admin', 'portalIcon' => 'admin_panel_settings'])
</header>

@include('partials.sidebar')

<main class="portal-main bg-surface-lowest" id="main-content">
    <div class="flex flex-wrap items-center gap-3 mb-5">
        @if ($shownYear !== $activeYear)
            <span class="chip chip-warning">Arsip {{ $shownYear }}</span>
            <form method="POST" action="{{ route('admin.periode.active') }}">
                @csrf
                <button class="btn btn-sm btn-secondary">Kembali ke Periode Aktif</button>
            </form>
        @else
            <span class="chip chip-success">Periode aktif {{ $activeYear }}</span>
        @endif
    </div>
    @if (session('success'))
        <p class="alert alert-success mb-5" role="status">{{ session('success') }}</p>
    @endif

    @yield('content')
</main>
@endsection
