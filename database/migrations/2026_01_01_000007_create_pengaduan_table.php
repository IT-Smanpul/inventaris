<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pengaduan')) {
            Schema::create('pengaduan', function (Blueprint $table) {
                $table->integer('id_pengaduan', true);
                $table->string('nama_prasarana', 150);
                $table->integer('id_ruangan')->nullable()->index('id_ruangan');
                $table->string('nama_pelapor', 100)->nullable();
                $table->string('kontak_pelapor', 50)->nullable();
                $table->text('deskripsi');
                $table->string('foto', 255)->nullable();
                $table->enum('status', ['menunggu', 'diproses', 'selesai', 'ditolak'])->default('menunggu');
                $table->text('tanggapan')->nullable();
                $table->dateTime('tanggal_pengaduan')->useCurrent();

                $table->foreign('id_ruangan', 'pengaduan_ibfk_1')->references('id_ruangan')->on('ruangan')->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaduan');
    }
};

