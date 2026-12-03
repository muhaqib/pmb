@extends('layouts.public')

@section('title', 'Login Calon Mahasiswa')
@section('meta_description', 'Masuk ke akun PMB STIT Mambaul Hikmah untuk melanjutkan pendaftaran.')

@section('content')
    <section class="pmb-hero px-4 md:px-10" aria-labelledby="hero-heading">
        <div class="pmb-hero-inner max-w-[1280px] mx-auto">
            <div class="pmb-hero-copy">
                <p class="pmb-eyebrow">Penerimaan Mahasiswa Baru</p>
                <h1 id="hero-heading">Login <span>Calon Mahasiswa</span></h1>
                <p class="mt-4 text-body-lg text-white/85">Masuk untuk melanjutkan pendaftaran dan memantau status seleksi Anda.</p>
            </div>

            <div class="card pmb-login-card rounded-2xl" id="login-card">
                <h2 class="pmb-section-title mb-2">Masuk ke akun PMB</h2>
                <p class="text-body-sm text-on-surface-variant mb-6">Gunakan Nomor Registrasi yang dikirim melalui WhatsApp.</p>

                @if (session('status'))
                    <p class="mb-5 rounded-xl bg-primary-fixed p-4 text-sm text-primary" role="status">{{ session('status') }}</p>
                @endif

                @if ($errors->any())
                    <ul class="alert alert-error mb-5 list-disc list-inside text-body-sm" role="alert">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif

                <form action="{{ route('login') }}" method="POST" class="space-y-4" id="login-form">
                    @csrf
                    <div class="form-group">
                        <label for="identifier" class="form-label">Email atau Nomor HP</label>
                        <input type="text" id="identifier" name="identifier" class="form-input" value="{{ old('identifier') }}"
                            placeholder="nama@email.com atau 08xxxxxxxxxx" autocomplete="username" required>
                    </div>

                    <div class="form-group">
                        <label for="registration_number" class="form-label">Nomor Registrasi</label>
                        <input type="password" id="registration_number" name="registration_number" class="form-input"
                            autocomplete="current-password" required>
                    </div>

                    <label class="flex items-center gap-2 text-body-sm text-on-surface-variant">
                        <input type="checkbox" id="remember" name="remember" class="size-4 accent-primary">
                        Ingat saya
                    </label>

                    <button type="submit" class="btn btn-primary w-full" id="btn-login-submit">Masuk</button>
                </form>

                <details class="mt-4" @if ($errors->has('nama_pendaftar')) open @endif>
                    <summary class="cursor-pointer text-center text-label-md text-primary hover:underline">
                        Kirim ulang Nomor Registrasi
                    </summary>
                    <form action="{{ route('login.resend') }}" method="POST" class="mt-3 space-y-3">
                        @csrf
                        <div class="form-group">
                            <label for="nama_pendaftar" class="form-label">Nama Pendaftar</label>
                            <input type="text" id="nama_pendaftar" name="nama_pendaftar" class="form-input"
                                value="{{ old('nama_pendaftar') }}" autocomplete="name" maxlength="255" required>
                        </div>
                        <button type="submit" class="btn btn-secondary w-full">Buka WhatsApp</button>
                    </form>
                </details>

                <p class="mt-5 pt-5 border-t border-outline-variant text-center text-body-sm text-on-surface-variant">
                    Belum punya akun?
                    <a href="{{ route('register') }}" class="font-semibold text-primary underline">Daftar sekarang</a>
                </p>
            </div>
        </div>
    </section>
@endsection
