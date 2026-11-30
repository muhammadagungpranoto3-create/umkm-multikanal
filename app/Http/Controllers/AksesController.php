<?php

namespace App\Http\Controllers;

use App\Services\CadanganService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** 5 Hak akses dan pencadangan data (5.1, 5.3, 5.4) */
class AksesController extends Controller
{
    public function index(CadanganService $cad)
    {
        $akses = DB::table('hak_akses')->get()->groupBy('id_peran')
            ->map(fn ($g) => $g->pluck('modul')->map(fn ($m) => substr(config('umkm.tabs')[$m] ?? $m, 2))->implode(', '));

        return view('akses', [
            'peran'  => DB::table('peran')->orderBy('id_peran')->get(),
            'akses'  => $akses,
            'users'  => DB::select('SELECT u.*, r.nama_peran FROM pengguna u JOIN peran r USING (id_peran) ORDER BY u.id_pengguna'),
            'jadwal' => DB::table('jadwal_cadangan')->first(),
            'log'    => DB::table('log_cadangan')->orderByDesc('id_cadangan')->limit(20)->get()
                            ->map(function ($b) use ($cad) {
                                $b->ada = $b->status === 'Berhasil' && is_file($cad->path($b->nama_file));

                                return $b;
                            }),
        ]);
    }

    public function pengguna(Request $r)                                                               // 5.1
    {
        $d = $r->validate(['username' => 'required|max:40|unique:pengguna,username', 'password' => 'required', 'peran' => 'required|exists:peran,id_peran']);
        DB::table('pengguna')->insert(['username' => $d['username'], 'password_hash' => Hash::make($d['password']), 'id_peran' => $d['peran']]);

        return back()->with('pesan', 'Pengguna disimpan.');
    }

    public function hapusPengguna(int $id)
    {
        DB::delete("DELETE FROM pengguna WHERE id_pengguna = ? AND username <> 'admin' AND id_pengguna <> ?", [$id, session('user.id')]);

        return back()->with('pesan', 'Pengguna dihapus.');
    }

    public function jadwal(Request $r)                                                                 // 5.3
    {
        $d = $r->validate(['frekuensi' => 'required|in:Harian,Mingguan,Bulanan']);
        DB::update('UPDATE jadwal_cadangan SET frekuensi = ?', [$d['frekuensi']]);

        return back()->with('pesan', 'Jadwal disimpan.');
    }

    public function cadangkan(CadanganService $cad)
    {
        return $cad->cadangkan('Manual', session('user.id'))
            ? back()->with('pesan', 'Cadangan dibuat.')
            : back()->with('galat', 'Cadangan gagal. Periksa MYSQLDUMP_PATH di file .env, lalu jalankan php artisan config:clear.');
    }

    public function pulihkan(int $id, CadanganService $cad)                                            // 5.4
    {
        return $cad->pulihkan($id)
            ? back()->with('pesan', 'Data dipulihkan.')
            : back()->with('galat', 'Pemulihan gagal. Periksa MYSQL_PATH di file .env, lalu jalankan php artisan config:clear.');
    }
}
