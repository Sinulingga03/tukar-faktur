<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class UserController extends Controller
{
    public const ROLES = [
        'finance-admin' => 'Finance Admin: akses faktur, companies, dan data keuangan',
        'it-admin'      => 'IT Admin: kelola user dan konfigurasi sistem',
    ];

    public function index()
    {
        $users = User::orderBy('name')->get()->map(fn (User $u) => [
            'id'         => $u->id,
            'name'       => $u->name,
            'email'      => $u->email,
            'role'       => $u->role,
            'created_at' => $u->created_at?->format('d/m/Y H:i'),
        ]);

        return Inertia::render('Users/Index', [
            'users' => $users,
            'roles' => self::ROLES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email',
            'role'     => ['required', Rule::in(array_keys(self::ROLES))],
            'password' => 'required|string|min:8|confirmed',
        ], $this->messages());

        User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'role'     => $data['role'],
            'password' => $data['password'], // cast 'hashed' handles it
        ]);

        return redirect()->route('users.index')->with('success', "User {$data['email']} berhasil dibuat.");
    }

    public function update(Request $request, User $user)
    {
        $isSelf = $user->is($request->user());

        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role'     => [$isSelf ? 'nullable' : 'required', Rule::in(array_keys(self::ROLES))],
            'password' => 'nullable|string|min:8|confirmed',
        ], $this->messages());

        $fill = ['name' => $data['name'], 'email' => $data['email']];

        // Role akun sendiri tidak bisa diubah supaya it-admin tidak mengunci dirinya
        if (!$isSelf && !empty($data['role'])) {
            $fill['role'] = $data['role'];
        }

        if (!empty($data['password'])) {
            $fill['password'] = $data['password'];

            // Logout sesi lama user yang password-nya direset
            if (!$isSelf && config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        }

        $user->update($fill);

        return redirect()->route('users.index')->with('success', "User {$user->email} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Akun yang sedang kamu pakai tidak bisa dihapus.');
        }

        $email = $user->email;
        $user->delete();

        return redirect()->route('users.index')->with('success', "User {$email} dihapus.");
    }

    private function messages(): array
    {
        return [
            'name.required'      => 'Nama wajib diisi.',
            'email.required'     => 'Email wajib diisi.',
            'email.email'        => 'Format email tidak valid.',
            'email.unique'       => 'Email ini sudah dipakai user lain.',
            'role.required'      => 'Role wajib dipilih.',
            'role.in'            => 'Role tidak valid.',
            'password.required'  => 'Password wajib diisi.',
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ];
    }
}
