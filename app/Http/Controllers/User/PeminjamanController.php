<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\DetailPeminjaman;
use App\Models\Peminjaman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PeminjamanController extends Controller
{
    public function handle(Request $request): RedirectResponse
    {
        $id_pengguna = (string) $request->session()->get('id_pengguna');
        $role_user   = $request->session()->get('role', 'murid');

        if ($request->has('ajukan_peminjaman')) {
            $id_barang_arr = (array) $request->input('id_barang', []);
            $jumlah_arr    = (array) $request->input('jumlah', []);
            $tujuan        = trim((string) $request->input('tujuan', ''));
            $kelas         = trim((string) $request->input('kelas', ''));
            $tgl_pinjam    = trim((string) $request->input('tgl_pinjam', ''));

            if (empty($id_barang_arr) || $tujuan === '' || $tgl_pinjam === '') {
                return redirect()->route('user.dashboard', ['error' => 'Barang, tujuan, dan tanggal wajib diisi.']);
            }

            $items_to_insert = [];

            foreach ($id_barang_arr as $index => $id_b) {
                $id_barang = (int) $id_b;
                $jumlah    = max(1, (int) ($jumlah_arr[$index] ?? 1));

                $brg = Barang::find($id_barang);

                if (!$brg || !$brg->bisa_dipinjam) {
                    $nm = $brg ? $brg->nama_barang : 'Barang';
                    return redirect()->route('user.dashboard', ['error' => "$nm tidak tersedia untuk dipinjam."]);
                }

                $boleh = ($role_user === 'murid' && $brg->pinjam_murid)
                    || ($role_user === 'guru' && $brg->pinjam_guru)
                    || ($role_user === 'tendik' && $brg->pinjam_tendik)
                    || $role_user === 'admin';

                if (!$boleh) {
                    return redirect()->route('user.dashboard', ['error' => "Anda tidak memiliki izin meminjam '{$brg->nama_barang}'."]);
                }

                if ($brg->jumlah < $jumlah) {
                    return redirect()->route('user.dashboard', ['error' => "Jumlah '{$brg->nama_barang}' tidak mencukupi. Tersedia: {$brg->jumlah} unit."]);
                }

                $cek_aktif = DB::table('peminjaman as pm')
                    ->join('detail_peminjaman as dp', 'pm.id_peminjaman', '=', 'dp.id_peminjaman')
                    ->where('pm.id_pengguna', $id_pengguna)
                    ->where('dp.id_barang', $id_barang)
                    ->whereIn('pm.status', ['menunggu', 'dipinjam'])
                    ->count();

                if ($cek_aktif > 0) {
                    return redirect()->route('user.dashboard', ['error' => "Kamu sudah memiliki peminjaman aktif untuk '{$brg->nama_barang}'."]);
                }

                $items_to_insert[] = [
                    'id_barang' => $id_barang,
                    'jumlah'    => $jumlah,
                ];
            }

            $peminjaman = Peminjaman::create([
                'id_pengguna'       => $id_pengguna,
                'tujuan'            => $tujuan,
                'kelas'             => $kelas,
                'tanggal_pengajuan' => date('Y-m-d'),
                'tanggal_pinjam'    => $tgl_pinjam,
                'status'            => 'menunggu',
            ]);

            foreach ($items_to_insert as $item) {
                DetailPeminjaman::create([
                    'id_peminjaman' => $peminjaman->id_peminjaman,
                    'id_barang'     => $item['id_barang'],
                    'jumlah'        => $item['jumlah'],
                ]);
            }

            return redirect()->route('user.riwayat', ['success' => 'Pengajuan peminjaman berhasil dikirim. Menunggu persetujuan admin.']);
        }

        if ($request->has('batal_peminjaman')) {
            $id_pm = (int) $request->input('id_peminjaman', 0);

            if (!$id_pm) {
                return redirect()->route('user.riwayat', ['error' => 'Data peminjaman tidak valid.']);
            }

            $pm = Peminjaman::where('id_peminjaman', $id_pm)
                ->where('id_pengguna', $id_pengguna)
                ->where('status', 'menunggu')
                ->first();

            if (!$pm) {
                return redirect()->route('user.riwayat', ['error' => 'Peminjaman tidak ditemukan atau sudah tidak bisa dibatalkan.']);
            }

            DetailPeminjaman::where('id_peminjaman', $id_pm)->delete();
            $pm->delete();

            return redirect()->route('user.riwayat', ['success' => 'Pengajuan peminjaman berhasil dibatalkan.']);
        }

        return redirect()->route('user.dashboard');
    }
}

