<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('detail_peminjaman')) {
            Schema::create('detail_peminjaman', function (Blueprint $table) {
                $table->integer('id_detail', true);
                $table->integer('id_peminjaman')->nullable()->index('id_peminjaman');
                $table->integer('id_barang')->nullable()->index('id_barang');
                $table->integer('jumlah');

                $table->foreign('id_peminjaman', 'detail_peminjaman_ibfk_1')->references('id_peminjaman')->on('peminjaman');
                $table->foreign('id_barang', 'detail_peminjaman_ibfk_2')->references('id_barang')->on('barang');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_peminjaman');
    }
};

