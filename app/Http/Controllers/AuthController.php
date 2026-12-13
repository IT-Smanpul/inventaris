<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View
    {
        $error    = session('error', $request->query('msg', ''));
        $success  = session('success', '');
        $tab      = session('tab', $request->query('tab', 'login'));
        $sel_role = session('sel_role', 'murid');

        return view('auth.login', compact('error', 'success', 'tab', 'sel_role'));
    }

    public function submit(Request $request): RedirectResponse|View
    {
        $error    = '';
        $success  = '';
        $tab      = $request->input('tab', 'login');
        $sel_role = $request->input('role', 'murid');

        if ($request->has('daftar') || $tab === 'daftar') {
            $tab         = 'daftar';
            $id_pengguna = trim((string) $request->input('id_pengguna', ''));
            $nama        = trim((string) $request->input('nama', ''));
            $email       = trim((string) $request->input('email', ''));
            $username    = trim((string) $request->input('reg_username', ''));
            $password    = trim((string) $request->input('reg_password', ''));
            $confirm     = trim((string) $request->input('reg_confirm', ''));
            $role        = in_array($sel_role, ['murid', 'guru', 'tendik'], true) ? $sel_role : 'murid';
            $label_id    = ($role === 'murid') ? 'NIS' : 'NIP';

            if ($id_pengguna === '' || $nama === '' || $username === '' || $password === '') {
                $error = "Semua field wajib diisi termasuk $label_id.";
            } elseif (!ctype_digit($id_pengguna)) {
                $error = "$label_id hanya boleh berisi angka.";
            } elseif ($password !== $confirm) {
                $error = 'Password dan konfirmasi password tidak cocok.';
            } elseif (strlen($password) < 6) {
                $error = 'Password minimal 6 karakter.';
            } else {
                $cek_id = Pengguna::where('id_pengguna', $id_pengguna)->exists();
                $cek_un = Pengguna::where('username', $username)->exists();

                if ($cek_id) {
                    $error = "$label_id sudah terdaftar di sistem.";
                } elseif ($cek_un) {
                    $error = 'Username sudah digunakan. Pilih yang lain.';
                } else {
                    Pengguna::create([
                        'id_pengguna' => $id_pengguna,
                        'nama'        => $nama,
                        'email'       => $email,
                        'username'    => $username,
                        'password'    => Hash::make($password),
                        'role'        => $role,
                        'status'      => 'pending',
                    ]);
                    $success  = 'Pendaftaran berhasil! Akun kamu sedang menunggu persetujuan admin.';
                    $tab      = 'login';
                    $sel_role = 'murid';
                }
            }

            return view('auth.login', compact('error', 'success', 'tab', 'sel_role'));
        }

        // Proses Login
        $username = trim((string) $request->input('username', ''));
        $password = trim((string) $request->input('password', ''));

        $data = Pengguna::where('username', $username)->first();

        if ($data) {
            $status = $data->status ?? 'aktif';
            if ($status === 'pending') {
                $error = 'Akun kamu masih menunggu persetujuan admin. Hubungi admin sekolah untuk aktivasi.';
                $tab   = 'login';
            } elseif ($status === 'nonaktif') {
                $error = 'Akun kamu telah dinonaktifkan. Hubungi admin sekolah.';
                $tab   = 'login';
            } else {
                $pass_ok = false;
                if (password_verify($password, $data->password)) {
                    $pass_ok = true;
                } elseif ($data->password === $password) {
                    $data->password = Hash::make($password);
                    $data->save();
                    $pass_ok = true;
                }

                if ($pass_ok) {
                    $request->session()->put([
                        'id_pengguna' => $data->id_pengguna,
                        'nama'        => $data->nama,
                        'role'        => $data->role,
                        'status'      => $data->status,
                    ]);

                    return redirect()->route($data->role === 'admin' ? 'admin.dashboard' : 'user.dashboard');
                }

                $error = 'Username atau password salah. Silakan coba lagi.';
                $tab   = 'login';
            }
        } else {
            $error = 'Username atau password salah. Silakan coba lagi.';
            $tab   = 'login';
        }

        return view('auth.login', compact('error', 'success', 'tab', 'sel_role'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

