<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pengguna;
use App\Models\Ruangan;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $total_barang   = (string) Barang::count();
        $total_ruangan  = (string) Ruangan::count();
        $total_pengguna = (string) Pengguna::count();

        return view('home', compact('total_barang', 'total_ruangan', 'total_pengguna'));
    }
}

