<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (DB::table('pengguna')->count() === 0) {
            DB::table('pengguna')->insert([
                [
                    'id_pengguna' => '1',
                    'nama' => 'admin',
                    'email' => '',
                    'username' => 'admin',
                    'password' => Hash::make("password"),
                    'role' => 'admin',
                    'status' => 'aktif',
                ],
            ]);
        }

        if (DB::table('ruangan')->count() === 0) {
            $ruangan = [
                [1, 'Lab Bahasa', null, 'room_1_1773036215.jpeg', 12.00, 9.00, 0.00],
                [2, 'Perpustakaan', 'Gedung A Lantai 3', null, 16.00, 9.00, 0.00],
                [4, 'Kantin', null, null, null, null, 0.00],
                [7, 'Ruang Rapat', null, null, 9.00, 4.00, 0.00],
                [8, 'Ruang UKS', null, null, 9.00, 4.00, 0.00],
                [9, 'Lab Biologi', 'Gedung A', null, 9.00, 8.00, 0.00],
                [10, 'Ruang Waka', 'Gedung A Lantai 1', null, 9.00, 4.00, 0.00],
                [11, 'RUANG TU', 'Gedung A', null, 9.00, 8.00, 0.00],
                [12, 'RUANG GUDANG TU', 'Gedung A', null, 4.00, 3.00, 0.00],
                [13, 'RUANG PIKET GURU', 'Gedung A', null, 3.00, 2.50, 0.00],
                [14, 'RUANG BK', 'Gedung A', null, 6.00, 4.00, 0.00],
                [15, 'RUANG KEPALA SEKOLAH', 'Gedung A', null, 9.00, 4.00, 0.00],
                [16, 'WC RUANG KEPALA SEKOLAH', 'Gedung A', null, 2.00, 1.50, 0.00],
                [17, 'RUANG GURU A', 'Gedung A', null, 9.00, 8.00, 0.00],
                [18, 'RUANG GURU B', 'Gedung A', null, 9.00, 8.00, 0.00],
                [19, 'RUANG LAB. KOMPUTER A', 'Gedung A', null, 12.00, 9.00, 0.00],
                [20, 'RUANG LAB. BAHASA', 'Gedung A', null, 12.00, 9.00, 0.00],
                [21, 'RUANG GUDANG LAB. KOM. B', 'Gedung A', null, 4.50, 4.00, 0.00],
                [22, 'RUANG LAB. KIMIA', 'Gedung A', null, 12.00, 9.00, 0.00],
                [23, 'RUANG GUDANG LAB. KIMIA', 'Gedung A', null, 4.50, 4.00, 0.00],
                [24, 'RUANG LAB. BIOLOGI', 'Gedung A', null, 9.00, 8.00, 0.00],
                [25, 'RUANG LAB. FISIKA', 'Gedung A', null, 9.00, 8.00, 0.00],
                [26, 'RUANG MUSIK', 'Gedung A', null, 9.00, 8.00, 0.00],
                [27, 'RUANG PERPUSTAKAAN', 'Gedung A', null, 16.00, 9.00, 0.00],
                [28, 'RUANG KELAS AGAMA', 'Gedung A', null, 9.00, 8.00, 0.00],
                [29, 'RUANG KOMITE', 'Gedung A', null, 9.00, 4.00, 0.00],
                [30, 'RUANG OSIS', 'Gedung A', null, 9.00, 4.00, 0.00],
                [31, 'RUANG PODCAST', 'Gedung A', null, 3.00, 2.00, 0.00],
                [32, 'RUANG JAGA SATPAM', 'Gedung A', null, 3.00, 2.50, 0.00],
                [33, 'MUSHOLLA', 'Gedung A', null, 9.00, 8.00, 0.00],
                [34, 'KANTIN 1', 'Gedung A', null, 9.00, 8.00, 0.00],
                [35, 'KANTIN 2', 'Gedung A Lantai 2', null, 9.00, 8.00, 0.00],
                [36, 'KANTIN 3', 'Gedung A', null, 9.00, 8.00, 0.00],
                [37, 'PANTRY 1', 'Gedung A', null, 3.00, 2.00, 0.00],
                [38, 'PANTRY 2', 'Gedung A', null, 3.00, 2.00, 0.00],
                [39, 'PANTRY 3', 'Gedung A', null, 3.00, 2.00, 0.00],
                [40, 'GUDANG', 'Gedung A', null, 3.00, 2.00, 0.00],
                [41, 'PARKIR DEPAN', 'Gedung A', null, 48.00, 15.00, 0.00],
                [42, 'PARKIR SAMPING', 'Gedung A', null, 45.00, 15.00, 0.00],
                [43, 'PARKIR BELAKANG', 'Gedung A', null, 15.00, 10.00, 0.00],
                [44, 'LAPANGAN / HALAMAN', 'Gedung A', null, 20.00, 10.00, 0.00],
                [45, 'X E', 'Gedung C', null, 9.00, 8.00, 0.00],
                [46, 'X F', 'Gedung C', null, 9.00, 8.00, 0.00],
                [47, 'X G', 'Gedung C', null, 9.00, 8.00, 0.00],
                [48, 'X H', 'Gedung C', null, 9.00, 8.00, 0.00],
                [49, 'X I', 'Gedung C', null, 9.00, 8.00, 0.00],
                [50, 'X J', 'Gedung C', null, 9.00, 8.00, 0.00],
                [51, 'XI E', 'Gedung C', null, 9.00, 8.00, 0.00],
                [52, 'XI F', 'Gedung C', null, 9.00, 8.00, 0.00],
                [53, 'XI G', 'Gedung C', null, 9.00, 8.00, 0.00],
                [54, 'XI H', 'Gedung C', null, 9.00, 8.00, 0.00],
                [55, 'XI I', 'Gedung C', null, 9.00, 8.00, 0.00],
                [56, 'XI J', 'Gedung C', null, 9.00, 8.00, 0.00],
                [57, 'XII E', 'Gedung C', null, 9.00, 8.00, 0.00],
                [58, 'XII F', 'Gedung C', null, 9.00, 8.00, 0.00],
                [59, 'XII G', 'Gedung C', null, 9.00, 8.00, 0.00],
                [60, 'XII H', 'Gedung C', null, 9.00, 8.00, 0.00],
                [61, 'XII I', 'Gedung C', null, 9.00, 8.00, 0.00],
                [62, 'XII J', 'Gedung C', null, 9.00, 8.00, 0.00],
                [63, 'RUANG KOPERASI', 'Gedung C', null, 9.00, 4.00, 0.00],
                [64, 'RUANG GURU LANTAI 2', 'Gedung C Lantai 2', null, 9.00, 4.00, 0.00],
                [65, 'RUANG GURU LANTAI 3', 'Gedung C Lantai 3', null, 9.00, 4.00, 0.00],
            ];
            foreach ($ruangan as $r) {
                DB::table('ruangan')->insert([
                    'id_ruangan' => $r[0],
                    'nama_ruangan' => $r[1],
                    'keterangan' => $r[2],
                    'foto' => $r[3],
                    'panjang' => $r[4],
                    'lebar' => $r[5],
                    'persentase_kerusakan' => $r[6],
                ]);
            }
        }
    }
}
