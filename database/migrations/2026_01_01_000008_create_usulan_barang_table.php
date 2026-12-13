<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('usulan_barang')) {
            Schema::create('usulan_barang', function (Blueprint $table) {
                $table->integer('id_usulan', true);
                $table->string('id_pengguna', 25)->index('id_pengguna');
                $table->string('nama_barang', 150);
                $table->enum('urgensi', ['rendah', 'sedang', 'tinggi'])->default('sedang');
                $table->text('deskripsi');
                $table->string('link_pembelian', 500)->nullable();
                $table->integer('jumlah')->default(1);
                $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
                $table->text('catatan_admin')->nullable();
                $table->dateTime('tanggal_usulan')->useCurrent();

                $table->foreign('id_pengguna', 'usulan_barang_ibfk_1')->references('id_pengguna')->on('pengguna')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('usulan_barang');
    }
};

