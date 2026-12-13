<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\DetailPeminjaman;
use App\Models\Peminjaman;
use App\Models\Pengaduan;
use App\Models\Pengguna;
use App\Models\Ruangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;

class BarangController extends Controller
{
    private function uploadFoto(Request $request, string $existing = ''): string
    {
        if (!$request->hasFile('foto')) {
            return $existing;
        }
        $file = $request->file('foto');
        if (!$file || !$file->isValid()) {
            return $existing;
        }
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file->getMimeType(), $allowed, true)) {
            return $existing;
        }
        $ext  = strtolower($file->getClientOriginalExtension());
        $name = 'barang_' . time() . '_' . rand(100, 999) . '.' . $ext;
        $dest = public_path('assets/foto_barang');
        if (!is_dir($dest)) {
            mkdir($dest, 0755, true);
        }
        if ($file->move($dest, $name)) {
            if ($existing !== '' && file_exists($dest . '/' . $existing)) {
                @unlink($dest . '/' . $existing);
            }
            return $name;
        }
        return $existing;
    }

    public function index(Request $request): View
    {
        $id_ruangan   = (int) $request->query('ruangan', 0);
        $nama_ruangan = '';

        if ($id_ruangan > 0) {
            $r = Ruangan::find($id_ruangan);
            $nama_ruangan = $r ? $r->nama_ruangan : '';
        }
        if ($nama_ruangan === '' && $request->has('nama')) {
            $nama_ruangan = (string) $request->query('nama', '');
        }

        $ruangan_all = Ruangan::select('id_ruangan', 'nama_ruangan')
            ->orderBy('nama_ruangan', 'asc')
            ->get()
            ->map(fn ($rv) => $rv->toArray())
            ->all();

        $msg_success = session('msg_success', $request->query('success', ''));
        $msg_error   = session('msg_error', '');

        $search         = trim((string) $request->query('q', ''));
        $filter_ruangan = (int) $request->query('filter_ruangan', 0);
        $laik_req       = (string) $request->query('filter_laik', '');
        $filter_laik    = in_array($laik_req, ['laik', 'tidak_laik'], true) ? $laik_req : '';

        $valid_per_page = [5, 10, 20, 25, 50, 100];
        $per_page_req   = (int) $request->query('per_page', 5);
        $per_page       = in_array($per_page_req, $valid_per_page, true) ? $per_page_req : 5;
        $page           = max(1, (int) $request->query('page', 1));

        $baseQuery = DB::table('barang as b');

        if ($id_ruangan > 0) {
            $baseQuery->where('b.id_ruangan', $id_ruangan);
        } elseif ($filter_ruangan > 0) {
            $baseQuery->where('b.id_ruangan', $filter_ruangan);
        }

        if ($filter_laik === 'laik') {
            $baseQuery->where('b.jumlah_laik', '>', 0);
        } elseif ($filter_laik === 'tidak_laik') {
            $baseQuery->where('b.jumlah_tidak_laik', '>', 0);
        }

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('b.nama_barang', 'like', "%{$search}%")
                  ->orWhere('b.kode_barang', 'like', "%{$search}%");
            });
        }

        $total       = (clone $baseQuery)->count();
        $total_pages = max(1, (int) ceil($total / $per_page));
        $page        = min($page, $total_pages);
        $offset      = ($page - 1) * $per_page;

        $sum_q = (clone $baseQuery)->select(
            DB::raw('COALESCE(SUM(b.jumlah_laik), 0) as total_laik'),
            DB::raw('COALESCE(SUM(b.jumlah_tidak_laik), 0) as total_tidak_laik')
        )->first();

        $total_laik       = (int) ($sum_q->total_laik ?? 0);
        $total_tidak_laik = (int) ($sum_q->total_tidak_laik ?? 0);

        $barang_rows = $baseQuery
            ->leftJoin('ruangan as r', 'b.id_ruangan', '=', 'r.id_ruangan')
            ->select('b.*', 'r.nama_ruangan')
            ->orderBy('b.nama_barang', 'asc')
            ->limit($per_page)
            ->offset($offset)
            ->get()
            ->map(fn ($b) => (array) $b)
            ->all();

        $pending_count  = Pengguna::where('status', 'pending')->count();
        $pm_menunggu    = Peminjaman::where('status', 'menunggu')->count();
        $aduan_menunggu = Pengaduan::where('status', 'menunggu')->count();

        return view('admin.barang', compact(
            'id_ruangan',
            'nama_ruangan',
            'ruangan_all',
            'msg_success',
            'msg_error',
            'search',
            'filter_ruangan',
            'filter_laik',
            'valid_per_page',
            'per_page',
            'page',
            'total',
            'total_pages',
            'offset',
            'total_laik',
            'total_tidak_laik',
            'barang_rows',
            'pending_count',
            'pm_menunggu',
            'aduan_menunggu'
        ));
    }

    public function handle(Request $request): RedirectResponse
    {
        $id_ruangan   = (int) $request->query('ruangan', $request->input('ruangan_redirect', 0));
        $nama_ruangan = (string) $request->query('nama', '');

        $buildRedirectParams = function (string $successMsg = '') use ($id_ruangan, $nama_ruangan): array {
            $params = [];
            if ($id_ruangan > 0) {
                $params['ruangan'] = $id_ruangan;
                if ($nama_ruangan !== '') {
                    $params['nama'] = $nama_ruangan;
                }
            }
            if ($successMsg !== '') {
                $params['success'] = $successMsg;
            }
            return $params;
        };

        if ($request->has('tambah_barang')) {
            $kode            = trim((string) $request->input('kode_barang', ''));
            $nama            = trim((string) $request->input('nama_barang', ''));
            $id_r            = (int) $request->input('id_ruangan_barang', 0);
            $kategori_raw    = (string) $request->input('kategori', 'Barang Statis');
            $kategori        = in_array($kategori_raw, ['Barang Statis', 'Barang Habis Pakai'], true) ? $kategori_raw : 'Barang Statis';
            $jumlah_laik     = max(0, (int) $request->input('jumlah_laik', 0));
            $jumlah_tdk_laik = max(0, (int) $request->input('jumlah_tidak_laik', 0));
            $jumlah          = $jumlah_laik + $jumlah_tdk_laik;
            $deskripsi       = trim((string) $request->input('deskripsi', ''));
            $spesifikasi     = trim((string) $request->input('spesifikasi', ''));
            $sumber_dana     = trim((string) $request->input('sumber_dana', ''));
            $tgl_beli        = trim((string) $request->input('tanggal_pembelian', ''));
            $bisa_dipinjam   = $request->has('bisa_dipinjam') ? 1 : 0;
            $pinjam_murid    = $request->has('pinjam_murid') ? 1 : 0;
            $pinjam_guru     = $request->has('pinjam_guru') ? 1 : 0;
            $pinjam_tendik   = $request->has('pinjam_tendik') ? 1 : 0;
            $durasi_murid    = ($bisa_dipinjam && $pinjam_murid && $request->filled('durasi_murid')) ? max(1, (int) $request->input('durasi_murid')) : null;
            $durasi_guru     = ($bisa_dipinjam && $pinjam_guru && $request->filled('durasi_guru')) ? max(1, (int) $request->input('durasi_guru')) : null;
            $durasi_tendik   = ($bisa_dipinjam && $pinjam_tendik && $request->filled('durasi_tendik')) ? max(1, (int) $request->input('durasi_tendik')) : null;

            if ($nama === '') {
                return redirect()->route('admin.barang', $buildRedirectParams())->with('msg_error', 'Nama sarana tidak boleh kosong.');
            }
            if (!$id_r) {
                return redirect()->route('admin.barang', $buildRedirectParams())->with('msg_error', 'Letak / Prasarana wajib dipilih.');
            }
            if ($kode !== '' && Barang::where('kode_barang', $kode)->exists()) {
                return redirect()->route('admin.barang', $buildRedirectParams())->with('msg_error', "Kode sarana \"$kode\" sudah digunakan. Gunakan kode yang berbeda.");
            }

            $foto_name = $this->uploadFoto($request);

            Barang::create([
                'kode_barang'       => $kode !== '' ? $kode : null,
                'nama_barang'       => $nama,
                'id_ruangan'        => $id_r,
                'jumlah'            => $jumlah,
                'jumlah_laik'       => $jumlah_laik,
                'jumlah_tidak_laik' => $jumlah_tdk_laik,
                'deskripsi'         => $deskripsi !== '' ? $deskripsi : null,
                'spesifikasi'       => $spesifikasi !== '' ? $spesifikasi : null,
                'bisa_dipinjam'     => $bisa_dipinjam,
                'pinjam_murid'      => $pinjam_murid,
                'pinjam_guru'       => $pinjam_guru,
                'pinjam_tendik'     => $pinjam_tendik,
                'durasi_murid'      => $durasi_murid,
                'durasi_guru'       => $durasi_guru,
                'durasi_tendik'     => $durasi_tendik,
                'foto'              => $foto_name !== '' ? $foto_name : null,
                'kategori'          => $kategori,
                'sumber_dana'       => $sumber_dana !== '' ? $sumber_dana : null,
                'tanggal_pembelian' => $tgl_beli !== '' ? $tgl_beli : null,
            ]);

            return redirect()->route('admin.barang', $buildRedirectParams("Barang \"$nama\" berhasil ditambahkan."));
        }

        if ($request->has('edit_barang')) {
            $id_b            = (int) $request->input('id_barang');
            $kode            = trim((string) $request->input('kode_barang', ''));
            $nama            = trim((string) $request->input('nama_barang', ''));
            $id_r            = (int) $request->input('id_ruangan_barang', 0);
            $kategori_raw    = (string) $request->input('kategori', 'Barang Statis');
            $kategori        = in_array($kategori_raw, ['Barang Statis', 'Barang Habis Pakai'], true) ? $kategori_raw : 'Barang Statis';
            $jumlah_laik     = max(0, (int) $request->input('jumlah_laik', 0));
            $jumlah_tdk_laik = max(0, (int) $request->input('jumlah_tidak_laik', 0));
            $jumlah          = $jumlah_laik + $jumlah_tdk_laik;
            $deskripsi       = trim((string) $request->input('deskripsi', ''));
            $spesifikasi     = trim((string) $request->input('spesifikasi', ''));
            $sumber_dana     = trim((string) $request->input('sumber_dana', ''));
            $tgl_beli        = trim((string) $request->input('tanggal_pembelian', ''));
            $bisa_dipinjam   = $request->has('bisa_dipinjam') ? 1 : 0;
            $pinjam_murid    = $request->has('pinjam_murid') ? 1 : 0;
            $pinjam_guru     = $request->has('pinjam_guru') ? 1 : 0;
            $pinjam_tendik   = $request->has('pinjam_tendik') ? 1 : 0;
            $durasi_murid    = ($bisa_dipinjam && $pinjam_murid && $request->filled('durasi_murid')) ? max(1, (int) $request->input('durasi_murid')) : null;
            $durasi_guru     = ($bisa_dipinjam && $pinjam_guru && $request->filled('durasi_guru')) ? max(1, (int) $request->input('durasi_guru')) : null;
            $durasi_tendik   = ($bisa_dipinjam && $pinjam_tendik && $request->filled('durasi_tendik')) ? max(1, (int) $request->input('durasi_tendik')) : null;
            $foto_existing   = trim((string) $request->input('foto_existing', ''));

            if ($nama === '') {
                return redirect()->route('admin.barang', $buildRedirectParams())->with('msg_error', 'Nama sarana tidak boleh kosong.');
            }
            if (!$id_r) {
                return redirect()->route('admin.barang', $buildRedirectParams())->with('msg_error', 'Letak / Prasarana wajib dipilih.');
            }
            if ($kode !== '' && Barang::where('kode_barang', $kode)->where('id_barang', '!=', $id_b)->exists()) {
                return redirect()->route('admin.barang', $buildRedirectParams())->with('msg_error', "Kode sarana \"$kode\" sudah digunakan oleh sarana lain. Gunakan kode yang berbeda.");
            }

            $foto_name = $request->hasFile('foto') ? $this->uploadFoto($request, $foto_existing) : $foto_existing;

            $barang = Barang::findOrFail($id_b);
            $barang->update([
                'kode_barang'       => $kode !== '' ? $kode : null,
                'nama_barang'       => $nama,
                'id_ruangan'        => $id_r,
                'kategori'          => $kategori,
                'jumlah'            => $jumlah,
                'jumlah_laik'       => $jumlah_laik,
                'jumlah_tidak_laik' => $jumlah_tdk_laik,
                'deskripsi'         => $deskripsi !== '' ? $deskripsi : null,
                'spesifikasi'       => $spesifikasi !== '' ? $spesifikasi : null,
                'bisa_dipinjam'     => $bisa_dipinjam,
                'pinjam_murid'      => $pinjam_murid,
                'pinjam_guru'       => $pinjam_guru,
                'pinjam_tendik'     => $pinjam_tendik,
                'durasi_murid'      => $durasi_murid,
                'durasi_guru'       => $durasi_guru,
                'durasi_tendik'     => $durasi_tendik,
                'foto'              => $foto_name !== '' ? $foto_name : null,
                'sumber_dana'       => $sumber_dana !== '' ? $sumber_dana : null,
                'tanggal_pembelian' => $tgl_beli !== '' ? $tgl_beli : null,
            ]);

            return redirect()->route('admin.barang', $buildRedirectParams('Barang berhasil diperbarui.'));
        }

        if ($request->has('hapus_barang')) {
            $id_b = (int) $request->input('id_barang');
            $cek_aktif = DB::table('detail_peminjaman as dp')
                ->join('peminjaman as pm', 'dp.id_peminjaman', '=', 'pm.id_peminjaman')
                ->where('dp.id_barang', $id_b)
                ->whereIn('pm.status', ['menunggu', 'dipinjam'])
                ->count();

            if ($cek_aktif > 0) {
                return redirect()->route('admin.barang', $buildRedirectParams())->with('msg_error', 'Sarana tidak bisa dihapus karena masih ada peminjaman aktif yang menggunakan barang ini.');
            }

            $pm_ids = DB::table('detail_peminjaman as dp')
                ->join('peminjaman as pm', 'dp.id_peminjaman', '=', 'pm.id_peminjaman')
                ->where('dp.id_barang', $id_b)
                ->whereNotIn('pm.status', ['menunggu', 'dipinjam'])
                ->distinct()
                ->pluck('dp.id_peminjaman')
                ->all();

            DetailPeminjaman::where('id_barang', $id_b)->delete();

            if (!empty($pm_ids)) {
                Peminjaman::whereIn('id_peminjaman', $pm_ids)
                    ->whereNotIn('id_peminjaman', DetailPeminjaman::select('id_peminjaman'))
                    ->delete();
            }

            Barang::where('id_barang', $id_b)->delete();

            return redirect()->route('admin.barang', $buildRedirectParams('Barang berhasil dihapus.'));
        }

        if ($request->has('import_barang_excel')) {
            if (!$request->hasFile('excel_barang') || !$request->file('excel_barang')->isValid()) {
                return redirect()->route('admin.barang', $buildRedirectParams())->with('msg_error', 'Gagal upload file. Pastikan file Excel dipilih dengan benar.');
            }

            $file = $request->file('excel_barang');
            $ext  = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
                return redirect()->route('admin.barang', $buildRedirectParams())->with('msg_error', 'Format file harus Excel (.xlsx / .xls) atau CSV.');
            }

            $rows    = [];
            $tmpPath = $file->getRealPath();

            if ($ext === 'csv') {
                $handle = fopen($tmpPath, 'r');
                $r      = 0;
                while (($row = fgetcsv($handle, 2000, ',')) !== false) {
                    $r++;
                    if ($r === 1) {
                        continue;
                    }
                    $rows[] = $row;
                }
                fclose($handle);
            } else {
                try {
                    $spreadsheet = IOFactory::load($tmpPath);
                    $sheet       = $spreadsheet->getActiveSheet();
                    $firstRow    = true;
                    foreach ($sheet->getRowIterator() as $sheetRow) {
                        if ($firstRow) {
                            $firstRow = false;
                            continue;
                        }
                        $cells = [];
                        foreach ($sheetRow->getCellIterator('A', 'K') as $cell) {
                            $cells[] = trim((string) $cell->getValue());
                        }
                        if (count(array_filter($cells)) > 0) {
                            $rows[] = $cells;
                        }
                    }
                } catch (\Exception $e) {
                    return redirect()->route('admin.barang', $buildRedirectParams())->with('msg_error', 'Gagal membaca file Excel: ' . e($e->getMessage()));
                }
            }

            if (empty($rows)) {
                return redirect()->route('admin.barang', $buildRedirectParams())->with('msg_error', 'File kosong atau tidak ada data selain header.');
            }

            $ok     = 0;
            $skip   = 0;
            $errors = [];
            $rowNum = 1;
            foreach ($rows as $data) {
                $rowNum++;
                $kode        = trim((string) ($data[0] ?? ''));
                $nama        = trim((string) ($data[1] ?? ''));
                $nama_r      = trim((string) ($data[2] ?? ''));
                $laik        = max(0, (int) ($data[4] ?? 0));
                $tdk_laik    = max(0, (int) ($data[5] ?? 0));
                $jumlah      = $laik + $tdk_laik;
                $bisa_pinjam = in_array(strtolower(trim((string) ($data[6] ?? 'ya'))), ['ya', 'yes', '1', 'true'], true) ? 1 : 0;
                $sumber_dana = trim((string) ($data[7] ?? ''));
                $tgl_beli    = trim((string) ($data[8] ?? ''));
                $deskripsi   = trim((string) ($data[9] ?? ''));
                $spesifikasi = trim((string) ($data[10] ?? ''));

                if ($nama === '') {
                    $skip++;
                    $errors[] = "Baris $rowNum: Nama barang kosong.";
                    continue;
                }
                if ($nama_r === '') {
                    $skip++;
                    $errors[] = "Baris $rowNum: Data ruangan kosong.";
                    continue;
                }
                if ($kode !== '' && Barang::where('kode_barang', $kode)->exists()) {
                    $skip++;
                    $errors[] = "Baris $rowNum: Kode '$kode' sudah ada.";
                    continue;
                }

                $r_row = Ruangan::where('nama_ruangan', $nama_r)->first();
                if (!$r_row) {
                    $skip++;
                    $errors[] = "Baris $rowNum: Ruangan '$nama_r' tidak ditemukan.";
                    continue;
                }

                $tgl_formatted = ($tgl_beli !== '' && strtotime($tgl_beli)) ? date('Y-m-d', strtotime($tgl_beli)) : null;

                Barang::create([
                    'kode_barang'       => $kode !== '' ? $kode : null,
                    'nama_barang'       => $nama,
                    'id_ruangan'        => $r_row->id_ruangan,
                    'jumlah'            => $jumlah,
                    'jumlah_laik'       => $laik,
                    'jumlah_tidak_laik' => $tdk_laik,
                    'deskripsi'         => $deskripsi !== '' ? $deskripsi : null,
                    'spesifikasi'       => $spesifikasi !== '' ? $spesifikasi : null,
                    'bisa_dipinjam'     => $bisa_pinjam,
                    'sumber_dana'       => $sumber_dana !== '' ? $sumber_dana : null,
                    'tanggal_pembelian' => $tgl_formatted,
                ]);
                $ok++;
            }

            $pesan = "$ok barang berhasil diimport" . ($skip ? ", $skip baris dilewati." : '.');
            if ($ok > 0) {
                return redirect()->route('admin.barang', $buildRedirectParams($pesan));
            }

            $msg_error = !empty($errors)
                ? implode('<br>', array_slice($errors, 0, 5)) . (count($errors) > 5 ? '<br>...dan lainnya.' : '')
                : 'Tidak ada data yang berhasil diimport. Periksa format file.';

            return redirect()->route('admin.barang', $buildRedirectParams())->with('msg_error', $msg_error);
        }

        return redirect()->route('admin.barang', $buildRedirectParams());
    }
}

