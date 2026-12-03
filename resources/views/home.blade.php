@extends('layouts.public')

@section('title', 'Penerimaan Mahasiswa Baru ' . $periodYear . '/' . ($periodYear + 1))
@section('meta_description', 'Jadwal, biaya, dan pendaftaran mahasiswa baru STIT Mambaul Hikmah untuk S1 Pendidikan Agama Islam dan S1 Pendidikan Bahasa Arab.')

@section('preloader')
    @include('partials.pmb-preloader')
@endsection

@section('content')
    <section class="pmb-hero px-4 md:px-10" aria-labelledby="hero-heading">
        <div class="pmb-hero-inner max-w-[1280px] mx-auto">
            <div class="pmb-hero-copy">
                <p class="pmb-eyebrow">Tahun akademik {{ $periodYear }}/{{ $periodYear + 1 }}</p>
                <h1 id="hero-heading">Penerimaan <span>Mahasiswa Baru</span></h1>
                <p class="mt-4 text-body-lg text-white/85">STIT Mambaul Hikmah, Tegal. Pilih S1 Pendidikan Agama Islam atau S1 Pendidikan Bahasa Arab dan ikuti seleksi sesuai jadwal gelombang.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ $registrationUrl }}" class="btn pmb-button-gold">
                        {{ $isPreview ? 'Lihat Jadwal' : 'Daftar Sekarang' }}
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="#prodi" class="btn pmb-button-ghost">Lihat 2 Program Studi</a>
                </div>
            </div>
            <figure class="pmb-hero-photo">
                <img src="{{ asset('img/gambar.png') }}" alt="Gedung kampus STIT Mambaul Hikmah" fetchpriority="high">
                <figcaption>Tegalwangi, Talang, Kabupaten Tegal</figcaption>
            </figure>
        </div>
    </section>

    <nav class="pmb-quick-links px-4 md:px-10" aria-label="Panduan PMB">
        <div class="max-w-[1280px] mx-auto grid grid-cols-2 md:grid-cols-4 gap-3">
            @foreach (['#prodi' => 'Program Studi', '#alur' => 'Alur Pendaftaran', '#jadwal' => 'Jadwal & Biaya', '#kontak' => 'Kontak PMB'] as $url => $label)
                <a href="{{ $url }}">
                    <span>{{ $label }}</span>
                    <span aria-hidden="true">↗</span>
                </a>
            @endforeach
        </div>
    </nav>

    <section class="pmb-section px-4 md:px-10" id="prodi" aria-labelledby="prodi-heading">
        <div class="max-w-[1280px] mx-auto">
            <h2 class="pmb-section-title mb-3" id="prodi-heading">Program Studi</h2>
            <p class="text-on-surface-variant mb-7">STIT Mambaul Hikmah membuka dua program sarjana.</p>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ([
                    'pai' => 'Pelajari dasar-dasar pendidikan Islam dan metode pembelajaran Pendidikan Agama Islam.',
                    'pba' => 'Kembangkan kemampuan berbahasa Arab dan pelajari metode pengajarannya.',
                ] as $code => $description)
                    <article class="pmb-program" data-animate data-delay="{{ $loop->index * 100 }}ms">
                        <span class="pmb-program-icon" aria-hidden="true">{{ strtoupper($code) }}</span>
                        <div>
                            <h3>{{ \App\Models\Pendaftaran::PRODI[$code] }}</h3>
                            <p class="mt-2 text-on-surface-variant">{{ $description }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="pmb-section pmb-steps px-4 md:px-10" id="alur" aria-labelledby="alur-heading">
        <div class="max-w-[1280px] mx-auto">
            <h2 class="pmb-section-title mb-7" id="alur-heading">Alur Pendaftaran</h2>
            <ol class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Isi formulir', 'Siapkan NIK, email, dan nomor WhatsApp aktif. Pilih PAI atau PBA.'],
                    ['Masuk dan bayar', 'Gunakan Nomor Registrasi dari WhatsApp untuk masuk, lalu unggah bukti pembayaran.'],
                    ['Ikuti tes masuk', 'Lengkapi berkas sesuai petunjuk di portal dan ikuti tes pada tanggal gelombang Anda.'],
                    ['Cek hasil dan daftar ulang', 'Lihat pengumuman dan lakukan daftar ulang jika dinyatakan lulus.'],
                ] as [$title, $description])
                    <li class="pmb-step" data-animate data-delay="{{ $loop->index * 70 }}ms">
                        <span class="pmb-step-number" aria-hidden="true">{{ $loop->iteration }}</span>
                        <h3 class="font-bold my-2">{{ $title }}</h3>
                        <p class="text-body-sm text-on-surface-variant">{{ $description }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Jadwal Pendaftaran --}}
    <section class="pmb-section pmb-schedule px-4 md:px-10" id="jadwal" aria-labelledby="jadwal-heading">
        <div class="max-w-[1280px] mx-auto">
            <h2 class="pmb-section-title mb-7" id="jadwal-heading">Jadwal PMB {{ $periodYear }}/{{ $periodYear + 1 }}</h2>
            @if ($isPreview)
                <p class="text-body-md text-on-surface-variant mb-5">Pendaftaran periode ini belum diaktifkan.</p>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @forelse ($waves as $wave)
                    <div class="card pmb-wave rounded-2xl" data-animate>
                        <h3 class="text-h3 text-on-surface mb-4">Gelombang {{ $wave->number }}</h3>
                        <dl class="space-y-3 text-body-md">
                            <div>
                                <dt class="text-label-md text-on-surface">Pendaftaran</dt>
                                <dd class="text-on-surface-variant">{{ Carbon\CarbonImmutable::parse($wave->starts_on)->locale('id')->isoFormat('DD MMMM') }} – {{ Carbon\CarbonImmutable::parse($wave->ends_on)->locale('id')->isoFormat('DD MMMM YYYY') }}</dd>
                            </div>
                            <div>
                                <dt class="text-label-md text-on-surface">Biaya Pendaftaran</dt>
                                <dd class="text-on-surface-variant">{{ 'Rp' . number_format($wave->fee, 0, ',', '.') }}</dd>
                            </div>
                            <div>
                                <dt class="text-label-md text-on-surface">Tes Masuk</dt>
                                <dd class="text-on-surface-variant">{{ Carbon\CarbonImmutable::parse($wave->test_on)->locale('id')->isoFormat('DD MMMM YYYY') }}</dd>
                            </div>
                            <div>
                                <dt class="text-label-md text-on-surface">Pengumuman Hasil Tes</dt>
                                <dd class="text-on-surface-variant">{{ Carbon\CarbonImmutable::parse($wave->results_on)->locale('id')->isoFormat('DD MMMM YYYY') }}</dd>
                            </div>
                            <div>
                                <dt class="text-label-md text-on-surface">Daftar Ulang</dt>
                                <dd class="text-on-surface-variant">{{ Carbon\CarbonImmutable::parse($wave->reenroll_starts_on)->locale('id')->isoFormat('DD MMMM') }} – {{ Carbon\CarbonImmutable::parse($wave->reenroll_ends_on)->locale('id')->isoFormat('DD MMMM YYYY') }}</dd>
                            </div>
                        </dl>
                    </div>
                @empty
                    <p class="text-body-md text-on-surface-variant md:col-span-3">Jadwal gelombang belum diumumkan.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="pmb-section px-4 md:px-10" id="faq" aria-labelledby="faq-heading">
        <div class="max-w-[1280px] mx-auto grid gap-6 md:grid-cols-3">
            <div>
                <h2 class="pmb-section-title" id="faq-heading">Pertanyaan Umum</h2>
                <a class="mt-4 inline-block text-primary font-semibold underline" href="#kontak">Hubungi panitia PMB</a>
            </div>
            <div class="space-y-3 md:col-span-2">
                @foreach ([
                    ['Apa yang perlu saya siapkan untuk mendaftar?', 'Siapkan NIK, email, dan nomor WhatsApp aktif. Setelah pembayaran diverifikasi, ikuti petunjuk kelengkapan berkas di portal pendaftar.'],
                    ['Berapa biaya pendaftaran?', 'Biaya mengikuti gelombang saat Anda mendaftar. Nominalnya tersedia di bagian jadwal dan akan tampil di halaman pembayaran setelah Anda masuk.'],
                    ['Bagaimana jika Nomor Registrasi belum diterima?', 'Pilih Kirim ulang Nomor Registrasi di halaman login, isi nama pendaftar, lalu kirim pesan yang sudah disiapkan ke panitia melalui WhatsApp.'],
                ] as [$question, $answer])
                    <details class="pmb-question">
                        <summary>{{ $question }} <span class="pmb-chevron" aria-hidden="true"></span></summary>
                        <p class="px-5 pb-5 text-body-sm text-on-surface-variant">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
@endsection
