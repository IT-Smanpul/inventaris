<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPeminjaman;
use App\Models\Peminjaman;
use App\Models\Pengaduan;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengembalianController extends Controller
{
    public function index(Request $request): View
    {
        $msg_success = session('msg_success', $request->query('success', ''));
        $msg_error   = session('msg_error', '');

        $prefill_id = (int) $request->query('catat', 0);
        $prefill_pm = null;
        if ($prefill_id > 0) {
            $prefillObj = DB::table('peminjaman as pm')
                ->leftJoin('pengguna as pg', 'pm.id_pengguna', '=', 'pg.id_pengguna')
                ->leftJoin('detail_peminjaman as dp', 'pm.id_peminjaman', '=', 'dp.id_peminjaman')
                ->leftJoin('barang as b', 'dp.id_barang', '=', 'b.id_barang')
                ->where('pm.id_peminjaman', $prefill_id)
                ->where('pm.status', 'dipinjam')
                ->select(
                    'pm.*',
                    'pg.nama as nama_peminjam',
                    'pg.role as role_peminjam',
                    DB::raw("GROUP_CONCAT(b.nama_barang ORDER BY b.nama_barang SEPARATOR ', ') AS nama_barang_list"),
                    DB::raw("GROUP_CONCAT(dp.jumlah ORDER BY b.nama_barang SEPARATOR ', ') AS jumlah_list")
                )
                ->groupBy('pm.id_peminjaman')
                ->first();
            $prefill_pm = $prefillObj ? (array) $prefillObj : null;
        }

        $kondisi_req     = (string) $request->query('kondisi', '');
        $filter_kondisi  = in_array($kondisi_req, ['baik', 'rusak_ringan', 'rusak_berat'], true) ? $kondisi_req : '';
        $search          = trim((string) $request->query('q', ''));
        $filter_tgl_dari = (string) $request->query('dari', '');
        $filter_tgl_ke   = (string) $request->query('ke', '');

        $valid_per_page = [5, 10, 20, 25, 50, 100];
        $per_page_req   = (int) $request->query('per_page', 5);
        $per_page       = in_array($per_page_req, $valid_per_page, true) ? $per_page_req : 5;
        $page           = max(1, (int) $request->query('page', 1));

        $baseQuery = DB::table('peminjaman as pm')
            ->join('pengguna as pg', 'pm.id_pengguna', '=', 'pg.id_pengguna')
            ->leftJoin('detail_peminjaman as dp', 'pm.id_peminjaman', '=', 'dp.id_peminjaman')
            ->leftJoin('barang as b', 'dp.id_barang', '=', 'b.id_barang')
            ->where('pm.status', 'dikembalikan');

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('pg.nama', 'like', "%{$search}%")
                  ->orWhere('b.nama_barang', 'like', "%{$search}%")
                  ->orWhere('pm.kelas', 'like', "%{$search}%");
            });
        }
        if ($filter_kondisi !== '') {
            $baseQuery->where('pm.kondisi_kembali', $filter_kondisi);
        }
        if ($filter_tgl_dari !== '') {
            $baseQuery->where('pm.tgl_kembali_aktual', '>=', $filter_tgl_dari);
        }
        if ($filter_tgl_ke !== '') {
            $baseQuery->where('pm.tgl_kembali_aktual', '<=', $filter_tgl_ke);
        }

        $total       = (clone $baseQuery)->distinct('pm.id_peminjaman')->count('pm.id_peminjaman');
        $total_pages = max(1, (int) ceil($total / $per_page));
        $page        = min($page, $total_pages);
        $offset      = ($page - 1) * $per_page;

        $kembali_rows = $baseQuery
            ->select(
                'pm.*',
                'pg.nama as nama_peminjam',
                'pg.role as role_peminjam',
                DB::raw("GROUP_CONCAT(b.nama_barang ORDER BY b.nama_barang SEPARATOR ', ') AS nama_barang_list"),
                DB::raw("GROUP_CONCAT(dp.jumlah ORDER BY b.nama_barang SEPARATOR ', ') AS jumlah_list")
            )
            ->groupBy('pm.id_peminjaman')
            ->orderBy('pm.tgl_kembali_aktual', 'desc')
            ->orderBy('pm.id_peminjaman', 'desc')
            ->limit($per_page)
            ->offset($offset)
            ->get()
            ->map(fn ($r) => (array) $r)
            ->all();

        $aktif_list = DB::table('peminjaman as pm')
            ->leftJoin('pengguna as pg', 'pm.id_pengguna', '=', 'pg.id_pengguna')
            ->leftJoin('detail_peminjaman as dp', 'pm.id_peminjaman', '=', 'dp.id_peminjaman')
            ->leftJoin('barang as b', 'dp.id_barang', '=', 'b.id_barang')
            ->whereIn('pm.status', ['dipinjam', 'menunggu_kembali'])
            ->select(
                'pm.*',
                'pg.nama as nama_peminjam',
                'pg.role as role_peminjam',
                DB::raw("GROUP_CONCAT(b.nama_barang ORDER BY b.nama_barang SEPARATOR ', ') AS nama_barang_list"),
                DB::raw("GROUP_CONCAT(dp.jumlah ORDER BY b.nama_barang SEPARATOR ', ') AS jumlah_list")
            )
            ->groupBy('pm.id_peminjaman')
            ->orderByRaw("FIELD(pm.status, 'menunggu_kembali', 'dipinjam') ASC")
            ->orderBy('pm.tanggal_pinjam', 'asc')
            ->get()
            ->map(fn ($av) => (array) $av)
            ->all();

        $total_aktif       = Peminjaman::whereIn('status', ['dipinjam', 'menunggu_kembali'])->count();
        $total_kembali_all = Peminjaman::where('status', 'dikembalikan')->count();
        $menunggu_verif    = Peminjaman::where('status', 'menunggu_kembali')->count();
        $terlambat_count   = Peminjaman::whereIn('status', ['dipinjam', 'menunggu_kembali'])
            ->whereNotNull('waktu_selesai')
            ->whereRaw("CONCAT(tanggal_pinjam, ' ', waktu_selesai) < NOW()")
            ->count();

        $pending_count  = Pengguna::where('status', 'pending')->count();
        $pm_menunggu    = Peminjaman::where('status', 'menunggu')->count();
        $aduan_menunggu = Pengaduan::where('status', 'menunggu')->count();

        $kondisi_cfg = [
            'baik'         => ['Baik',         'badge-success'],
            'rusak_ringan' => ['Rusak Ringan', 'badge-warning'],
            'rusak_berat'  => ['Rusak Berat',  'badge-danger'],
        ];

        return view('admin.pengembalian', compact(
            'msg_success',
            'msg_error',
            'prefill_id',
            'prefill_pm',
            'filter_kondisi',
            'search',
            'filter_tgl_dari',
            'filter_tgl_ke',
            'valid_per_page',
            'per_page',
            'page',
            'total',
            'total_pages',
            'offset',
            'kembali_rows',
            'aktif_list',
            'total_aktif',
            'total_kembali_all',
            'menunggu_verif',
            'terlambat_count',
            'pending_count',
            'pm_menunggu',
            'aduan_menunggu',
            'kondisi_cfg'
        ));
    }

    public function handle(Request $request): RedirectResponse
    {
        if ($request->has('catat_pengembalian')) {
            $id_pm       = (int) $request->input('id_peminjaman');
            $tgl_kembali = trim((string) $request->input('tgl_kembali', ''));
            $kondisi_raw = (string) $request->input('kondisi_kembali', 'baik');
            $kondisi     = in_array($kondisi_raw, ['baik', 'rusak_ringan', 'rusak_berat'], true) ? $kondisi_raw : 'baik';

            if ($tgl_kembali === '') {
                return redirect()->route('admin.pengembalian')->with('msg_error', 'Tanggal pengembalian wajib diisi.');
            }

            $pm = Peminjaman::where('id_peminjaman', $id_pm)
                ->whereIn('status', ['dipinjam', 'menunggu_kembali'])
                ->first();

            if (!$pm) {
                return redirect()->route('admin.pengembalian')->with('msg_error', 'Data peminjaman tidak ditemukan atau sudah dikembalikan.');
            }

            $pm->update([
                'status'             => 'dikembalikan',
                'tgl_kembali_aktual' => $tgl_kembali,
                'waktu_kembali'      => date('H:i:s'),
                'kondisi_kembali'    => $kondisi,
            ]);

            $det_rows = DetailPeminjaman::where('id_peminjaman', $id_pm)->get();

            foreach ($det_rows as $d) {
                $jm = (int) $d->jumlah;
                if ($kondisi === 'rusak_berat') {
                    DB::table('barang')->where('id_barang', $d->id_barang)->update([
                        'jumlah'            => DB::raw("jumlah + $jm"),
                        'jumlah_tidak_laik' => DB::raw("jumlah_tidak_laik + $jm"),
                    ]);
                } else {
                    DB::table('barang')->where('id_barang', $d->id_barang)->update([
                        'jumlah'      => DB::raw("jumlah + $jm"),
                        'jumlah_laik' => DB::raw("jumlah_laik + $jm"),
                    ]);
                }
            }

            return redirect()->route('admin.pengembalian', ['success' => 'Pengembalian berhasil dicatat.']);
        }

        return redirect()->route('admin.pengembalian');
    }
}

