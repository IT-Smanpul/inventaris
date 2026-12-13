<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ruangan')) {
            Schema::create('ruangan', function (Blueprint $table) {
                $table->integer('id_ruangan', true);
                $table->string('nama_ruangan', 75);
                $table->text('keterangan')->nullable();
                $table->string('foto', 255)->nullable();
                $table->decimal('panjang', 8, 2)->nullable();
                $table->decimal('lebar', 8, 2)->nullable();
                $table->decimal('persentase_kerusakan', 5, 2)->nullable()->default(0.00);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ruangan');
    }
};

