<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsulanBarang extends Model
{
    protected $table = 'usulan_barang';
    protected $primaryKey = 'id_usulan';
    public $timestamps = false;

    protected $fillable = [
        'id_pengguna',
        'nama_barang',
        'urgensi',
        'deskripsi',
        'link_pembelian',
        'jumlah',
        'status',
        'catatan_admin',
        'tanggal_usulan',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }
}

