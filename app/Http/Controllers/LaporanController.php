<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** 4 Laporan penjualan dan laba-rugi (4.1 sampai 4.4) */
class LaporanController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['from' => 'nullable|date', 'to' => 'nullable|date', 'cost' => 'nullable|integer|min:0', 'r' => 'nullable|in:rekap,laba,mutasi']);
        $from = $r->query('from', now()->startOfMonth()->toDateString());
        $to = $r->query('to', now()->toDateString());
        $biaya = (int) $r->query('cost', 0);
        $lap = $this->susun((string) $r->query('r'), [$from, $to], $biaya);

        if ($lap && $r->has('csv')) {                                                                  // 4.4 unduh CSV
            return response()->streamDownload(function () use ($lap) {
                $f = fopen('php://output', 'w');
                fwrite($f, "\xEF\xBB\xBF");
                fputcsv($f, $lap['header']);
                foreach ($lap['rows'] as $row) {
                    fputcsv($f, array_values($row));
                }
                fclose($f);
            }, 'laporan-' . date('Ymd') . '.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
        }

        return view('laporan', ['from' => $from, 'to' => $to, 'biaya' => $biaya, 'lap' => $lap, 'jenis' => $r->query('r'),
                                'csvUrl' => route('laporan', array_merge($r->query(), ['csv' => 1]))]);
    }

    private function susun(string $jenis, array $p, int $biaya): ?array
    {
        if ($jenis === 'rekap') {                                                                      // 4.1
            $rows = DB::select("SELECT k.nama_kanal, COUNT(*) AS n, SUM(p.total) AS omzet FROM penjualan p JOIN kanal k USING (id_kanal)
                                WHERE p.status = 'Selesai' AND DATE(p.tanggal) BETWEEN ? AND ? GROUP BY k.id_kanal, k.nama_kanal ORDER BY omzet DESC", $p);

            return ['judul' => 'Rekap penjualan per kanal', 'header' => ['Kanal', 'Transaksi', 'Omzet'], 'rows' => array_map('array_values', array_map('get_object_vars', $rows)), 'rp' => [2]];
        }
        if ($jenis === 'laba') {                                                                       // 4.2
            $t = DB::selectOne("SELECT COALESCE(SUM(total),0) AS omzet, COALESCE(SUM(hpp),0) AS hpp FROM penjualan
                                WHERE status = 'Selesai' AND DATE(tanggal) BETWEEN ? AND ?", $p);

            return ['judul' => 'Laporan laba-rugi', 'header' => ['Komponen', 'Nilai'], 'rp' => [1], 'rows' => [
                ['Omzet penjualan', $t->omzet], ['Harga pokok penjualan', $t->hpp], ['Laba kotor', $t->omzet - $t->hpp],
                ['Biaya operasional', $biaya], ['Laba bersih', $t->omzet - $t->hpp - $biaya]]];
        }
        if ($jenis === 'mutasi') {                                                                     // 4.3
            $rows = DB::select("SELECT m.kode_sku, b.nama_barang,
                                       SUM(CASE WHEN m.jenis = 'masuk' THEN m.jumlah ELSE 0 END) AS masuk,
                                       -SUM(CASE WHEN m.jenis = 'jual' THEN m.jumlah ELSE 0 END) AS terjual,
                                       SUM(CASE WHEN m.jenis = 'retur' THEN m.jumlah ELSE 0 END) AS retur,
                                       SUM(CASE WHEN m.jenis = 'opname' THEN m.jumlah ELSE 0 END) AS koreksi, b.stok
                                FROM mutasi_stok m JOIN barang b USING (kode_sku) WHERE DATE(m.tanggal) BETWEEN ? AND ?
                                GROUP BY m.kode_sku, b.nama_barang, b.stok ORDER BY m.kode_sku", $p);

            return ['judul' => 'Mutasi stok', 'header' => ['Kode', 'Barang', 'Masuk', 'Terjual', 'Retur', 'Koreksi', 'Stok sekarang'],
                    'rows' => array_map('array_values', array_map('get_object_vars', $rows)), 'rp' => []];
        }

        return null;
    }
}
