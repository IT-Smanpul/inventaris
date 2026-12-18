<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\Pengaduan;
use App\Models\Pengguna;
use App\Models\Ruangan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->query('ajax') === 'chart_tahunan') {
            $tahun_sekarang = (int) date('Y');
            $tahun          = (int) $request->query('tahun', $tahun_sekarang);
            if ($tahun < 2020 || $tahun > $tahun_sekarang) {
                $tahun = $tahun_sekarang;
            }

            $nama_bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
            $labels = $pinjam = $kembali = [];
            for ($m = 1; $m <= 12; $m++) {
                $bln      = sprintf('%04d-%02d', $tahun, $m);
                $labels[] = $nama_bulan[$m - 1] . ' ' . $tahun;
                $cp       = Peminjaman::whereRaw("DATE_FORMAT(tanggal_pinjam, '%Y-%m') = ?", [$bln])->count();
                $ck       = Peminjaman::where('status', 'dikembalikan')
                    ->whereRaw("DATE_FORMAT(tgl_kembali_aktual, '%Y-%m') = ?", [$bln])
                    ->count();
                $pinjam[]  = (int) $cp;
                $kembali[] = (int) $ck;
            }

            return response()->json([
                'labels'  => $labels,
                'pinjam'  => $pinjam,
                'kembali' => $kembali,
            ]);
        }

        $total_barang   = Barang::count();
        $total_ruangan  = Ruangan::count();
        $total_pengguna = Pengguna::where('status', 'aktif')->count();
        $jumlah         = (int) Barang::sum('jumlah');

        $pm_menunggu     = Peminjaman::where('status', 'menunggu')->count();
        $pm_dipinjam     = Peminjaman::where('status', 'dipinjam')->count();
        $pm_dikembalikan = Peminjaman::where('status', 'dikembalikan')->count();
        $pm_terlambat    = Peminjaman::where('status', 'dipinjam')
            ->whereNotNull('waktu_selesai')
            ->whereRaw("CONCAT(tanggal_pinjam, ' ', waktu_selesai) < NOW()")
            ->count();

        $total_laik       = (int) Barang::sum('jumlah_laik');
        $total_tidak_laik = (int) Barang::sum('jumlah_tidak_laik');

        $pending_count  = Pengguna::where('status', 'pending')->count();
        $aduan_menunggu = Pengaduan::where('status', 'menunggu')->count();

        $bisa_pinjam  = Barang::where('bisa_dipinjam', 1)->count();
        $tidak_pinjam = $total_barang - $bisa_pinjam;

        $chart_labels  = [];
        $chart_pinjam  = [];
        $chart_kembali = [];
        for ($i = 6; $i >= 0; $i--) {
            $tgl            = date('Y-m-d', strtotime("-$i days"));
            $label          = date('d/m', strtotime("-$i days"));
            $chart_labels[] = $label;

            $cp = Peminjaman::whereDate('tanggal_pinjam', $tgl)->count();
            $ck = Peminjaman::whereDate('tgl_kembali_aktual', $tgl)->count();
            $chart_pinjam[]  = (int) $cp;
            $chart_kembali[] = (int) $ck;
        }

        $tahun_sekarang        = (int) date('Y');
        $chart_bulanan_labels  = [];
        $chart_bulanan_pinjam  = [];
        $chart_bulanan_kembali = [];
        for ($m = 1; $m <= 12; $m++) {
            $bln = sprintf('%04d-%02d', $tahun_sekarang, $m);
            $lbl = date('M', mktime(0, 0, 0, $m, 1)) . ' ' . $tahun_sekarang;
            $chart_bulanan_labels[] = $lbl;
            $cp = Peminjaman::whereRaw("DATE_FORMAT(tanggal_pinjam, '%Y-%m') = ?", [$bln])->count();
            $ck = Peminjaman::where('status', 'dikembalikan')
                ->whereRaw("DATE_FORMAT(tgl_kembali_aktual, '%Y-%m') = ?", [$bln])
                ->count();
            $chart_bulanan_pinjam[]  = (int) $cp;
            $chart_bulanan_kembali[] = (int) $ck;
        }

        $dpAgg = DB::table('detail_peminjaman as dp')
            ->leftJoin('barang as b', 'dp.id_barang', '=', 'b.id_barang')
            ->select(
                'dp.id_peminjaman',
                DB::raw("GROUP_CONCAT(b.nama_barang ORDER BY b.nama_barang SEPARATOR ', ') AS nama_barang_list")
            )
            ->groupBy('dp.id_peminjaman');

        $aktivitas_list = DB::table('peminjaman as pm')
            ->join('pengguna as pg', 'pm.id_pengguna', '=', 'pg.id_pengguna')
            ->leftJoinSub(clone $dpAgg, 'dp_agg', fn ($join) => $join->on('pm.id_peminjaman', '=', 'dp_agg.id_peminjaman'))
            ->select(
                'pm.*',
                'pg.nama as nama_peminjam',
                'pg.role as role_peminjam',
                'dp_agg.nama_barang_list'
            )
            ->orderBy('pm.id_peminjaman', 'desc')
            ->limit(8)
            ->get()
            ->map(fn ($av) => (array) $av)
            ->all();

        $jumlah_rendah = DB::table('barang as b')
            ->leftJoin('ruangan as r', 'b.id_ruangan', '=', 'r.id_ruangan')
            ->select('b.*', 'r.nama_ruangan')
            ->where('b.jumlah', '<=', 3)
            ->orderBy('b.jumlah', 'asc')
            ->limit(6)
            ->get()
            ->map(fn ($sv) => (array) $sv)
            ->all();

        $top_ruangan = DB::table('ruangan as r')
            ->leftJoin('barang as b', 'r.id_ruangan', '=', 'b.id_ruangan')
            ->select(
                'r.nama_ruangan',
                DB::raw('COUNT(b.id_barang) as jml'),
                DB::raw('COALESCE(SUM(b.jumlah), 0) as jumlah')
            )
            ->groupBy('r.id_ruangan', 'r.nama_ruangan')
            ->orderBy('jml', 'desc')
            ->limit(6)
            ->get()
            ->map(fn ($tr) => (array) $tr)
            ->all();

        $max_jml = $top_ruangan ? max(1, max(array_column($top_ruangan, 'jml'))) : 1;

        $top_peminjam = DB::table('peminjaman as pm')
            ->join('pengguna as pg', 'pm.id_pengguna', '=', 'pg.id_pengguna')
            ->select('pg.nama', 'pg.role', DB::raw('COUNT(pm.id_peminjaman) as jml'))
            ->groupBy('pm.id_pengguna', 'pg.nama', 'pg.role')
            ->orderBy('jml', 'desc')
            ->limit(5)
            ->get()
            ->map(fn ($tp) => (array) $tp)
            ->all();

        $terlambat_list = DB::table('peminjaman as pm')
            ->join('pengguna as pg', 'pm.id_pengguna', '=', 'pg.id_pengguna')
            ->leftJoinSub(clone $dpAgg, 'dp_agg', fn ($join) => $join->on('pm.id_peminjaman', '=', 'dp_agg.id_peminjaman'))
            ->select(
                'pm.*',
                'pg.nama as nama_peminjam',
                'dp_agg.nama_barang_list',
                DB::raw("TIMESTAMPDIFF(HOUR, CONCAT(pm.tanggal_pinjam, ' ', pm.waktu_selesai), NOW()) AS jam_terlambat")
            )
            ->where('pm.status', 'dipinjam')
            ->whereNotNull('pm.waktu_selesai')
            ->whereRaw("CONCAT(pm.tanggal_pinjam, ' ', pm.waktu_selesai) < NOW()")
            ->orderBy('jam_terlambat', 'desc')
            ->limit(5)
            ->get()
            ->map(fn ($tl) => (array) $tl)
            ->all();

        $nama_admin = $request->session()->get('nama', 'Admin');
        $role_admin = $request->session()->get('role', 'admin');
        $today      = date('l, d F Y');

        return view('admin.dashboard', compact(
            'total_barang',
            'total_ruangan',
            'total_pengguna',
            'jumlah',
            'pm_menunggu',
            'pm_dipinjam',
            'pm_dikembalikan',
            'pm_terlambat',
            'total_laik',
            'total_tidak_laik',
            'pending_count',
            'aduan_menunggu',
            'bisa_pinjam',
            'tidak_pinjam',
            'chart_labels',
            'chart_pinjam',
            'chart_kembali',
            'tahun_sekarang',
            'chart_bulanan_labels',
            'chart_bulanan_pinjam',
            'chart_bulanan_kembali',
            'aktivitas_list',
            'jumlah_rendah',
            'top_ruangan',
            'max_jml',
            'top_peminjam',
            'terlambat_list',
            'nama_admin',
            'role_admin',
            'today'
        ));
    }
}

