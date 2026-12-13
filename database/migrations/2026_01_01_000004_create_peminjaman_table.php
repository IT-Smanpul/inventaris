<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('peminjaman')) {
            Schema::create('peminjaman', function (Blueprint $table) {
                $table->integer('id_peminjaman', true);
                $table->string('id_pengguna', 25)->nullable()->index('peminjaman_ibfk_1');
                $table->text('tujuan')->nullable();
                $table->string('kelas', 50)->nullable();
                $table->date('tanggal_pengajuan');
                $table->date('tanggal_pinjam')->nullable();
                $table->time('waktu_mulai')->nullable();
                $table->time('waktu_selesai')->nullable();
                $table->text('catatan')->nullable();
                $table->date('tanggal_kembali')->nullable();
                $table->date('tgl_kembali_aktual')->nullable();
                $table->time('waktu_kembali')->nullable();
                $table->enum('status', ['menunggu', 'dipinjam', 'menunggu_kembali', 'dikembalikan'])->nullable()->default('menunggu');
                $table->enum('kondisi_kembali', ['baik', 'rusak_ringan', 'rusak_berat'])->nullable();

                $table->foreign('id_pengguna', 'peminjaman_ibfk_1')->references('id_pengguna')->on('pengguna');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman');
    }
};

