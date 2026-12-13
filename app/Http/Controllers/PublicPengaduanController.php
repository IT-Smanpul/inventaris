<?php

namespace App\Http\Controllers;

use App\Models\Pengaduan;
use App\Models\Ruangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicPengaduanController extends Controller
{
    private function parseIniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '') {
            return 2 * 1024 * 1024;
        }
        $last = strtolower($value[strlen($value) - 1]);
        $num  = (float) $value;
        return match ($last) {
            'g'     => (int) ($num * 1024 * 1024 * 1024),
            'm'     => (int) ($num * 1024 * 1024),
            'k'     => (int) ($num * 1024),
            default => (int) $num,
        };
    }

    private function getEffectiveUploadMaxBytes(): int
    {
        $uploadMax = $this->parseIniBytes((string) ini_get('upload_max_filesize'));
        $postMax   = $this->parseIniBytes((string) ini_get('post_max_size'));
        // Sisakan margin 256 KB untuk field form lain di dalam multipart POST
        $safePost  = max(512 * 1024, $postMax - 256 * 1024);

        return min(5 * 1024 * 1024, $uploadMax, $safePost);
    }

    public function index(Request $request): View
    {
        $ruangan_list = Ruangan::select('id_ruangan', 'nama_ruangan', DB::raw('keterangan AS lokasi'))
            ->orderBy('nama_ruangan', 'asc')
            ->get()
            ->map(fn ($r) => $r->toArray())
            ->all();

        $msg_success = '';
        $msg_error   = session('msg_error', '');
        $new_tiket   = '';

        if ($request->has('success') && $request->has('tiket')) {
            $new_tiket        = e($request->query('tiket'));
            $sukses_prasarana = e($request->query('prasarana', ''));
            $msg_success      = "Pengaduan untuk prasarana <strong>\"$sukses_prasarana\"</strong> berhasil dikirim dengan Nomor Tiket <strong>$new_tiket</strong>. Tim SARPRAS akan segera menindaklanjutinya.";
        }

        $stat_total    = Pengaduan::count();
        $stat_menunggu = Pengaduan::where('status', 'menunggu')->count();
        $stat_proses   = Pengaduan::where('status', 'diproses')->count();
        $stat_selesai  = Pengaduan::where('status', 'selesai')->count();

        $tab           = $request->query('tab', session('tab', 'form'));
        $filter_status = $request->query('status', '');
        $cari_aduan    = trim((string) $request->query('q', ''));

        $query = DB::table('pengaduan as p')
            ->leftJoin('ruangan as r', 'p.id_ruangan', '=', 'r.id_ruangan')
            ->select('p.*', 'r.keterangan as lokasi');

        if (in_array($filter_status, ['menunggu', 'diproses', 'selesai', 'ditolak'], true)) {
            $query->where('p.status', $filter_status);
        }

        if ($cari_aduan !== '') {
            $query->where(function ($q) use ($cari_aduan) {
                $q->where('p.nama_prasarana', 'like', "%{$cari_aduan}%")
                  ->orWhere('p.deskripsi', 'like', "%{$cari_aduan}%")
                  ->orWhere('p.id_pengaduan', 'like', "%{$cari_aduan}%");
            });
        }

        $pengaduan_list = $query
            ->orderBy('p.tanggal_pengaduan', 'desc')
            ->limit(30)
            ->get()
            ->map(fn ($r) => (array) $r)
            ->all();

        $max_upload_bytes = $this->getEffectiveUploadMaxBytes();

        return view('pengaduan', compact(
            'ruangan_list',
            'msg_success',
            'msg_error',
            'new_tiket',
            'stat_total',
            'stat_menunggu',
            'stat_proses',
            'stat_selesai',
            'tab',
            'filter_status',
            'cari_aduan',
            'pengaduan_list',
            'max_upload_bytes'
        ));
    }

    public function store(Request $request): RedirectResponse|View
    {
        $pilihan_prasarana     = trim((string) $request->input('pilihan_prasarana', ''));
        $nama_prasarana_custom = trim((string) $request->input('nama_prasarana_custom', ''));
        $nama_pelapor          = trim((string) $request->input('nama_pelapor', ''));
        $is_anonim             = $request->has('is_anonim') ? 1 : 0;
        $kontak_pelapor        = trim((string) $request->input('kontak_pelapor', ''));
        $deskripsi             = trim((string) $request->input('deskripsi', ''));

        $id_ruangan     = null;
        $nama_prasarana = '';

        if ($pilihan_prasarana === 'lainnya') {
            $nama_prasarana = $nama_prasarana_custom;
        } elseif (is_numeric($pilihan_prasarana) && (int) $pilihan_prasarana > 0) {
            $ruangan = Ruangan::find((int) $pilihan_prasarana);
            if ($ruangan) {
                $nama_prasarana = $ruangan->nama_ruangan;
                $id_ruangan     = $ruangan->id_ruangan;
            }
        }

        if ($is_anonim || $nama_pelapor === '') {
            $nama_pelapor = 'Anonim';
        }

        $msg_error = '';
        if ($nama_prasarana === '') {
            $msg_error = 'Nama prasarana wajib dipilih atau diisi.';
        } elseif ($deskripsi === '') {
            $msg_error = 'Deskripsi keluhan wajib diisi.';
        }

        $nama_foto = null;
        if ($msg_error === '') {
            $file = $request->file('foto');
            if (!$file) {
                $msg_error = 'Foto bukti kerusakan wajib dilampirkan.';
            } elseif (!$file->isValid()) {
                $errCode = $file->getError();
                if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
                    $maxIni    = (string) ini_get('upload_max_filesize');
                    $msg_error = "Ukuran foto melebihi batas maksimal server ({$maxIni}). Silakan pilih foto dengan ukuran lebih kecil.";
                } else {
                    $msg_error = "Gagal mengunggah foto (kode error: {$errCode}). Silakan coba lagi.";
                }
            } else {
                $ext = strtolower($file->getClientOriginalExtension() ?: (string) $file->guessExtension());
                if ($ext === 'jpeg') {
                    $ext = 'jpg';
                }
                $allowed_ext = ['jpg', 'png', 'webp'];
                if (!in_array($ext, $allowed_ext, true)) {
                    $msg_error = 'Format foto tidak valid. Gunakan format JPG, PNG, atau WEBP.';
                } elseif ($file->getSize() > 5 * 1024 * 1024) {
                    $msg_error = 'Ukuran foto maksimal 5 MB.';
                } else {
                    $upload_dir = public_path('assets/pengaduan');
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    $nama_foto = 'aduan_' . date('Ymd_His') . '_' . uniqid() . '.' . $ext;
                    try {
                        $file->move($upload_dir, $nama_foto);
                        if (!is_file($upload_dir . DIRECTORY_SEPARATOR . $nama_foto)) {
                            $nama_foto = null;
                            $msg_error = 'Gagal menyimpan file foto ke server. Silakan coba lagi.';
                        }
                    } catch (\Throwable $e) {
                        $nama_foto = null;
                        $msg_error = 'Gagal mengunggah foto. Silakan coba lagi.';
                    }
                }
            }
        }

        if ($msg_error !== '') {
            return redirect()->back()->withInput()->with('msg_error', $msg_error);
        }

        $pengaduan = Pengaduan::create([
            'nama_prasarana'    => $nama_prasarana,
            'id_ruangan'        => $id_ruangan,
            'nama_pelapor'      => $nama_pelapor,
            'kontak_pelapor'    => $kontak_pelapor,
            'deskripsi'         => $deskripsi,
            'foto'              => $nama_foto,
            'status'            => 'menunggu',
            'tanggal_pengaduan' => now(),
        ]);

        $tiket = 'PND-' . str_pad((string) $pengaduan->id_pengaduan, 4, '0', STR_PAD_LEFT);

        return redirect()->to(route('pengaduan', [
            'tab'       => 'tracking',
            'success'   => 1,
            'tiket'     => $tiket,
            'prasarana' => $nama_prasarana,
        ]) . '#tiket-' . urlencode($tiket));
    }
}
