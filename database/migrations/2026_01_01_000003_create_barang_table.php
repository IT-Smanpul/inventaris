<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('barang')) {
            Schema::create('barang', function (Blueprint $table) {
                $table->integer('id_barang', true);
                $table->string('kode_barang', 20)->nullable()->unique('kode_barang');
                $table->string('nama_barang', 100);
                $table->integer('id_ruangan')->index('id_ruangan');
                $table->integer('jumlah');
                $table->integer('jumlah_laik')->nullable()->default(0);
                $table->integer('jumlah_tidak_laik')->nullable()->default(0);
                $table->text('deskripsi')->nullable();
                $table->text('spesifikasi')->nullable();
                $table->boolean('bisa_dipinjam')->nullable()->default(true);
                $table->boolean('pinjam_murid')->nullable()->default(true);
                $table->boolean('pinjam_guru')->nullable()->default(true);
                $table->boolean('pinjam_tendik')->nullable()->default(true);
                $table->string('foto', 255)->nullable();
                $table->enum('kategori', ['Barang Statis', 'Barang Habis Pakai'])->default('Barang Statis');
                $table->string('sumber_dana', 150)->nullable();
                $table->date('tanggal_pembelian')->nullable();
                $table->integer('durasi_murid')->nullable()->comment('Batas waktu peminjaman murid (menit). NULL = bebas.');
                $table->integer('durasi_guru')->nullable()->comment('Batas waktu peminjaman guru (menit). NULL = bebas.');
                $table->integer('durasi_tendik')->nullable()->comment('Batas waktu peminjaman tendik (menit). NULL = bebas.');

                $table->foreign('id_ruangan', 'barang_ibfk_1')->references('id_ruangan')->on('ruangan');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('barang');
    }
};

