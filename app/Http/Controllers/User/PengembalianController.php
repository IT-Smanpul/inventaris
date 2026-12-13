<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PengembalianController extends Controller
{
    public function handle(Request $request): RedirectResponse
    {
        $id_pengguna = (string) $request->session()->get('id_pengguna');

        if ($request->has('batal_pengembalian')) {
            $id_pm = (int) $request->input('id_peminjaman', 0);

            if (!$id_pm) {
                return redirect()->route('user.riwayat', ['error' => 'Data peminjaman tidak valid.']);
            }

            $pm = Peminjaman::where('id_peminjaman', $id_pm)
                ->where('id_pengguna', $id_pengguna)
                ->where('status', 'menunggu_kembali')
                ->first();

            if (!$pm) {
                return redirect()->route('user.riwayat', ['error' => 'Pengajuan pengembalian tidak ditemukan atau sudah diproses admin.']);
            }

            $pm->update([
                'status'          => 'dipinjam',
                'tanggal_kembali' => null,
            ]);

            return redirect()->route('user.riwayat', ['success' => 'Pengajuan pengembalian berhasil dibatalkan. Status peminjaman kembali aktif.']);
        }

        if ($request->has('ajukan_kembali')) {
            $id_pm           = (int) $request->input('id_peminjaman', 0);
            $catatan_kembali = trim((string) $request->input('catatan_kembali', ''));

            if (!$id_pm) {
                return redirect()->route('user.riwayat', ['error' => 'Data peminjaman tidak valid.']);
            }

            $pm = Peminjaman::where('id_peminjaman', $id_pm)
                ->where('id_pengguna', $id_pengguna)
                ->where('status', 'dipinjam')
                ->first();

            if (!$pm) {
                return redirect()->route('user.riwayat', ['error' => 'Peminjaman tidak ditemukan atau tidak dapat diajukan pengembaliannya.']);
            }

            $today = date('Y-m-d');
            $catatan_baru = $pm->catatan;

            if ($catatan_kembali !== '') {
                $catatan_baru = ($catatan_baru ? $catatan_baru . ' | ' : '') . 'Catatan Kembali: ' . $catatan_kembali;
            }

            $pm->update([
                'status'          => 'menunggu_kembali',
                'tanggal_kembali' => $today,
                'catatan'         => $catatan_baru,
            ]);

            return redirect()->route('user.riwayat', [
                'success' => 'Pengajuan pengembalian berhasil dikirim. Admin akan memverifikasi kondisi barang dan mengkonfirmasi pengembalian.',
            ]);
        }

        return redirect()->route('user.riwayat');
    }
}

