<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\Pengaduan;
use App\Models\Pengguna;
use App\Models\RiwayatStok;
use App\Models\Ruangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StokHabisPakaiController extends Controller
{
    public function index(Request $request): View
    {
        $ruangan_all = Ruangan::select('id_ruangan', 'nama_ruangan')
            ->orderBy('nama_ruangan', 'asc')
            ->get()
            ->map(fn ($rv) => $rv->toArray())
            ->all();

        $msg_success = session('msg_success', $request->query('success', ''));
        $msg_error   = session('msg_error', '');

        $search         = trim((string) $request->query('q', ''));
        $filter_ruangan = (int) $request->query('filter_ruangan', 0);
        $stok_req       = (string) $request->query('filter_stok', '');
        $filter_stok    = in_array($stok_req, ['habis', 'menipis', 'tersedia'], true) ? $stok_req : '';

        $valid_per_page = [5, 10, 20, 25, 50, 100];
        $per_page_req   = (int) $request->query('per_page', 10);
        $per_page       = in_array($per_page_req, $valid_per_page, true) ? $per_page_req : 10;
        $page           = max(1, (int) $request->query('page', 1));

        $baseQuery = DB::table('barang as b')->where('b.kategori', 'Barang Habis Pakai');

        if ($filter_ruangan > 0) {
            $baseQuery->where('b.id_ruangan', $filter_ruangan);
        }
        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('b.nama_barang', 'like', "%{$search}%")
                  ->orWhere('b.kode_barang', 'like', "%{$search}%");
            });
        }
        if ($filter_stok === 'habis') {
            $baseQuery->where('b.jumlah_laik', '=', 0);
        } elseif ($filter_stok === 'menipis') {
            $baseQuery->where('b.jumlah_laik', '>', 0)->where('b.jumlah_laik', '<=', 5);
        } elseif ($filter_stok === 'tersedia') {
            $baseQuery->where('b.jumlah_laik', '>', 5);
        }

        $total       = (clone $baseQuery)->count();
        $total_pages = max(1, (int) ceil($total / $per_page));
        $page        = min($page, $total_pages);
        $offset      = ($page - 1) * $per_page;

        $barang_rows = $baseQuery
            ->leftJoin('ruangan as r', 'b.id_ruangan', '=', 'r.id_ruangan')
            ->select('b.*', 'r.nama_ruangan')
            ->orderBy('b.jumlah_laik', 'asc')
            ->orderBy('b.nama_barang', 'asc')
            ->limit($per_page)
            ->offset($offset)
            ->get()
            ->map(fn ($b) => (array) $b)
            ->all();

        $sum_all = DB::table('barang')
            ->where('kategori', 'Barang Habis Pakai')
            ->select(
                DB::raw('COUNT(*) as total_jenis'),
                DB::raw('COALESCE(SUM(jumlah_laik), 0) as total_laik'),
                DB::raw('COALESCE(SUM(jumlah_tidak_laik), 0) as total_tdk_laik'),
                DB::raw('COALESCE(SUM(jumlah), 0) as total_unit')
            )->first();

        $stat_jenis    = (int) ($sum_all->total_jenis ?? 0);
        $stat_laik     = (int) ($sum_all->total_laik ?? 0);
        $stat_tdk_laik = (int) ($sum_all->total_tdk_laik ?? 0);
        $stat_total    = (int) ($sum_all->total_unit ?? 0);

        $stat_habis   = Barang::where('kategori', 'Barang Habis Pakai')->where('jumlah_laik', 0)->count();
        $stat_menipis = Barang::where('kategori', 'Barang Habis Pakai')->where('jumlah_laik', '>', 0)->where('jumlah_laik', '<=', 5)->count();

        $riwayat_list = DB::table('riwayat_stok as rs')
            ->join('barang as b', 'rs.id_barang', '=', 'b.id_barang')
            ->select('rs.*', 'b.nama_barang')
            ->orderBy('rs.tanggal', 'desc')
            ->limit(10)
            ->get()
            ->map(fn ($rw) => (array) $rw)
            ->all();

        $active_tab = $request->query('tab') === 'persebaran' ? 'persebaran' : 'utama';
        if ($request->has('chart_periode') && !$request->has('tab')) {
            $active_tab = 'persebaran';
        }

        $chart_periode = (string) $request->query('chart_periode', '1_bulan');
        $chartQuery    = DB::table('riwayat_stok as rs')
            ->join('barang as b', 'rs.id_barang', '=', 'b.id_barang')
            ->where('rs.jenis', 'keluar');

        if ($chart_periode === 'bulan_ini') {
            $chartQuery->whereRaw("DATE_FORMAT(rs.tanggal, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')");
            $periode_label = 'Bulan Ini (' . date('F Y') . ')';
        } elseif ($chart_periode === 'bulan_lalu') {
            $chartQuery->whereRaw("DATE_FORMAT(rs.tanggal, '%Y-%m') = DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 MONTH), '%Y-%m')");
            $periode_label = 'Bulan Lalu (' . date('F Y', strtotime('-1 month')) . ')';
        } elseif ($chart_periode === '7_hari') {
            $chartQuery->whereRaw('rs.tanggal >= DATE_SUB(NOW(), INTERVAL 7 DAY)');
            $periode_label = '7 Hari Terakhir';
        } elseif ($chart_periode === 'semua') {
            $periode_label = 'Semua Waktu';
        } else {
            $chart_periode = '1_bulan';
            $chartQuery->whereRaw('rs.tanggal >= DATE_SUB(NOW(), INTERVAL 1 MONTH)');
            $periode_label = '1 Bulan Terakhir (30 Hari)';
        }

        $chart_palette = [
            '#2563EB', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899',
            '#06B6D4', '#F97316', '#14B8A6', '#6366F1', '#84CC16',
            '#E11D48', '#0D9488', '#D97706', '#4F46E5', '#64748B',
        ];

        $chart_items         = [];
        $chart_labels        = [];
        $chart_values        = [];
        $chart_colors        = [];
        $total_unit_terpakai = 0;

        $chart_data = $chartQuery
            ->select(
                'rs.id_barang',
                'b.nama_barang',
                'b.kode_barang',
                DB::raw('SUM(rs.jumlah) as total_keluar'),
                DB::raw('COUNT(rs.id_riwayat) as kali_transaksi')
            )
            ->groupBy('rs.id_barang', 'b.nama_barang', 'b.kode_barang')
            ->orderBy('total_keluar', 'desc')
            ->get();

        $idx = 0;
        foreach ($chart_data as $crowObj) {
            $crow          = (array) $crowObj;
            $color         = $chart_palette[$idx % count($chart_palette)];
            $crow['color'] = $color;
            $chart_items[]  = $crow;
            $chart_labels[] = $crow['nama_barang'];
            $chart_values[] = (int) $crow['total_keluar'];
            $chart_colors[] = $color;
            $total_unit_terpakai += (int) $crow['total_keluar'];
            $idx++;
        }

        $total_jenis_terpakai = count($chart_items);
        $riwayat_exists       = true;
        $pending_count        = Pengguna::where('status', 'pending')->count();
        $pm_menunggu          = Peminjaman::where('status', 'menunggu')->count();
        $aduan_menunggu       = Pengaduan::where('status', 'menunggu')->count();

        return view('admin.stok_habis_pakai', compact(
            'ruangan_all',
            'msg_success',
            'msg_error',
            'search',
            'filter_ruangan',
            'filter_stok',
            'valid_per_page',
            'per_page',
            'page',
            'total',
            'total_pages',
            'offset',
            'barang_rows',
            'stat_jenis',
            'stat_laik',
            'stat_tdk_laik',
            'stat_total',
            'stat_habis',
            'stat_menipis',
            'riwayat_exists',
            'riwayat_list',
            'active_tab',
            'chart_periode',
            'periode_label',
            'chart_items',
            'chart_labels',
            'chart_values',
            'chart_colors',
            'total_unit_terpakai',
            'total_jenis_terpakai',
            'pending_count',
            'pm_menunggu',
            'aduan_menunggu'
        ));
    }

    public function handle(Request $request): RedirectResponse
    {
        if ($request->has('update_stok')) {
            $id_b       = (int) $request->input('id_barang');
            $aksi       = (string) $request->input('aksi_stok', '');
            $jumlah     = max(1, (int) $request->input('jumlah_stok', 1));
            $keterangan = trim((string) $request->input('keterangan_stok', ''));

            $cur = Barang::where('id_barang', $id_b)
                ->where('kategori', 'Barang Habis Pakai')
                ->first();

            if (!$cur) {
                return redirect()->route('admin.stok_habis_pakai')->with('msg_error', 'Barang tidak ditemukan atau bukan kategori Habis Pakai.');
            }

            if ($aksi === 'tambah') {
                $stok_sebelum = (int) $cur->jumlah_laik;
                $new_laik     = $stok_sebelum + $jumlah;
                $new_total    = $new_laik + (int) $cur->jumlah_tidak_laik;

                $cur->update([
                    'jumlah_laik' => $new_laik,
                    'jumlah'      => $new_total,
                ]);

                RiwayatStok::create([
                    'id_barang'    => $id_b,
                    'jenis'        => 'masuk',
                    'jumlah'       => $jumlah,
                    'stok_sebelum' => $stok_sebelum,
                    'stok_sesudah' => $new_laik,
                    'keterangan'   => $keterangan !== '' ? $keterangan : null,
                    'tanggal'      => now(),
                ]);

                return redirect()->route('admin.stok_habis_pakai', [
                    'success' => "Berhasil menambah $jumlah unit stok \"{$cur->nama_barang}\".",
                ]);
            }

            if ($aksi === 'kurangi') {
                $stok_sebelum = (int) $cur->jumlah_laik;
                if ($jumlah > $stok_sebelum) {
                    return redirect()->route('admin.stok_habis_pakai')->with('msg_error', "Jumlah pengurangan ($jumlah) melebihi stok laik saat ini ($stok_sebelum).");
                }

                $new_laik  = $stok_sebelum - $jumlah;
                $new_total = $new_laik + (int) $cur->jumlah_tidak_laik;

                $cur->update([
                    'jumlah_laik' => $new_laik,
                    'jumlah'      => $new_total,
                ]);

                RiwayatStok::create([
                    'id_barang'    => $id_b,
                    'jenis'        => 'keluar',
                    'jumlah'       => $jumlah,
                    'stok_sebelum' => $stok_sebelum,
                    'stok_sesudah' => $new_laik,
                    'keterangan'   => $keterangan !== '' ? $keterangan : null,
                    'tanggal'      => now(),
                ]);

                return redirect()->route('admin.stok_habis_pakai', [
                    'success' => "Berhasil mengurangi $jumlah unit stok \"{$cur->nama_barang}\".",
                ]);
            }

            return redirect()->route('admin.stok_habis_pakai')->with('msg_error', 'Aksi stok tidak valid.');
        }

        return redirect()->route('admin.stok_habis_pakai');
    }
}
