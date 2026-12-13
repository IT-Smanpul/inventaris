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
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;

class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $msg_success = session('msg_success', $request->query('success', ''));
        $msg_error   = session('msg_error', '');

        $search      = trim((string) $request->query('q', ''));
        $role_req    = (string) $request->query('role', '');
        $filter_role = in_array($role_req, ['admin', 'murid', 'guru', 'tendik'], true) ? $role_req : '';

        $valid_per_page = [5, 10, 20, 25, 50, 100];
        $per_page_req   = (int) $request->query('per_page', 5);
        $per_page       = in_array($per_page_req, $valid_per_page, true) ? $per_page_req : 5;
        $page           = max(1, (int) $request->query('page', 1));

        $baseQuery = DB::table('pengguna as p');

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('p.nama', 'like', "%{$search}%")
                  ->orWhere('p.username', 'like', "%{$search}%")
                  ->orWhere('p.email', 'like', "%{$search}%");
            });
        }
        if ($filter_role !== '') {
            $baseQuery->where('p.role', $filter_role);
        }

        $total       = (clone $baseQuery)->count();
        $total_pages = max(1, (int) ceil($total / $per_page));
        $page        = min($page, $total_pages);
        $offset      = ($page - 1) * $per_page;

        $pengguna_rows = $baseQuery
            ->select(
                'p.*',
                DB::raw("(SELECT COUNT(*) FROM peminjaman pm WHERE pm.id_pengguna = p.id_pengguna AND pm.status IN ('menunggu', 'dipinjam')) AS pinjam_aktif")
            )
            ->orderBy('p.nama', 'asc')
            ->limit($per_page)
            ->offset($offset)
            ->get()
            ->map(fn ($p) => (array) $p)
            ->all();

        $pending_list = Pengguna::where('status', 'pending')
            ->orderBy('id_pengguna', 'asc')
            ->get()
            ->map(fn ($p) => $p->toArray())
            ->all();

        $role_cfg = [
            'admin'  => ['Admin',   'badge-danger'],
            'murid'  => ['Murid',   'badge-info'],
            'guru'   => ['Guru',    'badge-success'],
            'tendik' => ['Tendik',  'badge-warning'],
        ];

        $pending_count  = count($pending_list);
        $pm_menunggu    = Peminjaman::where('status', 'menunggu')->count();
        $aduan_menunggu = Pengaduan::where('status', 'menunggu')->count();
        $nama_admin     = $request->session()->get('nama', 'Admin');

        $stats = [];
        foreach (['admin', 'murid', 'guru', 'tendik'] as $r) {
            $stats[$r] = Pengguna::where('role', $r)->count();
        }
        $stats['total'] = array_sum($stats);

        return view('admin.pengguna', compact(
            'msg_success',
            'msg_error',
            'search',
            'filter_role',
            'valid_per_page',
            'per_page',
            'page',
            'total',
            'total_pages',
            'offset',
            'pengguna_rows',
            'pending_list',
            'role_cfg',
            'pending_count',
            'pm_menunggu',
            'aduan_menunggu',
            'nama_admin',
            'stats'
        ));
    }

    public function handle(Request $request): RedirectResponse
    {
        $my_id = (string) $request->session()->get('id_pengguna');

        if ($request->has('tambah_pengguna')) {
            $id       = trim((string) $request->input('id_pengguna', ''));
            $nama     = trim((string) $request->input('nama', ''));
            $email    = trim((string) $request->input('email', ''));
            $username = trim((string) $request->input('username', ''));
            $password = trim((string) $request->input('password', ''));
            $role_raw = (string) $request->input('role', 'murid');
            $role     = in_array($role_raw, ['admin', 'murid', 'guru', 'tendik'], true) ? $role_raw : 'murid';

            if ($id === '') {
                return redirect()->route('admin.pengguna')->with('msg_error', 'ID Pengguna tidak boleh kosong.');
            }
            if ($nama === '' || $username === '' || $password === '') {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Nama, username, dan password tidak boleh kosong.');
            }
            if (Pengguna::where('id_pengguna', $id)->exists()) {
                return redirect()->route('admin.pengguna')->with('msg_error', "ID Pengguna \"$id\" sudah digunakan.");
            }
            if (Pengguna::where('username', $username)->exists()) {
                return redirect()->route('admin.pengguna')->with('msg_error', "Username \"$username\" sudah digunakan.");
            }

            Pengguna::create([
                'id_pengguna' => $id,
                'nama'        => $nama,
                'email'       => $email,
                'username'    => $username,
                'password'    => Hash::make($password),
                'role'        => $role,
                'status'      => 'aktif',
            ]);

            return redirect()->route('admin.pengguna', ['success' => "Pengguna \"$nama\" berhasil ditambahkan."]);
        }

        if ($request->has('edit_pengguna')) {
            $id_lama  = trim((string) $request->input('id_pengguna_lama', ''));
            $id_baru  = trim((string) $request->input('id_pengguna', ''));
            $nama     = trim((string) $request->input('nama', ''));
            $email    = trim((string) $request->input('email', ''));
            $username = trim((string) $request->input('username', ''));
            $role_raw = (string) $request->input('role', 'murid');
            $role     = in_array($role_raw, ['admin', 'murid', 'guru', 'tendik'], true) ? $role_raw : 'murid';

            $target_pg = Pengguna::find($id_lama);

            if ($nama === '' || $username === '') {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Nama dan username tidak boleh kosong.');
            }
            if ($id_lama === $my_id && $role !== 'admin') {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
            }
            if ($id_lama !== $my_id && $target_pg && $target_pg->role === 'admin' && $target_pg->status === 'aktif') {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Akun admin aktif tidak dapat diedit. Nonaktifkan terlebih dahulu.');
            }
            if (Pengguna::where('username', $username)->where('id_pengguna', '!=', $id_lama)->exists()) {
                return redirect()->route('admin.pengguna')->with('msg_error', "Username \"$username\" sudah digunakan pengguna lain.");
            }

            DB::table('pengguna')->where('id_pengguna', $id_lama)->update([
                'id_pengguna' => $id_baru,
                'nama'        => $nama,
                'email'       => $email,
                'username'    => $username,
                'role'        => $role,
            ]);

            if ($id_lama === $my_id) {
                $request->session()->put('nama', $nama);
                $request->session()->put('id_pengguna', $id_baru);
            }

            return redirect()->route('admin.pengguna', ['success' => 'Data pengguna berhasil diperbarui.']);
        }

        if ($request->has('hapus_pengguna')) {
            $id = trim((string) $request->input('id_pengguna', ''));

            if ($id === $my_id) {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Anda tidak dapat menghapus akun Anda sendiri.');
            }

            $target_pg = Pengguna::find($id);
            if ($target_pg && $target_pg->role === 'admin') {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Akun admin tidak dapat dihapus melalui halaman ini.');
            }

            $cek = Peminjaman::where('id_pengguna', $id)->whereIn('status', ['menunggu', 'dipinjam'])->count();
            if ($cek > 0) {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Pengguna tidak bisa dihapus karena masih memiliki peminjaman aktif.');
            }

            $pm_ids = Peminjaman::where('id_pengguna', $id)->pluck('id_peminjaman')->all();
            if (!empty($pm_ids)) {
                DetailPeminjaman::whereIn('id_peminjaman', $pm_ids)->delete();
                Peminjaman::where('id_pengguna', $id)->delete();
            }
            Pengguna::where('id_pengguna', $id)->delete();

            return redirect()->route('admin.pengguna', ['success' => 'Pengguna berhasil dihapus.']);
        }

        if ($request->has('reset_password')) {
            $id           = trim((string) $request->input('id_pengguna', ''));
            $new_password = trim((string) $request->input('new_password', ''));

            $target_pg = Pengguna::find($id);
            if ($target_pg && $target_pg->role === 'admin' && $id !== $my_id && $target_pg->status === 'aktif') {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Password akun admin aktif tidak dapat direset. Nonaktifkan terlebih dahulu.');
            }
            if ($new_password === '') {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Password baru tidak boleh kosong.');
            }
            if (strlen($new_password) < 6) {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Password minimal 6 karakter.');
            }

            Pengguna::where('id_pengguna', $id)->update([
                'password' => Hash::make($new_password),
            ]);

            return redirect()->route('admin.pengguna', ['success' => 'Password berhasil direset.']);
        }

        if ($request->has('import_csv')) {
            if (!$request->hasFile('csv_file') || !$request->file('csv_file')->isValid()) {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Gagal upload file. Pastikan file Excel dipilih dengan benar.');
            }

            $file = $request->file('csv_file');
            $ext  = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Format file harus Excel (.xlsx / .xls) atau CSV.');
            }

            $rows    = [];
            $tmpPath = $file->getRealPath();

            if ($ext === 'csv') {
                $handle = fopen($tmpPath, 'r');
                $r      = 0;
                while (($row = fgetcsv($handle, 1000, ',')) !== false) {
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
                        foreach ($sheetRow->getCellIterator() as $cell) {
                            $cells[] = (string) $cell->getValue();
                        }
                        if (count($cells) >= 5) {
                            $rows[] = $cells;
                        }
                    }
                } catch (\Exception $e) {
                    return redirect()->route('admin.pengguna')->with('msg_error', 'Gagal membaca file Excel: ' . e($e->getMessage()));
                }
            }

            if (empty($rows)) {
                return redirect()->route('admin.pengguna')->with('msg_error', 'File kosong atau tidak ada data selain header.');
            }

            $ok     = 0;
            $skip   = 0;
            $errors = [];
            $rowNum = 1;
            foreach ($rows as $data) {
                $rowNum++;
                $id_p  = trim((string) ($data[0] ?? ''));
                $nama  = trim((string) ($data[1] ?? ''));
                $email = trim((string) ($data[2] ?? ''));
                $uname = trim((string) ($data[3] ?? ''));
                $pass  = trim((string) ($data[4] ?? ''));
                $role  = isset($data[5]) && in_array(trim((string) $data[5]), ['admin', 'murid', 'guru', 'tendik'], true)
                    ? trim((string) $data[5])
                    : 'murid';

                if ($id_p === '') {
                    $skip++;
                    $errors[] = "Baris $rowNum: ID Pengguna kosong.";
                    continue;
                }
                if ($nama === '' || $uname === '' || $pass === '') {
                    $skip++;
                    continue;
                }
                if (Pengguna::where('id_pengguna', $id_p)->exists()) {
                    $skip++;
                    $errors[] = "Baris $rowNum: ID '$id_p' sudah ada.";
                    continue;
                }
                if (Pengguna::where('username', $uname)->exists()) {
                    $skip++;
                    $errors[] = "Baris $rowNum: username '$uname' sudah ada.";
                    continue;
                }

                Pengguna::create([
                    'id_pengguna' => $id_p,
                    'nama'        => $nama,
                    'email'       => $email,
                    'username'    => $uname,
                    'password'    => Hash::make($pass),
                    'role'        => $role,
                    'status'      => 'aktif',
                ]);
                $ok++;
            }

            $pesan = "$ok pengguna berhasil diimport" . ($skip ? ", $skip baris dilewati." : '.');
            if ($ok > 0) {
                return redirect()->route('admin.pengguna', ['success' => $pesan]);
            }

            $msg_error = !empty($errors)
                ? implode('<br>', array_slice($errors, 0, 5)) . (count($errors) > 5 ? '<br>...dan lainnya.' : '')
                : 'Tidak ada data yang berhasil diimport. Periksa format file.';

            return redirect()->route('admin.pengguna')->with('msg_error', $msg_error);
        }

        if ($request->has('approve_pengguna')) {
            $id = trim((string) $request->input('id_pengguna', ''));
            Pengguna::where('id_pengguna', $id)->update(['status' => 'aktif']);
            return redirect()->route('admin.pengguna', ['success' => 'Akun berhasil diaktifkan.']);
        }

        if ($request->has('nonaktifkan_admin')) {
            $id      = trim((string) $request->input('id_pengguna', ''));
            $konfirm = trim((string) $request->input('konfirm_nama', ''));

            if ($id === $my_id) {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }

            $target = Pengguna::find($id);
            if (!$target || $target->role !== 'admin') {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Akun tidak ditemukan atau bukan admin.');
            }
            if ($target->status !== 'aktif') {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Akun ini sudah tidak aktif.');
            }
            if (strtolower($konfirm) !== strtolower(trim($target->nama))) {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Konfirmasi nama tidak cocok. Ketik nama admin dengan benar.');
            }

            $target->update(['status' => 'nonaktif']);
            return redirect()->route('admin.pengguna', ['success' => "Admin \"{$target->nama}\" berhasil dinonaktifkan."]);
        }

        if ($request->has('aktifkan_admin')) {
            $id     = trim((string) $request->input('id_pengguna', ''));
            $target = Pengguna::find($id);
            if ($target && $target->role === 'admin') {
                $target->update(['status' => 'aktif']);
                return redirect()->route('admin.pengguna', ['success' => "Admin \"{$target->nama}\" berhasil diaktifkan kembali."]);
            }
        }

        if ($request->has('nonaktifkan_pengguna')) {
            $id     = trim((string) $request->input('id_pengguna', ''));
            $target = Pengguna::find($id);
            if (!$target || $target->role === 'admin') {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Akun tidak ditemukan atau tidak dapat dinonaktifkan.');
            }
            if ($target->status === 'nonaktif') {
                return redirect()->route('admin.pengguna')->with('msg_error', 'Akun sudah nonaktif.');
            }
            $target->update(['status' => 'nonaktif']);
            return redirect()->route('admin.pengguna', ['success' => "Pengguna \"{$target->nama}\" berhasil dinonaktifkan."]);
        }

        if ($request->has('aktifkan_pengguna')) {
            $id     = trim((string) $request->input('id_pengguna', ''));
            $target = Pengguna::find($id);
            if ($target && $target->role !== 'admin') {
                $target->update(['status' => 'aktif']);
                return redirect()->route('admin.pengguna', ['success' => "Pengguna \"{$target->nama}\" berhasil diaktifkan."]);
            }
        }

        if ($request->has('reject_pengguna')) {
            $id = trim((string) $request->input('id_pengguna', ''));
            Pengguna::where('id_pengguna', $id)->where('status', 'pending')->delete();
            return redirect()->route('admin.pengguna', ['success' => 'Pendaftaran ditolak dan dihapus.']);
        }

        if ($request->has('bulk_nonaktifkan')) {
            $ids_raw = (array) $request->input('bulk_ids', []);
            $ok = 0;
            $skip = 0;
            foreach ($ids_raw as $bid) {
                $bid = trim((string) $bid);
                if ($bid === $my_id) {
                    $skip++;
                    continue;
                }
                $tgt = Pengguna::find($bid);
                if (!$tgt || $tgt->role === 'admin' || $tgt->status === 'nonaktif') {
                    $skip++;
                    continue;
                }
                $tgt->update(['status' => 'nonaktif']);
                $ok++;
            }
            $msg = "$ok pengguna berhasil dinonaktifkan" . ($skip ? ", $skip dilewati." : '.');
            return redirect()->route('admin.pengguna', ['success' => $msg]);
        }

        if ($request->has('bulk_aktifkan')) {
            $ids_raw = (array) $request->input('bulk_ids', []);
            $ok = 0;
            $skip = 0;
            foreach ($ids_raw as $bid) {
                $bid = trim((string) $bid);
                if ($bid === $my_id) {
                    $skip++;
                    continue;
                }
                $tgt = Pengguna::find($bid);
                if (!$tgt || $tgt->role === 'admin' || $tgt->status === 'aktif') {
                    $skip++;
                    continue;
                }
                $tgt->update(['status' => 'aktif']);
                $ok++;
            }
            $msg = "$ok pengguna berhasil diaktifkan" . ($skip ? ", $skip dilewati." : '.');
            return redirect()->route('admin.pengguna', ['success' => $msg]);
        }

        if ($request->has('bulk_hapus')) {
            $ids_raw = (array) $request->input('bulk_ids', []);
            $ok = 0;
            $skip = 0;
            foreach ($ids_raw as $bid) {
                $bid = trim((string) $bid);
                if ($bid === $my_id) {
                    $skip++;
                    continue;
                }
                $tgt = Pengguna::find($bid);
                if (!$tgt || $tgt->role === 'admin') {
                    $skip++;
                    continue;
                }
                $cek = Peminjaman::where('id_pengguna', $bid)->whereIn('status', ['menunggu', 'dipinjam'])->count();
                if ($cek > 0) {
                    $skip++;
                    continue;
                }
                $pm_ids = Peminjaman::where('id_pengguna', $bid)->pluck('id_peminjaman')->all();
                if (!empty($pm_ids)) {
                    DetailPeminjaman::whereIn('id_peminjaman', $pm_ids)->delete();
                    Peminjaman::where('id_pengguna', $bid)->delete();
                }
                $tgt->delete();
                $ok++;
            }
            $msg = "$ok pengguna berhasil dihapus" . ($skip ? ", $skip dilewati (admin/pinjaman aktif/akun sendiri)." : '.');
            return redirect()->route('admin.pengguna', ['success' => $msg]);
        }

        return redirect()->route('admin.pengguna');
    }
}

