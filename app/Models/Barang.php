<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barang extends Model
{
    protected $table = 'barang';
    protected $primaryKey = 'id_barang';
    public $timestamps = false;

    protected $fillable = [
        'kode_barang',
        'nama_barang',
        'id_ruangan',
        'jumlah',
        'jumlah_laik',
        'jumlah_tidak_laik',
        'deskripsi',
        'spesifikasi',
        'bisa_dipinjam',
        'pinjam_murid',
        'pinjam_guru',
        'pinjam_tendik',
        'foto',
        'kategori',
        'sumber_dana',
        'tanggal_pembelian',
        'durasi_murid',
        'durasi_guru',
        'durasi_tendik',
    ];

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan', 'id_ruangan');
    }

    public function detailPeminjaman(): HasMany
    {
        return $this->hasMany(DetailPeminjaman::class, 'id_barang', 'id_barang');
    }

    public function riwayatStok(): HasMany
    {
        return $this->hasMany(RiwayatStok::class, 'id_barang', 'id_barang');
    }
}

