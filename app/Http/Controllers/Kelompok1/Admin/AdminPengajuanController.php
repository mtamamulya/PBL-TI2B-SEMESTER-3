<?php

namespace App\Http\Controllers\Kelompok1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Kelompok1\AdminKaprodi\DaftarPengajuan;
use Illuminate\Http\Request;

class AdminPengajuanController extends Controller
{
    use DaftarPengajuan;

    public function index(Request $request)
    {
        return view('admin.pengajuan', $this->daftarPengajuan($request, 'admin'));
    }
}
