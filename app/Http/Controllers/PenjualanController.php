<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** 2 Transaksi penjualan multikanal (2.1 sampai 2.5). Stok & total dihitung oleh trigger database. */
class PenjualanController extends Controller
{
    public function index(Request $r)
    {
        $struk = null;
        if ($id = (int) $r->query('struk')) {                                                          // 2.4
            $s = DB::selectOne('SELECT p.*, k.nama_kanal, pl.nama, u.username FROM penjualan p JOIN kanal k USING (id_kanal)
                                LEFT JOIN pelanggan pl USING (id_pelanggan) LEFT JOIN pengguna u ON u.id_pengguna = p.id_pengguna
                                WHERE p.id_penjualan = ?', [$id]);
            $struk = $s ? ['s' => $s, 'items' => DB::select('SELECT d.*, b.nama_barang FROM penjualan_detail d JOIN barang b USING (kode_sku) WHERE d.id_penjualan = ?', [$id])] : null;
        }

        return view('penjualan', [
            'cart'      => session('cart', []),
            'barang'    => DB::table('barang')->orderBy('nama_barang')->get(),
            'kanal'     => DB::table('kanal')->orderBy('id_kanal')->get(),
            'pelanggan' => DB::table('pelanggan')->where('status', 'Aktif')->orderBy('nama')->get(),
            'selesai'   => DB::select("SELECT p.id_penjualan, k.nama_kanal, p.total FROM penjualan p JOIN kanal k USING (id_kanal) WHERE p.status = 'Selesai' ORDER BY p.id_penjualan DESC"),
            'riwayat'   => DB::select('SELECT p.*, k.nama_kanal, pl.nama FROM penjualan p JOIN kanal k USING (id_kanal) LEFT JOIN pelanggan pl USING (id_pelanggan) ORDER BY p.id_penjualan DESC LIMIT 100'),
            'struk'     => $struk,
        ]);
    }

    private function input(Request $r): array
    {
        return $r->only('kanal', 'pelanggan', 'note');   // dipertahankan saat halaman dimuat ulang
    }

    public function tambah(Request $r)                                                                 // 2.1 + 2.2
    {
        $d = $r->validate(['sku' => 'required|exists:barang,kode_sku', 'qty' => 'required|integer|min:1']);
        $b = DB::table('barang')->where('kode_sku', $d['sku'])->first();
        $cart = session('cart', []);
        $sisa = $b->stok - ($cart[$b->kode_sku]['q'] ?? 0);

        if ($d['qty'] > $sisa) {
            return back()->withInput($this->input($r))->with('galat', "Stok tidak cukup. Tersedia $sisa.");
        }
        $cart[$b->kode_sku] = ['name' => $b->nama_barang, 'q' => ($cart[$b->kode_sku]['q'] ?? 0) + $d['qty'],
                               'price' => (float) $b->harga_jual, 'cost' => (float) $b->harga_beli];
        session(['cart' => $cart]);

        return back()->withInput($this->input($r));
    }

    public function hapus(Request $r)
    {
        $cart = session('cart', []);
        unset($cart[$r->input('sku')]);
        session(['cart' => $cart]);

        return back()->withInput($this->input($r));
    }

    public function simpan(Request $r)                                                                 // 2.3
    {
        $d = $r->validate(['kanal' => 'required|exists:kanal,id_kanal', 'pelanggan' => 'nullable|exists:pelanggan,id_pelanggan', 'note' => 'nullable|max:60']);
        $cart = session('cart', []);
        if (! $cart) {
            return back()->withInput($this->input($r))->with('galat', 'Pesanan masih kosong.');
        }

        $id = DB::transaction(function () use ($d, $cart) {
            $id = DB::table('penjualan')->insertGetId([
                'id_kanal' => $d['kanal'], 'id_pelanggan' => ($d['pelanggan'] ?? null) ?: null,
                'no_pesanan_eksternal' => ($d['note'] ?? null) ?: null, 'id_pengguna' => session('user.id'),
            ]);
            foreach ($cart as $sku => $c) {   // trigger mengurangi stok & menghitung total satu kali
                DB::table('penjualan_detail')->insert([
                    'id_penjualan' => $id, 'kode_sku' => $sku, 'jumlah' => $c['q'], 'harga_jual' => $c['price'], 'harga_beli' => $c['cost'],
                ]);
            }

            return $id;
        });
        session()->forget('cart');

        return redirect()->route('penjualan', ['struk' => $id])->with('pesan', 'Transaksi disimpan.');
    }

    public function retur(Request $r)                                                                  // 2.5 (trigger mengembalikan stok)
    {
        $d = $r->validate(['id' => 'required|integer', 'jenis' => 'required|in:Retur,Batal', 'alasan' => 'nullable|max:255']);
        $n = DB::update("UPDATE penjualan SET status = ?, alasan = ? WHERE id_penjualan = ? AND status = 'Selesai'", [$d['jenis'], $d['alasan'] ?? null, $d['id']]);

        return $n
            ? redirect()->route('penjualan')->with('pesan', $d['jenis'] . ' diproses, stok dikembalikan.')
            : back()->with('galat', 'Pilih transaksi.');
    }
}
