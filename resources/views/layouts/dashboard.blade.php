@extends('layouts.app')

@section('body')
@php
    $navigation = [
        ['dashboard', 'dashboard', 'dashboard', 'Beranda', ''],
        ['dashboard.berkas', 'dashboard.berkas*', 'download', 'Unduh Berkas', ''],
        ['dashboard.pembayaran', 'dashboard.pembayaran*', 'payments', 'Pembayaran', ''],
        ['dashboard.jadwal', 'dashboard.jadwal', 'event', 'Jadwal Tes', ''],
        ['dashboard.pengumuman', 'dashboard.pengumuman', 'campaign', 'Hasil Seleksi', ''],
    ];
@endphp
<header class="portal-header">
    @include('partials.portal-header', ['home' => 'dashboard', 'portalName' => 'PMB Pendaftar', 'portalIcon' => 'school'])
</header>

@include('partials.sidebar')

<main class="portal-main portal-main-mobile-nav bg-surface-lowest" id="main-content">
    @yield('content')
</main>

<nav class="portal-bottom-nav md:hidden" aria-label="Navigasi cepat">
    @foreach ([$navigation[0], $navigation[1], $navigation[2], $navigation[4]] as [$route, $pattern, $icon, $label, $fragment])
        <a href="{{ route($route) }}" class="portal-bottom-link {{ request()->routeIs($pattern) ? 'bg-primary-fixed text-primary' : 'text-on-surface-variant' }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>
            <span class="material-symbols-outlined" aria-hidden="true">{{ $icon }}</span>
            {{ $label === 'Hasil Seleksi' ? 'Hasil' : $label }}
        </a>
    @endforeach
</nav>
@endsection
