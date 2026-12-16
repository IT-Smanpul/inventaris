<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pengguna')) {
            Schema::create('pengguna', function (Blueprint $table) {
                $table->string('id_pengguna', 25)->primary();
                $table->string('nama', 75);
                $table->string('email', 75)->nullable();
                $table->string('username', 50)->nullable()->unique('username');
                $table->string('password', 255);
                $table->enum('role', ['admin', 'murid', 'guru', 'tendik']);
                $table->enum('status', ['aktif', 'pending', 'nonaktif'])->default('aktif');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengguna');
    }
};

