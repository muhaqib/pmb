@extends('layouts.app')

@section('title', 'Pendaftaran Mahasiswa Baru')

@push('styles')
<style>
    .pmb-page { min-height: 100vh; padding: 24px 16px; background: var(--pmb-cream); color: #344054; }
    .pmb-card { max-width: 800px; margin: 0 auto; overflow: hidden; border-radius: 22px; background: white; box-shadow: 0 16px 42px #102d2318; }
    .pmb-tracker { --progress: 0%; display: grid; grid-template-columns: repeat(4, 1fr); position: relative; padding: 22px 3% 17px; text-align: center; background: var(--pmb-mist); }
    .pmb-tracker::before { content: ''; position: absolute; top: 39px; left: 14.75%; right: 14.75%; height: 2px; background: linear-gradient(to right, var(--color-primary) var(--progress), #ced4d9 var(--progress)); }
    .pmb-tracker li { position: relative; color: #667085; font-size: 13px; font-weight: 700; }
    .pmb-tracker li span { display: grid; place-items: center; width: 35px; height: 35px; margin: 0 auto 6px; border-radius: 50%; background: #d1d5db; color: #344054; }
    .pmb-tracker li.done { color: var(--color-primary); }
    .pmb-tracker li.done span { background: var(--color-primary); color: white; }
    .pmb-tracker li[aria-current="step"] { color: var(--pmb-forest); }
    .pmb-tracker li[aria-current="step"] span { background: var(--pmb-forest); color: white; box-shadow: 0 0 0 4px var(--pmb-gold); }
    .pmb-progress { height: 4px; background: var(--pmb-sand); }
    .pmb-progress span { display: block; height: 100%; background: var(--pmb-gold); transition: width .3s ease; }
    .pmb-heading { padding: 20px 32px; display: flex; align-items: center; gap: 14px; background: var(--pmb-forest); color: white; }
    .pmb-heading h1 { color: inherit; font-size: clamp(17px, 4vw, 21px); font-weight: 800; }
    .pmb-heading p { color: var(--pmb-mist); font-size: 14px; }
    .pmb-register-brand {
        display: flex; align-items: center; justify-content: center; gap: 12px;
        padding: 20px 16px; color: var(--pmb-forest); font-weight: 800;
    }
    .pmb-register-brand img { width: 38px; height: auto; }
    .pmb-register-title { margin: 0; padding: 0 12px 16px; text-align: center; font-weight: 700; }
    .pmb-register-context { margin: -6px 0 16px; text-align: center; color: var(--color-on-surface-variant); }
    @media (prefers-reduced-motion: no-preference) {
        .pmb-card, #register-form section:not([hidden]) { animation: pmb-enter .32s ease-out both; }
    }
    .pmb-content { padding: clamp(16px, 4vw, 32px); }
    .pmb-content > * + * { margin-top: 24px; }
    .pmb-note, .pmb-summary, .pmb-terms { border-radius: 12px; padding: 18px 22px; }
    .pmb-note { background: var(--pmb-mist); color: var(--pmb-forest); border-left: 5px solid var(--pmb-forest); }
    .pmb-note ul { list-style: disc; padding-left: 20px; }
    .pmb-label { display: block; margin-bottom: 7px; text-transform: uppercase; font-size: 14px; font-weight: 800; letter-spacing: .035em; }
    .pmb-label b { color: #b42318; }
    .pmb-input { width: 100%; border: 2px solid #dce0e4; border-radius: 12px; min-height: 56px; padding: 12px 16px; background: white; }
    .pmb-content small { display: block; margin-top: 5px; color: #546174; }
    .pmb-options, .pmb-summary dl { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .pmb-option { position: relative; cursor: pointer; }
    .pmb-option:last-child:nth-child(odd) { grid-column: 1 / -1; }
    .pmb-option input { position: absolute; width: 1px; height: 1px; opacity: 0; }
    .pmb-option-body { display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; height: 100%; min-height: 106px; padding: 14px 6px; border: 2px solid #dce0e4; border-radius: 12px; }
    .pmb-option-body .material-symbols-outlined { margin-bottom: 6px; font-size: 32px; color: #667085; }
    .pmb-option input:checked + span { border-color: var(--pmb-forest); background: var(--pmb-mist); }
    .pmb-option input:focus-visible + span, .pmb-card :is(button, a, input, select, summary):focus-visible { outline: 2px solid var(--color-primary); outline-offset: 2px; }
    .pmb-actions { display: flex; gap: 12px; }
    .pmb-actions button { min-height: 54px; border-radius: 12px; font-weight: 800; padding: 8px 14px; cursor: pointer; line-height: 1.25; }
    .pmb-next { flex: 1; background: var(--pmb-forest); color: white; }
    .pmb-next:hover { background: var(--pmb-forest-dark); }
    .pmb-back { border: 2px solid #dce0e4; }
    .pmb-summary, .pmb-terms { background: var(--pmb-cream); border: 2px solid #e0e3e7; }
    .pmb-summary h2, .pmb-summary dt { font-size: 12px; font-weight: 800; text-transform: uppercase; color: #546174; }
    .pmb-summary dd { font-weight: 700; overflow-wrap: anywhere; }
    .pmb-terms summary { cursor: pointer; font-weight: 800; }
    .pmb-check { display: flex; align-items: flex-start; gap: 10px; }
    .pmb-check input { margin-top: 4px; width: 17px; height: 17px; flex-shrink: 0; accent-color: var(--pmb-forest); }
    .pmb-edit { display: block; margin-left: auto; cursor: pointer; }
    .pmb-link { color: var(--pmb-forest); text-decoration: underline; font-weight: 700; }
    .pmb-errors, .pmb-message { padding: 12px 18px; background: #fff1f1; color: #9b201a; }
    @media(max-width: 420px) {
        .pmb-heading { padding-inline: 16px; }
        .pmb-tracker li { font-size: 11px; }
        .pmb-note, .pmb-summary, .pmb-terms { padding-inline: 12px; }
    }
</style>
@endpush

@section('body')
@php
    $steps = [
        ['Data Diri', 'Informasi identitas pendaftar', 'person'],
        ['Kontak', 'Email dan nomor WhatsApp aktif', 'call'],
        ['Program Studi', 'Pilih program dan kategori pendaftar', 'school'],
        ['Konfirmasi', 'Periksa data dan setujui ketentuan', 'task_alt'],
    ];
    $genders = ['L' => 'Laki-laki', 'P' => 'Perempuan'];
    $programs = \App\Models\Pendaftaran::PRODI;
    $categories = \App\Models\User::KATEGORI_PENDAFTAR;
    $categoryDetails = [
        'santri' => ['menu_book', ' '],
        'alumni' => ['school', ' '],
        'pengurus' => ['workspace_premium', ' '],
        'umum' => ['group', ' '],
        'kerja_sama' => ['link', ' '],
    ];
    $initialStep = match (true) {
        $errors->hasAny(['nama_lengkap', 'nik', 'jenis_kelamin']) => 0,
        $errors->hasAny(['email', 'no_hp']) => 1,
        $errors->hasAny(['prodi', 'kategori']) => 2,
        $errors->any() => 3,
        default => 0,
    };
@endphp
<main class="pmb-brand pmb-page">
    <div class="pmb-card">
        <a class="pmb-register-brand" href="{{ route('home') }}">
            <img src="{{ asset('img/logostit.png') }}" alt="" width="38" height="38">
            STIT Mambaul Hikmah
        </a>
        <p class="pmb-register-title">Pendaftaran {{ $periodYear }}/{{ $periodYear + 1 }}</p>
        @if ($registrationClosed)
            <p class="pmb-message text-center" role="status">Saat ini tidak ada gelombang pendaftaran yang dibuka.</p>
            <a class="btn btn-secondary" href="{{ route('home') }}#jadwal">Lihat Jadwal PMB</a>
        @else
            @if ($wave)
                <p class="pmb-register-context">Gelombang {{ $wave->number }} · Biaya Rp{{ number_format($wave->fee, 0, ',', '.') }}</p>
            @endif
        <ol class="pmb-tracker" aria-label="Tahapan pendaftaran">
            @foreach ($steps as [$label])
                <li><span aria-hidden="true">{{ $loop->iteration }}</span>{{ $label }}</li>
            @endforeach
        </ol>
        <div class="pmb-progress" aria-hidden="true"><span></span></div>

        @if ($errors->any())
            <ul class="pmb-errors list-disc list-inside" role="alert">
                @foreach (array_unique($errors->all()) as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <noscript><p class="pmb-message">Aktifkan JavaScript untuk mengisi formulir bertahap.</p></noscript>

        <form id="register-form" method="POST" action="{{ route('register') }}" data-initial-step="{{ $initialStep }}" novalidate>
            @csrf
            <input type="hidden" name="period_year" value="{{ $periodYear }}">
            <input type="hidden" name="wave_number" value="{{ $wave->number ?? 1 }}">
            @foreach ($steps as [$title, $description, $icon])
                <section data-step="{{ $loop->index }}" {{ $loop->index === $initialStep ? '' : 'hidden' }}>
                    <header class="pmb-heading">
                        <span class="material-symbols-outlined" aria-hidden="true">{{ $icon }}</span>
                        <div>
                            <h1 tabindex="-1">Langkah {{ $loop->iteration }} — {{ $title }}</h1>
                            <p>{{ $description }}</p>
                        </div>
                    </header>
                    <div class="pmb-content">
                        @if ($loop->index === 0)
                            <aside class="pmb-note">
                                <strong>Panduan Pengisian</strong>
                                <ul class="mt-2 space-y-1">
                                    <li>Lengkapi semua kolom bertanda bintang.</li>
                                    <li>Gunakan nama sesuai KTP atau ijazah.</li>
                                    <li>Siapkan email aktif dan nomor WhatsApp untuk menerima Nomor Registrasi.</li>
                                    <li>Pilih program studi dan kategori sesuai status Anda.</li>
                                </ul>
                            </aside>
                            <div>
                                <label class="pmb-label" for="nama_lengkap">Nama Lengkap <b>*</b></label>
                                <input class="pmb-input" id="nama_lengkap" name="nama_lengkap" autocomplete="name" placeholder="Sesuai KTP atau ijazah" value="{{ old('nama_lengkap') }}" maxlength="255" required>
                                <small>Tuliskan nama lengkap tanpa singkatan.</small>
                            </div>
                            <div>
                                <label class="pmb-label" for="nik">NIK <b>*</b></label>
                                <input class="pmb-input" type="text" id="nik" name="nik" inputmode="numeric" pattern="[0-9]{16}"
                                       minlength="16" maxlength="16" value="{{ old('nik') }}" placeholder="16 digit NIK" aria-describedby="nik-help" required>
                                <small id="nik-help">Masukkan NIK sesuai KTP atau Kartu Keluarga.</small>
                            </div>
                            <fieldset>
                                <legend class="pmb-label">Jenis Kelamin <b>*</b></legend>
                                <div class="pmb-options">
                                    @foreach ($genders as $value => $label)
                                        <label class="pmb-option">
                                            <input type="radio" name="jenis_kelamin" value="{{ $value }}" @checked(old('jenis_kelamin') === $value) required>
                                            <span class="pmb-option-body">
                                                <span class="material-symbols-outlined" aria-hidden="true">{{ $value === 'L' ? 'male' : 'female' }}</span>
                                                <strong>{{ $label }}</strong>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @elseif ($loop->index === 1)
                            <aside class="pmb-note">
                                <strong>Informasi Penting</strong>
                                <p class="mt-2">Nomor Registrasi akan dikirim melalui WhatsApp. Gunakan Nomor Registrasi bersama email atau nomor HP untuk masuk.</p>
                            </aside>
                            <div>
                                <label class="pmb-label" for="email">Email Aktif <b>*</b></label>
                                <input class="pmb-input" type="email" id="email" name="email" autocomplete="email" placeholder="nama@email.com" value="{{ old('email') }}" maxlength="255" required>
                            </div>
                            <div>
                                <label class="pmb-label" for="no_hp">Nomor WhatsApp <b>*</b></label>
                                <input class="pmb-input" type="tel" id="no_hp" name="no_hp" autocomplete="tel" placeholder="081234567890" value="{{ old('no_hp') }}" maxlength="24" aria-describedby="phone-help" required>
                                <small id="phone-help">Gunakan nomor Indonesia yang aktif, dengan awalan 08 atau +628.</small>
                            </div>
                        @elseif ($loop->index === 2)
                            <div>
                                <label class="pmb-label" for="prodi">Program Studi <b>*</b></label>
                                <select class="pmb-input" id="prodi" name="prodi" required>
                                    <option value="">— Pilih Program Studi —</option>
                                    @foreach ($programs as $value => $label)
                                        <option value="{{ $value }}" @disabled($programAvailability[$value]['full']) @selected(old('prodi') === $value && !$programAvailability[$value]['full'])>{{ $label }}{{ $programAvailability[$value]['full'] ? ' — Kuota penuh' : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <fieldset>
                                <legend class="pmb-label">Kategori Pendaftar <b>*</b></legend>
                                <div class="pmb-options">
                                    @foreach ($categories as $value => $label)
                                        <label class="pmb-option">
                                            <input type="radio" name="kategori" value="{{ $value }}" @checked(old('kategori') === $value) required>
                                            <span class="pmb-option-body">
                                                <span class="material-symbols-outlined" aria-hidden="true">{{ $categoryDetails[$value][0] }}</span>
                                                <strong>{{ $label }}</strong>
                                                <small>{{ $categoryDetails[$value][1] }}</small>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @else
                            <div class="pmb-summary">
                                <h2 class="mb-3">Ringkasan Data Pendaftaran</h2>
                                <dl>
                                    @foreach (['nama_lengkap' => 'Nama Lengkap', 'nik' => 'NIK', 'jenis_kelamin' => 'Jenis Kelamin', 'email' => 'Email', 'no_hp' => 'No. WhatsApp', 'prodi' => 'Program Studi', 'kategori' => 'Kategori'] as $name => $label)
                                        <div><dt>{{ $label }}</dt><dd data-summary="{{ $name }}"></dd></div>
                                    @endforeach
                                </dl>
                            </div>
                            <button class="pmb-link pmb-edit" type="button" data-go="0">Edit data</button>
                            <details class="pmb-terms" id="terms-info">
                                <summary>Syarat &amp; Ketentuan PMB STIT Mambaul Hikmah</summary>
                                <p class="mt-3">Data pendaftaran digunakan untuk pembuatan akun, komunikasi dengan pendaftar, dan administrasi seleksi. Pendaftar bertanggung jawab atas kebenaran data dan mengikuti tahapan seleksi sesuai petunjuk panitia PMB.</p>
                            </details>
                            <label class="pmb-check">
                                <input type="checkbox" name="terms" value="1" @checked(old('terms')) required>
                                <span>Saya telah membaca dan menyetujui ketentuan pendaftaran dan penggunaan data di atas.</span>
                            </label>
                            <label class="pmb-check">
                                <input type="checkbox" name="data_accurate" value="1" @checked(old('data_accurate')) required>
                                <span>Saya menyatakan bahwa data yang saya masukkan benar dan dapat dipertanggungjawabkan.</span>
                            </label>
                            <label class="pmb-check">
                                <input type="checkbox" name="selection_agreement" value="1" @checked(old('selection_agreement')) required>
                                <span>Saya bersedia mengikuti seluruh tahapan seleksi PMB.</span>
                            </label>
                        @endif

                        <div class="pmb-actions">
                            @unless ($loop->first)
                                <button type="button" class="pmb-back" data-go="{{ $loop->index - 1 }}">← Kembali</button>
                            @endunless
                            @if ($loop->last)
                                <button type="submit" class="pmb-next">✓ Daftar Sekarang</button>
                            @else
                                <button type="button" class="pmb-next" data-next>Lanjut ke {{ $steps[$loop->index + 1][0] }} →</button>
                            @endif
                        </div>
                        @if ($loop->last)
                            <p class="text-center text-sm">Sudah punya akun? <a class="pmb-link" href="{{ route('login') }}">Login di sini</a></p>
                        @endif
                    </div>
                </section>
            @endforeach
        </form>
        @endif
    </div>
    <p class="mt-5 text-center text-sm"><a class="pmb-link" href="{{ route('home') }}">Kembali ke Beranda</a></p>
</main>

@unless ($registrationClosed)
@push('scripts')
<script>
    const form = document.querySelector('#register-form');
    const steps = [...form.querySelectorAll('[data-step]')];
    const tracker = document.querySelector('.pmb-tracker');
    const progress = document.querySelector('.pmb-progress span');
    const labels = @json(['jenis_kelamin' => $genders, 'prodi' => $programs, 'kategori' => $categories]);
    let currentStep = Number(form.dataset.initialStep);

    function showStep(index, focusHeading = true) {
        currentStep = index;
        steps.forEach((section, i) => {
            section.hidden = i !== index;
            const item = tracker.children[i];
            item.classList.toggle('done', i < index);
            item.querySelector('span').textContent = i < index ? '✓' : i + 1;
            if (i === index) {
                item.setAttribute('aria-current', 'step');
            } else {
                item.removeAttribute('aria-current');
            }
        });
        tracker.style.setProperty('--progress', `${index / (steps.length - 1) * 100}%`);
        progress.style.width = `${(index + 1) / steps.length * 100}%`;

        if (index === steps.length - 1) {
            form.querySelectorAll('[data-summary]').forEach((item) => {
                const field = item.dataset.summary;
                const value = form.elements[field].value.trim();
                item.textContent = labels[field]?.[value] ?? (value || '—');
            });
        }

        if (focusHeading) {
            steps[index].querySelector('h1').focus({ preventScroll: true });
            tracker.scrollIntoView({ block: 'start' });
        }
    }

    function firstInvalid(section) {
        const phone = form.elements.no_hp;
        const number = phone.value.replace(/[\s().-]+/g, '');
        phone.setCustomValidity(number && !/^(?:0|\+?62)8[0-9]{8,12}$/.test(number)
            ? 'Masukkan nomor WhatsApp Indonesia yang valid.'
            : '');
        return [...section.querySelectorAll('input, select')].find((field) => !field.validity.valid);
    }

    function continueStep() {
        const invalid = firstInvalid(steps[currentStep]);
        if (invalid) {
            invalid.reportValidity();
            return;
        }
        showStep(currentStep + 1);
    }

    form.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        if (button?.hasAttribute('data-next')) {
            continueStep();
        } else if (button?.hasAttribute('data-go')) {
            showStep(Number(button.dataset.go));
        }
    });

    form.addEventListener('submit', (event) => {
        if (currentStep < steps.length - 1) {
            event.preventDefault();
            continueStep();
            return;
        }

        for (const [index, step] of steps.entries()) {
            const invalid = firstInvalid(step);
            if (invalid) {
                event.preventDefault();
                showStep(index);
                invalid.reportValidity();
                return;
            }
        }
        form.querySelector('button[type="submit"]').disabled = true;
    });

    window.addEventListener('pageshow', () => {
        form.querySelector('button[type="submit"]').disabled = false;
    });
    showStep(currentStep, false);
</script>
@endpush
@endunless
@endsection
