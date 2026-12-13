<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengaduan extends Model
{
    protected $table = 'pengaduan';
    protected $primaryKey = 'id_pengaduan';
    public $timestamps = false;

    protected $fillable = [
        'nama_prasarana',
        'id_ruangan',
        'nama_pelapor',
        'kontak_pelapor',
        'deskripsi',
        'foto',
        'status',
        'tanggapan',
        'tanggal_pengaduan',
    ];

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan', 'id_ruangan');
    }
}

