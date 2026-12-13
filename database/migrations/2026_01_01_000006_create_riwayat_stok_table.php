<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('riwayat_stok')) {
            Schema::create('riwayat_stok', function (Blueprint $table) {
                $table->integer('id_riwayat', true);
                $table->integer('id_barang')->index('id_barang');
                $table->enum('jenis', ['masuk', 'keluar']);
                $table->integer('jumlah');
                $table->integer('stok_sebelum')->default(0);
                $table->integer('stok_sesudah')->default(0);
                $table->text('keterangan')->nullable();
                $table->dateTime('tanggal')->useCurrent();

                $table->foreign('id_barang', 'riwayat_stok_ibfk_1')->references('id_barang')->on('barang')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_stok');
    }
};

