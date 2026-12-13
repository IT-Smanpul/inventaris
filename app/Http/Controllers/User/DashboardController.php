<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $id_pengguna = (string) $request->session()->get('id_pengguna');
        $nama_user   = $request->session()->get('nama', 'Pengguna');
        $role_user   = $request->session()->get('role', 'murid');

        $pinjam_aktif = Peminjaman::where('id_pengguna', $id_pengguna)
            ->whereIn('status', ['menunggu', 'dipinjam'])
            ->count();

        $total_pinjam = Peminjaman::where('id_pengguna', $id_pengguna)->count();

        $menunggu_count = Peminjaman::where('id_pengguna', $id_pengguna)
            ->where('status', 'menunggu')
            ->count();

        $terlambat_count = (int) Peminjaman::where('id_pengguna', $id_pengguna)
            ->where('status', 'dipinjam')
            ->whereNotNull('waktu_selesai')
            ->whereRaw("CONCAT(tanggal_pinjam, ' ', waktu_selesai) < NOW()")
            ->count();

        $search     = trim((string) $request->query('q', ''));
        $id_ruangan = (int) $request->query('ruangan', 0);

        $query = DB::table('barang as b')
            ->leftJoin('ruangan as r', 'b.id_ruangan', '=', 'r.id_ruangan')
            ->select('b.*', 'r.nama_ruangan')
            ->where('b.bisa_dipinjam', 1)
            ->where('b.jumlah_laik', '>', 0);

        if ($role_user === 'murid') {
            $query->where('b.pinjam_murid', 1);
        } elseif ($role_user === 'guru') {
            $query->where('b.pinjam_guru', 1);
        } elseif ($role_user === 'tendik') {
            $query->where('b.pinjam_tendik', 1);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('b.nama_barang', 'like', "%{$search}%")
                  ->orWhere('b.kode_barang', 'like', "%{$search}%");
            });
        }

        if ($id_ruangan > 0) {
            $query->where('b.id_ruangan', $id_ruangan);
        }

        $valid_per_page = [6, 12, 24, 48];
        $per_page_req   = (int) $request->query('per_page', 6);
        $per_page       = in_array($per_page_req, $valid_per_page, true) ? $per_page_req : 6;
        $page           = max(1, (int) $request->query('page', 1));

        $total_barang = (clone $query)->count();
        $total_pages  = max(1, (int) ceil($total_barang / $per_page));
        $page         = min($page, $total_pages);
        $offset       = ($page - 1) * $per_page;

        $barang_list = $query
            ->orderBy('b.nama_barang', 'asc')
            ->limit($per_page)
            ->offset($offset)
            ->get()
            ->map(fn ($b) => (array) $b)
            ->all();

        $ruangan_list = Ruangan::select('id_ruangan', 'nama_ruangan')
            ->orderBy('nama_ruangan')
            ->get()
            ->map(fn ($r) => $r->toArray())
            ->all();

        return view('user.dashboard', compact(
            'id_pengguna',
            'nama_user',
            'role_user',
            'pinjam_aktif',
            'total_pinjam',
            'menunggu_count',
            'terlambat_count',
            'search',
            'id_ruangan',
            'per_page',
            'page',
            'total_barang',
            'total_pages',
            'offset',
            'barang_list',
            'ruangan_list'
        ));
    }
}

