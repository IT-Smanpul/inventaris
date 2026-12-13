<?php

namespace Tests\Feature;

use Tests\TestCase;

class MigrationSmokeTest extends TestCase
{
    public function test_public_and_auth_routes_return_200(): void
    {
        $routes = [
            '/',
            '/index.php',
            '/pengaduan',
            '/pengaduan.php',
            '/login',
            '/auth/login',
            '/auth/login.php',
        ];

        foreach ($routes as $uri) {
            $response = $this->get($uri);
            $response->assertStatus(200, "Failed on route: $uri");
        }
    }

    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/user/dashboard')->assertRedirect('/login');
    }

    public function test_admin_routes_return_200_with_admin_session(): void
    {
        $session = [
            'id_pengguna' => '198001012005011001',
            'nama'        => 'Administrator',
            'username'    => 'admin',
            'role'        => 'admin',
            'status'      => 'aktif',
            'kelas'       => '',
        ];

        $routes = [
            '/admin/dashboard',
            '/admin/dashboard.php',
            '/admin/ruangan',
            '/admin/ruangan.php',
            '/admin/barang',
            '/admin/barang.php',
            '/admin/stok-habis-pakai',
            '/admin/stok_habis_pakai.php',
            '/admin/pengguna',
            '/admin/pengguna.php',
            '/admin/peminjaman',
            '/admin/peminjaman.php',
            '/admin/pengembalian',
            '/admin/pengembalian.php',
            '/admin/pengaduan',
            '/admin/pengaduan.php',
            '/admin/barang_template.xlsx',
        ];

        foreach ($routes as $uri) {
            $response = $this->withSession($session)->get($uri);
            $response->assertStatus(200, "Failed on admin route: $uri");
        }
    }

    public function test_user_routes_return_200_with_user_session(): void
    {
        $user = \App\Models\Pengguna::where('role', '!=', 'admin')->first()
            ?? \App\Models\Pengguna::first();

        $session = [
            'id_pengguna' => $user ? $user->id_pengguna : '123456',
            'nama'        => $user ? $user->nama : 'Ahmad Fauzi',
            'username'    => $user ? $user->username : 'ahmad',
            'role'        => $user && $user->role !== 'admin' ? $user->role : 'siswa',
            'status'      => 'aktif',
            'kelas'       => $user ? (string) $user->kelas : 'XII IPA 1',
        ];

        $routes = [
            '/user/dashboard',
            '/user/dashboard.php',
            '/user/riwayat',
            '/user/riwayat.php',
            '/user/usulan',
            '/user/usulan.php',
            '/user/profil',
            '/user/profil.php',
        ];

        foreach ($routes as $uri) {
            $response = $this->withSession($session)->get($uri);
            $response->assertStatus(200, "Failed on user route: $uri");
        }
    }

    public function test_pengaduan_photo_upload_and_admin_display(): void
    {
        // 1. Reject submission without photo instead of saving foto = null
        $responseNoFile = $this->post('/pengaduan', [
            'pilihan_prasarana'     => 'lainnya',
            'nama_prasarana_custom' => 'Tes Tanpa Foto',
            'deskripsi'             => 'Uji validasi foto wajib',
            'nama_pelapor'          => 'Tester',
        ]);
        $responseNoFile->assertRedirect();
        $responseNoFile->assertSessionHas('msg_error');

        // 2. Upload valid photo and verify it is stored and rendered in admin & public tracking
        $fakePng = \Illuminate\Http\UploadedFile::fake()->createWithContent(
            'bukti_test.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );

        $response = $this->post('/pengaduan', [
            'pilihan_prasarana'     => 'lainnya',
            'nama_prasarana_custom' => 'Tes Upload Foto Pengaduan',
            'deskripsi'             => 'Uji unggah foto pengaduan',
            'nama_pelapor'          => 'Tester Foto',
            'foto'                  => $fakePng,
        ]);

        $response->assertRedirect();

        $created = \App\Models\Pengaduan::where('nama_prasarana', 'Tes Upload Foto Pengaduan')
            ->latest('id_pengaduan')
            ->first();

        $this->assertNotNull($created);
        $this->assertNotEmpty($created->foto);
        $storedPath = public_path('assets/pengaduan/' . $created->foto);
        $this->assertFileExists($storedPath);

        try {
            $adminSession = [
                'id_pengguna' => '198001012005011001',
                'nama'        => 'Administrator',
                'username'    => 'admin',
                'role'        => 'admin',
                'status'      => 'aktif',
                'kelas'       => '',
            ];

            $adminResp = $this->withSession($adminSession)->get('/admin/pengaduan');
            $adminResp->assertStatus(200);
            $adminResp->assertSee('assets/pengaduan/' . rawurlencode($created->foto), false);

            $publicResp = $this->get('/pengaduan?tab=tracking');
            $publicResp->assertStatus(200);
            $publicResp->assertSee('assets/pengaduan/' . rawurlencode($created->foto), false);
        } finally {
            if (is_file($storedPath)) {
                @unlink($storedPath);
            }
            $created->delete();
        }
    }
}
