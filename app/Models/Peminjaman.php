<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Peminjaman extends Model
{
    protected $table = 'peminjaman';
    protected $primaryKey = 'id_peminjaman';
    public $timestamps = false;

    protected $fillable = [
        'id_pengguna',
        'tujuan',
        'kelas',
        'tanggal_pengajuan',
        'tanggal_pinjam',
        'waktu_mulai',
        'waktu_selesai',
        'catatan',
        'tanggal_kembali',
        'tgl_kembali_aktual',
        'waktu_kembali',
        'status',
        'kondisi_kembali',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailPeminjaman::class, 'id_peminjaman', 'id_peminjaman');
    }
}

