<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Support\FonnteToken;
use App\Support\PmbSettings;
use App\Models\Pendaftaran;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'registration_number' => ['required', 'string', 'max:64'],
        ]);

        $number = strtoupper($data['registration_number']);
        $user = $this->matchingApplicants($data['identifier'])->first(
            fn (User $user) => hash_equals($this->loginNumber($user), $number)
        );

        if (!$user) {
            return back()->withErrors([
                'identifier' => 'Email, nomor HP, atau Nomor Registrasi tidak cocok.',
            ])->onlyInput('identifier');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function resendRegistrationNumber(Request $request)
    {
        $data = $request->validate([
            'nama_pendaftar' => ['required', 'string', 'max:255'],
        ], [], ['nama_pendaftar' => 'nama pendaftar']);

        $message = "assalamualaikum ustadz atas nama : {$data['nama_pendaftar']} ingin meminta Nomor Registrasi Ulang";

        return redirect()->away('https://wa.me/62882005266580?text=' . rawurlencode($message));
    }

    private function matchingApplicants(string $identifier)
    {
        $phone = $this->normalizePhone($identifier);
        $query = User::with('pendaftaran')->where('role', '!=', 'admin')->has('pendaftaran');

        if ($phone) {
            $local = '0' . substr($phone, 2);
            $query->whereIn('no_hp', [$phone, '+' . $phone, $local, $identifier]);
        } else {
            $query->where('email', $identifier);
        }

        return $query->get();
    }

    private function loginNumber(User $user): string
    {
        $number = $user->pendaftaran->no_pendaftaran;

        if (preg_match('/^PMB-\d{4}-\d+$/', $number)) {
            return 'PMB-' . strtoupper(substr(hash_hmac('sha256', $number, config('app.key')), 0, 16));
        }

        return $number;
    }

    private function normalizePhone(string $phone): ?string
    {
        $phone = preg_replace('/[\s().-]+/', '', $phone);

        if (!preg_match('/^(?:0|\+?62)(8[0-9]{8,12})$/', $phone, $matches)) {
            return null;
        }

        return '62' . $matches[1];
    }

    private function sendRegistrationNumber(User $user): bool
    {
        $phone = $this->normalizePhone($user->no_hp ?? '');
        $token = FonnteToken::current();

        if (!$phone || !$token) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->withHeaders(['Authorization' => $token])
                ->connectTimeout(3)
                ->timeout(8)
                ->post('https://api.fonnte.com/send', [
                    'target' => $phone,
                    'countryCode' => '0',
                    'message' => "PMB STIT Mambaul Hikmah\n\nAtas Nama {$user->name}\n\nMendapatkan Nomor Registrasi: " . $this->loginNumber($user)
                        . "\nGunakan bersama email atau nomor HP untuk masuk. Simpan nomor ini dan jangan bagikan kepada orang lain.",
                ]);

            return $response->successful() && $response->json('status') === true;
        } catch (ConnectionException) {
            return false;
        }
    }

    public function showAdminLogin()
    {
        return view('auth.login-admin');
    }

    public function adminLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            if (Auth::user()->role !== 'admin') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Akses ditolak. Halaman ini khusus untuk Administrator.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();
            return redirect()->intended('/admin/dashboard');
        }

        return back()->withErrors([
            'email' => 'Kredensial yang diberikan tidak cocok dengan data kami.',
        ])->onlyInput('email');
    }

    public function showRegister()
    {
        $year = PmbSettings::activeYear();

        $waves = PmbSettings::waves($year);

        $wave = PmbSettings::openWave($waves);

        return view('auth.register', [
            'programAvailability' => PmbSettings::prodi($year),
            'periodYear' => $year,
            'wave' => $wave,
            'registrationClosed' => $waves->isNotEmpty() && !$wave,
        ]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'period_year' => ['sometimes', 'required', 'integer'],
            'wave_number' => ['sometimes', 'required', 'integer'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nik' => ['bail', 'required', 'string', 'regex:/^[0-9]{16}$/D', 'unique:users,nik'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'no_hp' => ['bail', 'required', 'string', 'max:24', function ($attribute, $value, $fail) {
                if (!$this->normalizePhone($value)) {
                    $fail('Masukkan nomor WhatsApp Indonesia yang valid, misalnya 081234567890.');
                }
            }],
            'kategori' => ['required', Rule::in(array_keys(User::KATEGORI_PENDAFTAR))],
            'prodi' => ['required', Rule::in(array_keys(Pendaftaran::PRODI))],
            'terms' => ['accepted'],
            'data_accurate' => ['accepted'],
            'selection_agreement' => ['accepted'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.regex' => 'Masukkan NIK 16 digit sesuai KTP atau Kartu Keluarga.',
            'nik.unique' => 'NIK sudah terdaftar.',
            'email.unique' => 'Email sudah terdaftar. Silakan masuk atau kirim ulang Nomor Registrasi.',
            'accepted' => 'Centang seluruh persetujuan untuk menyelesaikan pendaftaran.',
        ]);

        $user = DB::transaction(function () use ($data) {
            $year = PmbSettings::activeYear(lock: true);
            if ((int) ($data['period_year'] ?? $year) !== $year) {
                throw ValidationException::withMessages([
                    'period_year' => 'Periode pendaftaran sudah berubah. Periksa tahun periode dan kirim kembali.',
                ]);
            }

            $waves = PmbSettings::waves($year);
            $wave = PmbSettings::openWave($waves);
            if ($waves->isNotEmpty() && !$wave) {
                throw ValidationException::withMessages(['wave_number' => 'Saat ini tidak ada gelombang pendaftaran yang dibuka.']);
            }
            if (isset($data['wave_number']) && (int) $data['wave_number'] !== (int) ($wave->number ?? 1)) {
                throw ValidationException::withMessages(['wave_number' => 'Gelombang pendaftaran sudah berubah. Periksa jadwal dan kirim kembali.']);
            }

            PmbSettings::reserveProdi($data['prodi'], $year);
            $registrationNumber = $this->newRegistrationNumber($year);

            $user = User::create([
                'name' => $data['nama_lengkap'],
                'nik' => $data['nik'],
                'email' => $data['email'],
                'no_hp' => $this->normalizePhone($data['no_hp']),
                'kategori' => $data['kategori'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'role' => 'calon_mahasiswa',
            ]);

            $user->setRelation('pendaftaran', $user->pendaftaran()->create([
                'period_year' => $year,
                'no_pendaftaran' => $registrationNumber,
                'prodi' => $data['prodi'],
                'gelombang' => (string) ($wave->number ?? 1),
                'registration_fee' => $wave->fee ?? 150000,
            ]));

            return $user;
        }, 3);

        $sent = $this->sendRegistrationNumber($user);

        return redirect()->route('login')->withInput(['identifier' => $user->email])->with(
            'status',
            $sent
                ? 'Pendaftaran berhasil. Permintaan pengiriman Nomor Registrasi diterima. Periksa pesan WhatsApp Anda. Jika anda tidak menerima pesan, silahkan hubungi admin.'
                : 'Pendaftaran berhasil. Nomor Registrasi belum dapat dikirim. Pilih Kirim ulang Nomor Registrasi untuk menghubungi panitia.'
        );
    }

    // Called while holding the active-period lock so concurrent sign-ups cannot pick the same number.
    private function newRegistrationNumber(int $year): string
    {
        $prefix = sprintf('PMB%02d', $year % 100);
        $used = Pendaftaran::where('no_pendaftaran', 'like', $prefix . '____')
            ->pluck('no_pendaftaran')
            ->map(fn (string $number) => (int) substr($number, -4))
            ->all();
        $available = array_values(array_diff(range(1, 9999), $used));

        if ($available === []) {
            throw ValidationException::withMessages([
                'period_year' => 'Nomor Registrasi untuk periode ini sudah habis. Silakan hubungi panitia PMB.',
            ]);
        }

        return $prefix . sprintf('%04d', $available[random_int(0, count($available) - 1)]);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
