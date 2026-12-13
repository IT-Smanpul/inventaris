<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ruangan extends Model
{
    protected $table = 'ruangan';
    protected $primaryKey = 'id_ruangan';
    public $timestamps = false;

    protected $fillable = [
        'nama_ruangan',
        'keterangan',
        'foto',
        'panjang',
        'lebar',
        'persentase_kerusakan',
    ];

    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class, 'id_ruangan', 'id_ruangan');
    }

    public function pengaduan(): HasMany
    {
        return $this->hasMany(Pengaduan::class, 'id_ruangan', 'id_ruangan');
    }
}

