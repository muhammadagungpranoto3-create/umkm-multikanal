<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** 3 Pengelolaan data pelanggan (3.1 sampai 3.4) */
class PelangganController extends Controller
{
    public function index(Request $r)
    {
        $q = trim((string) $r->query('q', ''));

        return view('pelanggan', [
            'edit'  => $r->filled('edit') ? DB::table('pelanggan')->where('id_pelanggan', (int) $r->query('edit'))->first() : null,
            'kanal' => DB::table('kanal')->orderBy('id_kanal')->get(),
            'q'     => $q,
            'hasil' => DB::select('SELECT p.*, k.nama_kanal, (SELECT COUNT(*) FROM penjualan s WHERE s.id_pelanggan = p.id_pelanggan) AS trx
                                   FROM pelanggan p LEFT JOIN kanal k USING (id_kanal)
                                   WHERE CONCAT(p.nama, p.no_hp, COALESCE(p.email, "")) LIKE ? ORDER BY p.id_pelanggan', ["%$q%"]),   // 3.3
        ]);
    }

    public function simpan(Request $r)                                                                 // 3.1 registrasi, 3.2 pembaruan
    {
        $d = $r->validate(['id' => 'nullable|integer', 'nama' => 'required|max:100', 'hp' => 'required|max:25',
                           'email' => 'nullable|email|max:120', 'kanal' => 'nullable|exists:kanal,id_kanal', 'alamat' => 'nullable|max:255']);
        $id = (int) ($d['id'] ?? 0);

        if (DB::table('pelanggan')->where('no_hp', $d['hp'])->where('id_pelanggan', '<>', $id)->exists()) {
            return back()->withInput()->with('galat', 'Nomor HP sudah terdaftar.');
        }
        $data = ['nama' => $d['nama'], 'no_hp' => $d['hp'], 'email' => $d['email'] ?? null, 'id_kanal' => $d['kanal'] ?? null, 'alamat' => $d['alamat'] ?? null];
        $id ? DB::table('pelanggan')->where('id_pelanggan', $id)->update($data) : DB::table('pelanggan')->insert($data);

        return redirect()->route('pelanggan')->with('pesan', 'Data pelanggan disimpan.');
    }

    public function hapus(int $id)                                                                     // 3.4 hapus penuh / anonimkan
    {
        DB::statement('CALL sp_hapus_pelanggan(?)', [$id]);

        return redirect()->route('pelanggan')->with('pesan', 'Data pelanggan dihapus.');
    }
}
