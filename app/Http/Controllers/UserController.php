<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        return view('pages.users', ['users' => User::orderBy('name')->paginate(15)]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:admin,operator,customer'],
        ], [
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);
        $u = User::create($d);
        AuditLog::record('user.create', $u, ['role' => $u->role]);

        return back()->with('ok', 'Akun '.$u->name.' berhasil dibuat.');
    }

    public function update(Request $request, User $user)
    {
        $d = $request->validate(['role' => ['required', 'in:admin,operator,customer']]);
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['role' => 'Anda tidak bisa mengubah peran akun Anda sendiri.']);
        }
        $user->role = $d['role'];
        $user->save();
        AuditLog::record('user.role', $user, ['role' => $user->role]);

        return back()->with('ok', 'Peran '.$user->name.' diperbarui.');
    }
}
