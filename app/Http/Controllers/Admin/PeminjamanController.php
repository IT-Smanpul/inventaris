<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\DetailPeminjaman;
use App\Models\Peminjaman;
use App\Models\Pengaduan;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PeminjamanController extends Controller
{
    public function index(Request $request): View
    {
        $msg_success = session('msg_success', $request->query('success', ''));
        $msg_error   = session('msg_error', '');

        $status_req      = (string) $request->query('status', '');
        $filter_status   = in_array($status_req, ['menunggu', 'dipinjam', 'dikembalikan'], true) ? $status_req : '';
        $search          = trim((string) $request->query('q', ''));
        $dari_req        = (string) $request->query('dari', '');
        $ke_req          = (string) $request->query('ke', '');
        $filter_tgl_dari = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari_req) ? $dari_req : '';
        $filter_tgl_ke   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $ke_req) ? $ke_req : '';

        $dpAgg = DB::table('detail_peminjaman as dp')
            ->leftJoin('barang as b', 'dp.id_barang', '=', 'b.id_barang')
            ->select(
                'dp.id_peminjaman',
                DB::raw("GROUP_CONCAT(b.nama_barang ORDER BY b.nama_barang SEPARATOR ', ') AS nama_barang_list"),
                DB::raw("GROUP_CONCAT(dp.jumlah ORDER BY b.nama_barang SEPARATOR ', ') AS jumlah_list")
            )
            ->groupBy('dp.id_peminjaman');

        $baseQuery = DB::table('peminjaman as pm')
            ->leftJoin('pengguna as pg', 'pm.id_pengguna', '=', 'pg.id_pengguna')
            ->leftJoinSub($dpAgg, 'dp_agg', fn ($join) => $join->on('pm.id_peminjaman', '=', 'dp_agg.id_peminjaman'));

        if ($filter_status !== '') {
            $baseQuery->where('pm.status', $filter_status);
        }
        if ($filter_tgl_dari !== '') {
            $baseQuery->where('pm.tanggal_pinjam', '>=', $filter_tgl_dari);
        }
        if ($filter_tgl_ke !== '') {
            $baseQuery->where('pm.tanggal_pinjam', '<=', $filter_tgl_ke);
        }
        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('pg.nama', 'like', "%{$search}%")
                  ->orWhere('dp_agg.nama_barang_list', 'like', "%{$search}%")
                  ->orWhere('pm.tujuan', 'like', "%{$search}%")
                  ->orWhere('pm.kelas', 'like', "%{$search}%");
            });
        }

        $valid_per_page = [5, 10, 20, 25, 50, 100];
        $per_page_req   = (int) $request->query('per_page', 5);
        $per_page       = in_array($per_page_req, $valid_per_page, true) ? $per_page_req : 5;
        $page           = max(1, (int) $request->query('page', 1));

        $total       = (clone $baseQuery)->count('pm.id_peminjaman');
        $total_pages = max(1, (int) ceil($total / $per_page));
        $page        = min($page, $total_pages);
        $offset      = ($page - 1) * $per_page;

        $pinjam_rows = $baseQuery
            ->select(
                'pm.*',
                DB::raw("COALESCE(pg.nama) AS nama_peminjam"),
                DB::raw("COALESCE(pg.role, 'tamu') AS role_peminjam"),
                'dp_agg.nama_barang_list',
                'dp_agg.jumlah_list'
            )
            ->orderBy('pm.id_peminjaman', 'desc')
            ->limit($per_page)
            ->offset($offset)
            ->get()
            ->map(fn ($r) => (array) $r)
            ->all();

        $stats_pm = [];
        foreach (['menunggu', 'dipinjam', 'dikembalikan'] as $s) {
            $stats_pm[$s] = Peminjaman::where('status', $s)->count();
        }
        $stats_pm['total'] = array_sum($stats_pm);

        $pending_count  = Pengguna::where('status', 'pending')->count();
        $pm_menunggu    = $stats_pm['menunggu'];
        $aduan_menunggu = Pengaduan::where('status', 'menunggu')->count();

        $barang_list = Barang::select('id_barang', 'nama_barang', 'kode_barang', 'jumlah')
            ->where('bisa_dipinjam', 1)
            ->where('jumlah', '>', 0)
            ->orderBy('nama_barang')
            ->get()
            ->map(fn ($bv) => $bv->toArray())
            ->all();

        $pengguna_list = Pengguna::select('id_pengguna', 'nama', 'role')
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get()
            ->map(fn ($pv) => $pv->toArray())
            ->all();

        $status_cfg = [
            'menunggu'     => ['Menunggu',     'badge-warning'],
            'dipinjam'     => ['Dipinjam',     'badge-info'],
            'dikembalikan' => ['Dikembalikan', 'badge-success'],
        ];

        return view('admin.peminjaman', compact(
            'msg_success',
            'msg_error',
            'filter_status',
            'search',
            'filter_tgl_dari',
            'filter_tgl_ke',
            'valid_per_page',
            'per_page',
            'page',
            'total',
            'total_pages',
            'offset',
            'pinjam_rows',
            'stats_pm',
            'pending_count',
            'pm_menunggu',
            'aduan_menunggu',
            'barang_list',
            'pengguna_list',
            'status_cfg'
        ));
    }

    public function handle(Request $request): RedirectResponse
    {
        if ($request->has('tambah_peminjaman')) {
            $id_pengguna   = trim((string) $request->input('id_pengguna', ''));
            $id_barang_arr = (array) $request->input('id_barang', []);
            $jumlah_arr    = (array) $request->input('jumlah', []);
            $tujuan        = trim((string) $request->input('tujuan', ''));
            $kelas         = trim((string) $request->input('kelas', ''));
            $tgl_pinjam    = trim((string) $request->input('tgl_pinjam', ''));

            if ($id_pengguna === '' || empty($id_barang_arr) || $tujuan === '' || $tgl_pinjam === '') {
                return redirect()->route('admin.peminjaman')->with('msg_error', 'Peminjam, barang, tujuan, dan tanggal wajib diisi.');
            }

            $items_to_insert = [];
            $durasi_menit    = null;

            $pg_info       = Pengguna::find($id_pengguna);
            $role_peminjam = $pg_info ? $pg_info->role : 'murid';

            foreach ($id_barang_arr as $index => $id_b) {
                $id_barang = (int) $id_b;
                $jumlah    = max(1, (int) ($jumlah_arr[$index] ?? 1));

                $brg = Barang::find($id_barang);
                if (!$brg || !$brg->bisa_dipinjam) {
                    return redirect()->route('admin.peminjaman')->with('msg_error', 'Sebagian barang tidak tersedia untuk dipinjam.');
                }
                if ($brg->jumlah_laik < $jumlah) {
                    return redirect()->route('admin.peminjaman')->with('msg_error', "Jumlah layak pakai '{$brg->nama_barang}' tidak mencukupi (tersedia: {$brg->jumlah_laik}).");
                }

                $durasi_role = match ($role_peminjam) {
                    'murid'  => $brg->durasi_murid,
                    'guru'   => $brg->durasi_guru,
                    'tendik' => $brg->durasi_tendik,
                    default  => null,
                };

                if (!is_null($durasi_role)) {
                    $durasi_menit = is_null($durasi_menit) ? (int) $durasi_role : min($durasi_menit, (int) $durasi_role);
                }

                $items_to_insert[] = [
                    'id_barang' => $id_barang,
                    'jumlah'    => $jumlah,
                ];
            }

            $today         = date('Y-m-d');
            $now_time      = date('H:i:s');
            $waktu_selesai = (!is_null($durasi_menit) && $durasi_menit > 0)
                ? date('H:i:s', strtotime("+$durasi_menit minutes", strtotime($now_time)))
                : null;

            $peminjaman = Peminjaman::create([
                'id_pengguna'       => $id_pengguna,
                'tujuan'            => $tujuan,
                'kelas'             => $kelas,
                'tanggal_pengajuan' => $today,
                'tanggal_pinjam'    => $tgl_pinjam,
                'waktu_mulai'       => $now_time,
                'waktu_selesai'     => $waktu_selesai,
                'status'            => 'dipinjam',
            ]);

            foreach ($items_to_insert as $item) {
                $ib = $item['id_barang'];
                $jm = $item['jumlah'];
                DetailPeminjaman::create([
                    'id_peminjaman' => $peminjaman->id_peminjaman,
                    'id_barang'     => $ib,
                    'jumlah'        => $jm,
                ]);
                DB::table('barang')->where('id_barang', $ib)->update([
                    'jumlah'      => DB::raw("jumlah - $jm"),
                    'jumlah_laik' => DB::raw("jumlah_laik - $jm"),
                ]);
            }

            return redirect()->route('admin.peminjaman', ['success' => 'Peminjaman berhasil dicatat.']);
        }

        if ($request->has('setujui_peminjaman')) {
            $id_pm = (int) $request->input('id_peminjaman');

            $pm_info = DB::table('peminjaman as pm')
                ->leftJoin('pengguna as pg', 'pm.id_pengguna', '=', 'pg.id_pengguna')
                ->where('pm.id_peminjaman', $id_pm)
                ->select('pm.id_pengguna', 'pg.role as role_peminjam')
                ->first();

            $role_peminjam = $pm_info->role_peminjam ?? 'murid';
            $kolom_durasi  = in_array($role_peminjam, ['murid', 'guru', 'tendik'], true)
                ? "b.durasi_$role_peminjam AS durasi_role"
                : 'NULL AS durasi_role';

            $details = DB::table('detail_peminjaman as dp')
                ->join('barang as b', 'dp.id_barang', '=', 'b.id_barang')
                ->where('dp.id_peminjaman', $id_pm)
                ->select('dp.id_barang', 'dp.jumlah as jumlah_pinjam', 'b.jumlah_laik as stok', DB::raw($kolom_durasi))
                ->get();

            $ok           = true;
            $rows         = [];
            $durasi_menit = null;

            foreach ($details as $dObj) {
                $d = (array) $dObj;
                if ($d['stok'] < $d['jumlah_pinjam']) {
                    $ok = false;
                    break;
                }
                if (!is_null($d['durasi_role'])) {
                    $durasi_menit = is_null($durasi_menit)
                        ? (int) $d['durasi_role']
                        : min($durasi_menit, (int) $d['durasi_role']);
                }
                $rows[] = $d;
            }

            if (!$ok) {
                return redirect()->route('admin.peminjaman')->with('msg_error', 'Jumlah tidak mencukupi untuk menyetujui peminjaman ini.');
            }

            $now_time_setujui = date('H:i:s');
            $waktu_selesai    = (!is_null($durasi_menit) && $durasi_menit > 0)
                ? date('H:i:s', strtotime("+$durasi_menit minutes", strtotime($now_time_setujui)))
                : null;

            Peminjaman::where('id_peminjaman', $id_pm)->update([
                'status'        => 'dipinjam',
                'waktu_mulai'   => $now_time_setujui,
                'waktu_selesai' => $waktu_selesai,
            ]);

            foreach ($rows as $d) {
                $jm = (int) $d['jumlah_pinjam'];
                DB::table('barang')->where('id_barang', $d['id_barang'])->update([
                    'jumlah'      => DB::raw("jumlah - $jm"),
                    'jumlah_laik' => DB::raw("jumlah_laik - $jm"),
                ]);
            }

            $msg_ok = 'Peminjaman disetujui.';
            if (!is_null($durasi_menit)) {
                $msg_ok .= ' Batas waktu: ' . date('H:i', strtotime("+$durasi_menit minutes", strtotime($now_time_setujui))) . " ({$durasi_menit} menit).";
            }

            return redirect()->route('admin.peminjaman', ['success' => $msg_ok]);
        }

        if ($request->has('hapus_peminjaman')) {
            $id_pm = (int) $request->input('id_peminjaman');
            $pm    = Peminjaman::find($id_pm);

            if ($pm && $pm->status === 'dipinjam') {
                $details = DetailPeminjaman::where('id_peminjaman', $id_pm)->get();
                foreach ($details as $d) {
                    $jm = (int) $d->jumlah;
                    DB::table('barang')->where('id_barang', $d->id_barang)->update([
                        'jumlah'      => DB::raw("jumlah + $jm"),
                        'jumlah_laik' => DB::raw("jumlah_laik + $jm"),
                    ]);
                }
            }

            DetailPeminjaman::where('id_peminjaman', $id_pm)->delete();
            Peminjaman::where('id_peminjaman', $id_pm)->delete();

            return redirect()->route('admin.peminjaman', ['success' => 'Data peminjaman dihapus.']);
        }

        return redirect()->route('admin.peminjaman');
    }
}

