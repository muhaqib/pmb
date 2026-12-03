<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminAccountController extends Controller
{
    public function index()
    {
        $admins = User::where('role', 'admin')->orderBy('name')->paginate(15);

        return view('admin.accounts.index', compact('admins'));
    }

    public function create()
    {
        return view('admin.accounts.form', ['account' => null, 'profile' => false]);
    }

    public function store(Request $request)
    {
        $data = $this->validateAccount($request);
        User::create([...$data, 'role' => 'admin']);

        return redirect()->route('admin.akun.index')->with('success', 'Akun admin berhasil ditambahkan.');
    }

    public function edit(Request $request, int $akun)
    {
        $account = $this->findAdmin($akun);
        if ($account->is($request->user())) {
            return redirect()->route('admin.profil.edit');
        }

        return view('admin.accounts.form', ['account' => $account, 'profile' => false]);
    }

    public function update(Request $request, int $akun)
    {
        $account = $this->findAdmin($akun);
        abort_if($account->is($request->user()), 403);
        $this->saveAccount($request, $account);

        return redirect()->route('admin.akun.index')->with('success', 'Akun admin berhasil diperbarui.');
    }

    public function destroy(Request $request, int $akun)
    {
        DB::transaction(function () use ($request, $akun) {
            $admins = User::where('role', 'admin')->whereIn('id', [$request->user()->id, $akun])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            abort_unless($admins->has($request->user()->id), 403);
            abort_unless($admins->has($akun), 404);
            abort_if($request->user()->id === $akun, 403);

            $admins[$akun]->delete();
        }, 3);

        return redirect()->route('admin.akun.index')->with('success', 'Akun admin berhasil dihapus.');
    }

    public function editProfile(Request $request)
    {
        return view('admin.accounts.form', ['account' => $request->user(), 'profile' => true]);
    }

    public function updateProfile(Request $request)
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        $this->saveAccount($request, $request->user());
        $request->session()->regenerate();

        return redirect()->route('admin.profil.edit')->with('success', 'Profil admin berhasil diperbarui.');
    }

    private function findAdmin(int $id): User
    {
        return User::where('role', 'admin')->findOrFail($id);
    }

    private function validateAccount(Request $request, ?User $account = null): array
    {
        $email = Rule::unique('users');
        if ($account) {
            $email->ignore($account);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', $email],
            'password' => [$account ? 'nullable' : 'required', 'confirmed', 'max:72', Password::min(10)],
        ]);
    }

    private function saveAccount(Request $request, User $account): void
    {
        $data = $this->validateAccount($request, $account);
        if (filled($data['password'] ?? null)) {
            $account->setRememberToken(null);
        } else {
            unset($data['password']);
        }

        $account->fill($data)->save();
    }
}
