<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use App\Models\Pengaduan;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengaduanController extends Controller
{
    public function index(Request $request): View
    {
        $msg_success = session('msg_success', $request->query('success', ''));
        $msg_error   = session('msg_error', '');

        $st_total    = Pengaduan::count();
        $st_menunggu = Pengaduan::where('status', 'menunggu')->count();
        $st_diproses = Pengaduan::where('status', 'diproses')->count();
        $st_selesai  = Pengaduan::where('status', 'selesai')->count();
        $st_ditolak  = Pengaduan::where('status', 'ditolak')->count();

        $pending_count  = Pengguna::where('status', 'pending')->count();
        $pm_menunggu    = Peminjaman::where('status', 'menunggu')->count();
        $aduan_menunggu = $st_menunggu;

        $filter_status = (string) $request->query('status', '');
        $cari          = trim((string) $request->query('q', ''));
        $limit         = $request->has('limit') ? max(10, min(100, (int) $request->query('limit'))) : 20;
        $page          = max(1, (int) $request->query('p', 1));
        $offset        = ($page - 1) * $limit;

        $baseQuery = DB::table('pengaduan as p')
            ->leftJoin('ruangan as r', 'p.id_ruangan', '=', 'r.id_ruangan');

        if (in_array($filter_status, ['menunggu', 'diproses', 'selesai', 'ditolak'], true)) {
            $baseQuery->where('p.status', $filter_status);
        }
        if ($cari !== '') {
            $baseQuery->where(function ($q) use ($cari) {
                $q->where('p.nama_prasarana', 'like', "%{$cari}%")
                  ->orWhere('p.nama_pelapor', 'like', "%{$cari}%")
                  ->orWhere('p.kontak_pelapor', 'like', "%{$cari}%")
                  ->orWhere('p.deskripsi', 'like', "%{$cari}%")
                  ->orWhere('p.id_pengaduan', 'like', "%{$cari}%");
            });
        }

        $total_rows  = (clone $baseQuery)->count();
        $total_pages = max(1, (int) ceil($total_rows / $limit));

        $aduan_rows = $baseQuery
            ->select('p.*', 'r.nama_ruangan', 'r.keterangan as lokasi_ruangan')
            ->orderByRaw("CASE WHEN p.status = 'menunggu' THEN 1 WHEN p.status = 'diproses' THEN 2 ELSE 3 END")
            ->orderBy('p.tanggal_pengaduan', 'desc')
            ->limit($limit)
            ->offset($offset)
            ->get()
            ->map(fn ($r) => (array) $r)
            ->all();

        return view('admin.pengaduan', compact(
            'msg_success',
            'msg_error',
            'st_total',
            'st_menunggu',
            'st_diproses',
            'st_selesai',
            'st_ditolak',
            'pending_count',
            'pm_menunggu',
            'aduan_menunggu',
            'filter_status',
            'cari',
            'limit',
            'page',
            'offset',
            'total_rows',
            'total_pages',
            'aduan_rows'
        ));
    }

    public function handle(Request $request): RedirectResponse
    {
        if ($request->has('update_pengaduan')) {
            $id_pengaduan = (int) $request->input('id_pengaduan', 0);
            $status       = trim((string) $request->input('status', ''));
            $tanggapan    = trim((string) $request->input('tanggapan', ''));

            $valid_status = ['menunggu', 'diproses', 'selesai', 'ditolak'];
            if ($id_pengaduan <= 0 || !in_array($status, $valid_status, true)) {
                return redirect()->route('admin.pengaduan')->with('msg_error', 'Data pengaduan atau status tidak valid.');
            }

            Pengaduan::where('id_pengaduan', $id_pengaduan)->update([
                'status'    => $status,
                'tanggapan' => $tanggapan !== '' ? $tanggapan : null,
            ]);

            $tiket = 'PND-' . str_pad((string) $id_pengaduan, 4, '0', STR_PAD_LEFT);
            return redirect()->route('admin.pengaduan', [
                'success' => "Pengaduan $tiket berhasil diperbarui menjadi status \"" . ucfirst($status) . "\".",
            ]);
        }

        if ($request->has('hapus_pengaduan')) {
            $id_pengaduan = (int) $request->input('id_pengaduan', 0);
            if ($id_pengaduan > 0) {
                $aduan = Pengaduan::find($id_pengaduan);
                if ($aduan) {
                    if ($aduan->foto) {
                        $path_foto = public_path('assets/pengaduan/' . $aduan->foto);
                        if (file_exists($path_foto)) {
                            @unlink($path_foto);
                        }
                    }
                    $aduan->delete();
                }
                return redirect()->route('admin.pengaduan', ['success' => 'Data pengaduan berhasil dihapus.']);
            }
        }

        return redirect()->route('admin.pengaduan');
    }
}

