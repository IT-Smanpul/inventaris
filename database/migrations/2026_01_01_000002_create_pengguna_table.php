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

        if(!Schema::hasTable("sessions")) {
            Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('id_pengguna')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengguna');
        Schema::dropIfExists("sessions");
    }
};

