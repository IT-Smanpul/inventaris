<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    public function index(Request $request): View
    {
        $id_pengguna = (string) $request->session()->get('id_pengguna');
        $nama_user   = $request->session()->get('nama', 'Pengguna');
        $role_user   = $request->session()->get('role', 'murid');

        $valid_statuses = ['menunggu', 'dipinjam', 'menunggu_kembali', 'dikembalikan'];
        $status_req     = (string) $request->query('status', '');
        $filter_status  = in_array($status_req, $valid_statuses, true) ? $status_req : '';
        $search         = trim((string) $request->query('q', ''));

        $stats = [];
        foreach ($valid_statuses as $s) {
            $stats[$s] = Peminjaman::where('id_pengguna', $id_pengguna)->where('status', $s)->count();
        }
        $stats['total'] = array_sum($stats);

        $terlambat_count = (int) Peminjaman::where('id_pengguna', $id_pengguna)
            ->where('status', 'dipinjam')
            ->whereNotNull('waktu_selesai')
            ->whereRaw("CONCAT(tanggal_pinjam, ' ', waktu_selesai) < NOW()")
            ->count();

        $valid_per_page = [5, 10, 20, 25, 50];
        $per_page_req   = (int) $request->query('per_page', 5);
        $per_page       = in_array($per_page_req, $valid_per_page, true) ? $per_page_req : 5;
        $page           = max(1, (int) $request->query('page', 1));

        $dpAgg = DB::table('detail_peminjaman as dp')
            ->leftJoin('barang as b', 'dp.id_barang', '=', 'b.id_barang')
            ->select(
                'dp.id_peminjaman',
                DB::raw("GROUP_CONCAT(b.nama_barang ORDER BY b.nama_barang SEPARATOR ', ') AS nama_barang_list"),
                DB::raw("GROUP_CONCAT(dp.jumlah ORDER BY b.nama_barang SEPARATOR ', ') AS jumlah_list")
            )
            ->groupBy('dp.id_peminjaman');

        $baseQuery = DB::table('peminjaman as pm')
            ->leftJoinSub($dpAgg, 'dp_agg', fn ($join) => $join->on('pm.id_peminjaman', '=', 'dp_agg.id_peminjaman'))
            ->where('pm.id_pengguna', $id_pengguna);

        if ($filter_status !== '') {
            $baseQuery->where('pm.status', $filter_status);
        }

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('dp_agg.nama_barang_list', 'like', "%{$search}%")
                  ->orWhere('pm.tujuan', 'like', "%{$search}%");
            });
        }

        $total       = (clone $baseQuery)->count('pm.id_peminjaman');
        $total_pages = max(1, (int) ceil($total / $per_page));
        $page        = min($page, $total_pages);
        $offset      = ($page - 1) * $per_page;

        $rows = $baseQuery
            ->select(
                'pm.*',
                'dp_agg.nama_barang_list',
                'dp_agg.jumlah_list'
            )
            ->orderBy('pm.tanggal_pengajuan', 'desc')
            ->orderBy('pm.id_peminjaman', 'desc')
            ->limit($per_page)
            ->offset($offset)
            ->get()
            ->map(fn ($r) => (array) $r)
            ->all();

        $status_cfg = [
            'menunggu'         => ['Menunggu Persetujuan', 'badge-warning',  'bi-hourglass-split'],
            'dipinjam'         => ['Sedang Dipinjam',       'badge-info',     'bi-box-arrow-up-right'],
            'menunggu_kembali' => ['Menunggu Verifikasi',   'badge-orange',   'bi-arrow-return-left'],
            'dikembalikan'     => ['Sudah Dikembalikan',    'badge-success',  'bi-check-circle'],
        ];
        $kondisi_cfg = [
            'baik'         => ['Baik',         'badge-success'],
            'rusak_ringan' => ['Rusak Ringan', 'badge-warning'],
            'rusak_berat'  => ['Rusak Berat',  'badge-danger'],
        ];

        return view('user.riwayat', compact(
            'id_pengguna',
            'nama_user',
            'role_user',
            'valid_statuses',
            'filter_status',
            'search',
            'stats',
            'terlambat_count',
            'valid_per_page',
            'per_page',
            'page',
            'total',
            'total_pages',
            'offset',
            'rows',
            'status_cfg',
            'kondisi_cfg'
        ));
    }
}

