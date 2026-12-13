<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function index(Request $request): View
    {
        $id_pengguna = (string) $request->session()->get('id_pengguna');
        $nama_user   = $request->session()->get('nama', 'Pengguna');
        $role_user   = $request->session()->get('role', 'murid');

        $msg_success = session('msg_success', '');
        $msg_error   = session('msg_error', '');

        $userModel = Pengguna::findOrFail($id_pengguna);
        $user      = $userModel->toArray();

        $stat_total    = Peminjaman::where('id_pengguna', $id_pengguna)->count();
        $stat_aktif    = Peminjaman::where('id_pengguna', $id_pengguna)->whereIn('status', ['menunggu', 'dipinjam', 'menunggu_kembali'])->count();
        $stat_selesai  = Peminjaman::where('id_pengguna', $id_pengguna)->where('status', 'dikembalikan')->count();
        $stat_dipinjam = Peminjaman::where('id_pengguna', $id_pengguna)->where('status', 'dipinjam')->count();

        $role_labels = [
            'murid'  => 'Murid',
            'guru'   => 'Guru',
            'tendik' => 'Tenaga Kependidikan',
            'admin'  => 'Administrator',
        ];
        $role_label = $role_labels[$user['role']] ?? ucfirst($user['role']);
        $initials   = strtoupper(substr($user['nama'], 0, 1));

        return view('user.profil', compact(
            'id_pengguna',
            'nama_user',
            'role_user',
            'msg_success',
            'msg_error',
            'user',
            'stat_total',
            'stat_aktif',
            'stat_selesai',
            'stat_dipinjam',
            'role_label',
            'initials'
        ));
    }

    public function handle(Request $request): RedirectResponse
    {
        $id_pengguna = (string) $request->session()->get('id_pengguna');
        $userModel   = Pengguna::findOrFail($id_pengguna);

        if ($request->has('update_profil')) {
            $nama     = trim((string) $request->input('nama', ''));
            $email    = trim((string) $request->input('email', ''));
            $username = trim((string) $request->input('username', ''));

            if ($nama === '' || $username === '') {
                return redirect()->route('user.profil')->with('msg_error', 'Nama dan username wajib diisi.');
            }

            $dup = Pengguna::where('username', $username)
                ->where('id_pengguna', '!=', $id_pengguna)
                ->exists();

            if ($dup) {
                return redirect()->route('user.profil')->with('msg_error', "Username '$username' sudah digunakan oleh pengguna lain.");
            }

            $userModel->update([
                'nama'     => $nama,
                'email'    => $email,
                'username' => $username,
            ]);

            $request->session()->put('nama', $nama);

            return redirect()->route('user.profil')->with('msg_success', 'Profil berhasil diperbarui.');
        }

        if ($request->has('ganti_password')) {
            $pw_lama = (string) $request->input('pw_lama', '');
            $pw_baru = (string) $request->input('pw_baru', '');
            $pw_conf = (string) $request->input('pw_conf', '');

            if (!password_verify($pw_lama, $userModel->password) && $userModel->password !== $pw_lama) {
                return redirect()->route('user.profil')->with('msg_error', 'Password lama tidak sesuai.');
            }
            if (strlen($pw_baru) < 6) {
                return redirect()->route('user.profil')->with('msg_error', 'Password baru minimal 6 karakter.');
            }
            if ($pw_baru !== $pw_conf) {
                return redirect()->route('user.profil')->with('msg_error', 'Konfirmasi password baru tidak cocok.');
            }

            $userModel->update([
                'password' => Hash::make($pw_baru),
            ]);

            return redirect()->route('user.profil')->with('msg_success', 'Password berhasil diperbarui.');
        }

        return redirect()->route('user.profil');
    }
}

