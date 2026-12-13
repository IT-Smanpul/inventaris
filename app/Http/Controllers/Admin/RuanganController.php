<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\Pengaduan;
use App\Models\Pengguna;
use App\Models\Ruangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;

class RuanganController extends Controller
{
    private function simpanFoto(Request $request, string $fileInput, int $idRuangan): string|false|null
    {
        if (!$request->hasFile($fileInput)) {
            return null;
        }
        $file = $request->file($fileInput);
        if (!$file || !$file->isValid()) {
            return null;
        }
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return false;
        }
        if ($file->getSize() > 3 * 1024 * 1024) {
            return false;
        }
        $dir = public_path('assets/ruangan');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $namaFile = 'room_' . $idRuangan . '_' . time() . '.' . $ext;
        if ($file->move($dir, $namaFile)) {
            return $namaFile;
        }
        return null;
    }

    public function index(Request $request): View
    {
        $msg_success = session('msg_success', $request->query('success', ''));
        $msg_error   = session('msg_error', '');

        $search           = trim((string) $request->query('q', ''));
        $kerusakan_req    = (string) $request->query('kerusakan', '');
        $filter_kerusakan = in_array($kerusakan_req, ['baik', 'ringan', 'sedang', 'berat'], true) ? $kerusakan_req : '';

        $valid_per_page = [5, 10, 20, 25, 50, 100];
        $per_page_req   = (int) $request->query('per_page', 5);
        $per_page       = in_array($per_page_req, $valid_per_page, true) ? $per_page_req : 5;
        $page           = max(1, (int) $request->query('page', 1));

        $baseQuery = DB::table('ruangan as r');

        if ($search !== '') {
            $baseQuery->where('r.nama_ruangan', 'like', "%{$search}%");
        }
        if ($filter_kerusakan === 'baik') {
            $baseQuery->where('r.persentase_kerusakan', '=', 0);
        } elseif ($filter_kerusakan === 'ringan') {
            $baseQuery->whereBetween('r.persentase_kerusakan', [1, 30]);
        } elseif ($filter_kerusakan === 'sedang') {
            $baseQuery->whereBetween('r.persentase_kerusakan', [31, 45]);
        } elseif ($filter_kerusakan === 'berat') {
            $baseQuery->where('r.persentase_kerusakan', '>', 45);
        }

        $total       = (clone $baseQuery)->count();
        $total_pages = max(1, (int) ceil($total / $per_page));
        $page        = min($page, $total_pages);
        $offset      = ($page - 1) * $per_page;

        $ruangan_list = $baseQuery
            ->leftJoin('barang as b', 'r.id_ruangan', '=', 'b.id_ruangan')
            ->select(
                'r.id_ruangan',
                'r.nama_ruangan',
                'r.keterangan',
                'r.foto',
                'r.panjang',
                'r.lebar',
                'r.persentase_kerusakan',
                DB::raw('COUNT(b.id_barang) as jml_barang'),
                DB::raw('COALESCE(SUM(b.jumlah), 0) as total_jumlah'),
                DB::raw('COALESCE(SUM(b.jumlah_laik), 0) as total_laik'),
                DB::raw('COALESCE(SUM(b.jumlah_tidak_laik), 0) as total_tidak_laik')
            )
            ->groupBy(
                'r.id_ruangan',
                'r.nama_ruangan',
                'r.keterangan',
                'r.foto',
                'r.panjang',
                'r.lebar',
                'r.persentase_kerusakan'
            )
            ->orderBy('r.nama_ruangan', 'asc')
            ->limit($per_page)
            ->offset($offset)
            ->get()
            ->map(fn ($r) => (array) $r)
            ->all();

        $nama_admin     = $request->session()->get('nama', 'Admin');
        $pending_count  = Pengguna::where('status', 'pending')->count();
        $pm_menunggu    = Peminjaman::where('status', 'menunggu')->count();
        $aduan_menunggu = Pengaduan::where('status', 'menunggu')->count();

        return view('admin.ruangan', compact(
            'msg_success',
            'msg_error',
            'search',
            'filter_kerusakan',
            'valid_per_page',
            'per_page',
            'page',
            'total',
            'total_pages',
            'offset',
            'ruangan_list',
            'nama_admin',
            'pending_count',
            'pm_menunggu',
            'aduan_menunggu'
        ));
    }

    public function handle(Request $request): RedirectResponse
    {
        if ($request->has('tambah_ruangan')) {
            $nama         = trim((string) $request->input('nama_ruangan', ''));
            $keterangan   = trim((string) $request->input('keterangan', ''));
            $panjang      = is_numeric($request->input('panjang')) ? (float) $request->input('panjang') : null;
            $lebar        = is_numeric($request->input('lebar')) ? (float) $request->input('lebar') : null;
            $persen_rusak = is_numeric($request->input('persentase_kerusakan'))
                ? min(100, max(0, (float) $request->input('persentase_kerusakan')))
                : 0;

            if ($nama === '') {
                return redirect()->route('admin.ruangan')->with('msg_error', 'Nama prasarana tidak boleh kosong.');
            }
            if (Ruangan::where('nama_ruangan', $nama)->exists()) {
                return redirect()->route('admin.ruangan')->with('msg_error', "Ruangan \"$nama\" sudah ada.");
            }

            $ruangan = Ruangan::create([
                'nama_ruangan'         => $nama,
                'keterangan'           => $keterangan !== '' ? $keterangan : null,
                'panjang'              => $panjang,
                'lebar'                => $lebar,
                'persentase_kerusakan' => $persen_rusak,
            ]);

            $foto_file = $this->simpanFoto($request, 'foto_ruangan', $ruangan->id_ruangan);
            if ($foto_file === false) {
                $ruangan->delete();
                return redirect()->route('admin.ruangan')->with('msg_error', 'Format foto tidak valid atau ukuran melebihi 3MB.');
            }

            if ($foto_file) {
                $ruangan->update(['foto' => $foto_file]);
            }

            return redirect()->route('admin.ruangan', ['success' => "Ruangan \"$nama\" berhasil ditambahkan."]);
        }

        if ($request->has('edit_ruangan')) {
            $id           = (int) $request->input('id_ruangan');
            $nama         = trim((string) $request->input('nama_ruangan', ''));
            $keterangan   = trim((string) $request->input('keterangan', ''));
            $panjang      = is_numeric($request->input('panjang')) ? (float) $request->input('panjang') : null;
            $lebar        = is_numeric($request->input('lebar')) ? (float) $request->input('lebar') : null;
            $persen_rusak = is_numeric($request->input('persentase_kerusakan'))
                ? min(100, max(0, (float) $request->input('persentase_kerusakan')))
                : 0;

            if ($nama === '') {
                return redirect()->route('admin.ruangan')->with('msg_error', 'Nama prasarana tidak boleh kosong.');
            }
            if (Ruangan::where('nama_ruangan', $nama)->where('id_ruangan', '!=', $id)->exists()) {
                return redirect()->route('admin.ruangan')->with('msg_error', "Nama ruangan \"$nama\" sudah digunakan.");
            }

            $ruangan   = Ruangan::findOrFail($id);
            $foto_lama = $ruangan->foto;

            if ($request->has('hapus_foto') && $foto_lama) {
                $pl = public_path('assets/ruangan/' . $foto_lama);
                if (file_exists($pl)) {
                    @unlink($pl);
                }
                $foto_lama = null;
            }

            $foto_baru = $this->simpanFoto($request, 'foto_ruangan', $id);
            if ($foto_baru === false) {
                return redirect()->route('admin.ruangan')->with('msg_error', 'Format foto tidak valid atau ukuran melebihi 3MB.');
            }

            if ($foto_baru) {
                if ($foto_lama) {
                    $pl2 = public_path('assets/ruangan/' . $foto_lama);
                    if (file_exists($pl2)) {
                        @unlink($pl2);
                    }
                }
                $foto_lama = $foto_baru;
            }

            $ruangan->update([
                'nama_ruangan'         => $nama,
                'keterangan'           => $keterangan !== '' ? $keterangan : null,
                'foto'                 => $foto_lama,
                'panjang'              => $panjang,
                'lebar'                => $lebar,
                'persentase_kerusakan' => $persen_rusak,
            ]);

            return redirect()->route('admin.ruangan', ['success' => 'Prasarana berhasil diperbarui.']);
        }

        if ($request->has('hapus_ruangan')) {
            $id = (int) $request->input('id_ruangan');
            if (Barang::where('id_ruangan', $id)->exists()) {
                return redirect()->route('admin.ruangan')->with('msg_error', 'Ruangan tidak bisa dihapus karena masih memiliki barang.');
            }

            $ruangan = Ruangan::find($id);
            if ($ruangan) {
                if ($ruangan->foto) {
                    $path = public_path('assets/ruangan/' . $ruangan->foto);
                    if (file_exists($path)) {
                        @unlink($path);
                    }
                }
                $ruangan->delete();
            }

            return redirect()->route('admin.ruangan', ['success' => 'Prasarana berhasil dihapus.']);
        }

        if ($request->has('import_ruangan_excel')) {
            if (!$request->hasFile('excel_ruangan') || !$request->file('excel_ruangan')->isValid()) {
                return redirect()->route('admin.ruangan')->with('msg_error', 'Gagal upload file. Pastikan file Excel dipilih dengan benar.');
            }

            $file = $request->file('excel_ruangan');
            $ext  = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
                return redirect()->route('admin.ruangan')->with('msg_error', 'Format file harus Excel (.xlsx / .xls) atau CSV.');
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
                        foreach ($sheetRow->getCellIterator('A', 'F') as $cell) {
                            $cells[] = trim((string) $cell->getValue());
                        }
                        if (count(array_filter($cells)) > 0) {
                            $rows[] = $cells;
                        }
                    }
                } catch (\Exception $e) {
                    return redirect()->route('admin.ruangan')->with('msg_error', 'Gagal membaca file Excel: ' . e($e->getMessage()));
                }
            }

            if (empty($rows)) {
                return redirect()->route('admin.ruangan')->with('msg_error', 'File kosong atau tidak ada data selain header.');
            }

            $ok     = 0;
            $skip   = 0;
            $errors = [];
            $rowNum = 1;
            foreach ($rows as $data) {
                $rowNum++;
                $nama_r  = trim((string) ($data[0] ?? ''));
                $ket     = trim((string) ($data[1] ?? ''));
                $panjang = isset($data[2]) && is_numeric($data[2]) ? (float) $data[2] : null;
                $lebar   = isset($data[3]) && is_numeric($data[3]) ? (float) $data[3] : null;
                $persen  = isset($data[4]) && is_numeric($data[4]) ? min(100, max(0, (float) $data[4])) : 0;

                if ($nama_r === '') {
                    $skip++;
                    $errors[] = "Baris $rowNum: Nama ruangan kosong.";
                    continue;
                }
                if (Ruangan::where('nama_ruangan', $nama_r)->exists()) {
                    $skip++;
                    $errors[] = "Baris $rowNum: Nama '$nama_r' sudah ada.";
                    continue;
                }

                Ruangan::create([
                    'nama_ruangan'         => $nama_r,
                    'keterangan'           => $ket !== '' ? $ket : null,
                    'panjang'              => $panjang,
                    'lebar'                => $lebar,
                    'persentase_kerusakan' => $persen,
                ]);
                $ok++;
            }

            $pesan = "$ok prasarana berhasil diimport" . ($skip ? ", $skip baris dilewati." : '.');
            if ($ok > 0) {
                return redirect()->route('admin.ruangan', ['success' => $pesan]);
            }

            $msg_error = !empty($errors)
                ? implode('<br>', array_slice($errors, 0, 5)) . (count($errors) > 5 ? '<br>...dan lainnya.' : '')
                : 'Tidak ada data yang berhasil diimport. Periksa format file.';

            return redirect()->route('admin.ruangan')->with('msg_error', $msg_error);
        }

        return redirect()->route('admin.ruangan');
    }
}

