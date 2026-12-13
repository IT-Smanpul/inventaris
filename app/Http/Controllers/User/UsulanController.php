<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\UsulanBarang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UsulanController extends Controller
{
    public function index(Request $request): View
    {
        $id_pengguna = (string) $request->session()->get('id_pengguna');
        $nama_user   = $request->session()->get('nama', 'Pengguna');
        $role_user   = $request->session()->get('role', 'murid');

        $msg_success = session('msg_success', $request->query('success', ''));
        $msg_error   = session('msg_error', $request->query('error', ''));
        $tab_aktif   = $request->query('tab', session('tab_aktif', 'form'));

        $st_total    = UsulanBarang::where('id_pengguna', $id_pengguna)->count();
        $st_menunggu = UsulanBarang::where('id_pengguna', $id_pengguna)->where('status', 'menunggu')->count();
        $st_setuju   = UsulanBarang::where('id_pengguna', $id_pengguna)->where('status', 'disetujui')->count();
        $st_tolak    = UsulanBarang::where('id_pengguna', $id_pengguna)->where('status', 'ditolak')->count();

        $riwayat_usulan = UsulanBarang::where('id_pengguna', $id_pengguna)
            ->orderBy('tanggal_usulan', 'desc')
            ->get()
            ->map(fn ($u) => $u->toArray())
            ->all();

        return view('user.usulan', compact(
            'id_pengguna',
            'nama_user',
            'role_user',
            'msg_success',
            'msg_error',
            'tab_aktif',
            'st_total',
            'st_menunggu',
            'st_setuju',
            'st_tolak',
            'riwayat_usulan'
        ));
    }

    public function handle(Request $request): RedirectResponse
    {
        $id_pengguna = (string) $request->session()->get('id_pengguna');

        if ($request->has('ajukan_usulan')) {
            $nama_barang    = trim((string) $request->input('nama_barang', ''));
            $urgensi        = trim((string) $request->input('urgensi', 'sedang'));
            $deskripsi       = trim((string) $request->input('deskripsi', ''));
            $link_pembelian = trim((string) $request->input('link_pembelian', ''));
            $jumlah         = max(1, (int) $request->input('jumlah', 1));

            if (!in_array($urgensi, ['rendah', 'sedang', 'tinggi'], true)) {
                $urgensi = 'sedang';
            }

            if ($link_pembelian !== '' && !preg_match('~^(?:f|ht)tps?://~i', $link_pembelian)) {
                $link_pembelian = 'https://' . $link_pembelian;
            }

            if ($nama_barang === '') {
                return redirect()->back()->withInput()->with('msg_error', 'Nama barang yang diusulkan wajib diisi.');
            }
            if ($deskripsi === '') {
                return redirect()->back()->withInput()->with('msg_error', 'Deskripsi usulan penggunaan barang wajib diisi.');
            }

            UsulanBarang::create([
                'id_pengguna'    => $id_pengguna,
                'nama_barang'    => $nama_barang,
                'urgensi'        => $urgensi,
                'deskripsi'       => $deskripsi,
                'link_pembelian' => $link_pembelian !== '' ? $link_pembelian : null,
                'jumlah'         => $jumlah,
                'status'         => 'menunggu',
                'tanggal_usulan' => now(),
            ]);

            return redirect()->route('user.usulan', [
                'tab'     => 'riwayat',
                'success' => "Usulan barang \"$nama_barang\" berhasil dikirim dan sedang menunggu peninjauan tim SARPRAS.",
            ]);
        }

        if ($request->has('batalkan_usulan')) {
            $id_usulan = (int) $request->input('id_usulan', 0);
            if ($id_usulan > 0) {
                $cek = UsulanBarang::where('id_usulan', $id_usulan)
                    ->where('id_pengguna', $id_pengguna)
                    ->first();

                if (!$cek) {
                    return redirect()->route('user.usulan', ['tab' => 'riwayat'])->with('msg_error', 'Data usulan tidak ditemukan.');
                }
                if ($cek->status !== 'menunggu') {
                    return redirect()->route('user.usulan', ['tab' => 'riwayat'])->with('msg_error', 'Usulan yang sudah diproses oleh admin tidak dapat dibatalkan.');
                }

                $nama_b = $cek->nama_barang;
                $cek->delete();

                return redirect()->route('user.usulan', [
                    'tab'     => 'riwayat',
                    'success' => "Usulan barang \"{$nama_b}\" berhasil dibatalkan.",
                ]);
            }
        }

        return redirect()->route('user.usulan');
    }
}

