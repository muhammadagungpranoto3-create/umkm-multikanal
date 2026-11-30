<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** 1 Pengelolaan stok barang (1.1 sampai 1.5) */
class StokController extends Controller
{
    public function index(Request $r)
    {
        $q = trim((string) $r->query('q', ''));

        return view('stok', [
            'menipis' => DB::select('SELECT * FROM v_stok_menipis'),                                   // 1.3
            'barang'  => DB::table('barang')->orderBy('nama_barang')->get(),
            'hasil'   => DB::table('barang')                                                           // 1.5
                ->where(fn ($w) => $w->where('kode_sku', 'like', "%$q%")->orWhere('nama_barang', 'like', "%$q%")->orWhere('kategori', 'like', "%$q%"))
                ->orderBy('nama_barang')->get(),
            'q' => $q,
        ]);
    }

    public function barang(Request $r)                                                                 // 1.1
    {
        $d = $r->validate([
            'sku' => 'required|max:30|unique:barang,kode_sku', 'nama' => 'required|max:120', 'kategori' => 'nullable|max:60',
            'beli' => 'nullable|numeric|min:0', 'jual' => 'nullable|numeric|min:0',
            'stok' => 'nullable|integer|min:0', 'min' => 'nullable|integer|min:0',
        ]);

        DB::transaction(function () use ($d) {
            DB::table('barang')->insert([
                'kode_sku' => $d['sku'], 'nama_barang' => $d['nama'], 'kategori' => $d['kategori'] ?? null,
                'harga_beli' => $d['beli'] ?? 0, 'harga_jual' => $d['jual'] ?? 0,
                'stok' => $d['stok'] ?? 0, 'ambang_batas' => $d['min'] ?? 5,
            ]);
            if (($d['stok'] ?? 0) > 0) {
                DB::table('mutasi_stok')->insert([
                    'kode_sku' => $d['sku'], 'jenis' => 'masuk', 'jumlah' => $d['stok'],
                    'catatan' => 'Stok awal', 'id_pengguna' => session('user.id'),
                ]);
            }
        });

        return redirect()->route('stok')->with('pesan', 'Barang disimpan.');
    }

    public function masuk(Request $r)                                                                  // 1.2
    {
        $d = $r->validate(['sku' => 'required|exists:barang,kode_sku', 'qty' => 'required|integer|min:1', 'catatan' => 'nullable|max:255']);
        DB::statement('CALL sp_stok_masuk(?,?,?,?)', [$d['sku'], $d['qty'], $d['catatan'] ?? null, session('user.id')]);

        return redirect()->route('stok')->with('pesan', 'Stok masuk dicatat.');
    }

    public function opname(Request $r)                                                                 // 1.4
    {
        $d = $r->validate(['sku' => 'required|exists:barang,kode_sku', 'fisik' => 'required|integer|min:0', 'alasan' => 'nullable|max:255']);
        $stok = (int) DB::table('barang')->where('kode_sku', $d['sku'])->value('stok');
        DB::statement('CALL sp_opname(?,?,?,?)', [$d['sku'], $d['fisik'], $d['alasan'] ?? null, session('user.id')]);

        return redirect()->route('stok')->with('pesan', 'Stok dikoreksi (selisih ' . ($d['fisik'] - $stok) . ').');
    }
}
