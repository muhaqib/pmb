@extends('layouts.app')

@section('body')
    @yield('preloader')
    <div class="pmb-brand pmb-public">
        <header class="pmb-nav">
            <div class="max-w-[1280px] mx-auto px-4 md:px-10">
                <a class="pmb-brand-link" href="{{ route('home') }}">
                    <img src="{{ asset('img/logostit.png') }}" alt="" width="36" height="36">
                    <span>STIT Mambaul Hikmah</span>
                </a>
                <nav class="pmb-nav-links hidden lg:flex" aria-label="Navigasi utama">
                    <a href="{{ route('home') }}#prodi">Program Studi</a>
                    <a href="{{ route('home') }}#alur">Alur</a>
                    <a href="{{ route('home') }}#jadwal">Jadwal</a>
                    <a href="{{ route('home') }}#faq">FAQ</a>
                </nav>
                <div class="flex items-center gap-2">
                    <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">Login</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar</a>
                </div>
            </div>
        </header>

        <main>@yield('content')</main>

        <footer class="pmb-footer px-4 md:px-10" id="kontak">
            <div class="max-w-[1280px] mx-auto grid gap-7 sm:grid-cols-2">
                <div>
                    <p class="font-bold text-lg">STIT Mambaul Hikmah</p>
                    <p class="mt-2 text-body-sm">Tegalwangi, Kecamatan Talang, Kabupaten Tegal</p>
                    <a class="mt-3 inline-block underline text-body-sm" href="https://stitmambaulhikmah.ac.id">Situs utama kampus</a>
                </div>
                <div>
                    <h2 class="font-bold">Kontak PMB</h2>
                    <ul class="mt-2 space-y-2 text-body-sm">
                        <li><a class="underline" href="https://wa.me/62882005266580">WhatsApp 0882-0052-66580</a></li>
                        <li><a class="underline" href="mailto:info@stitmambaulhikmah.ac.id">info@stitmambaulhikmah.ac.id</a></li>
                    </ul>
                </div>
            </div>
        </footer>
    </div>
@endsection
