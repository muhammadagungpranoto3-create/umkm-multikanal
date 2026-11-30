<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Throwable;

/** Cadangan (5.3) dan pemulihan (5.4) memakai mysqldump / mysql. */
class CadanganService
{
    private function dir(): string
    {
        return storage_path('app/backups');
    }

    public function path(string $nama): string
    {
        return $this->dir() . DIRECTORY_SEPARATOR . basename($nama);
    }

    /** @return array{0:string,1:string,2:string,3:string,4:string,5:array} */
    private function koneksi(): array
    {
        $c = config('database.connections.mysql');
        $pw = (string) ($c['password'] ?? '');

        return [$c['host'], (string) $c['port'], $c['username'], $c['database'], $pw, $pw !== '' ? ['MYSQL_PWD' => $pw] : []];
    }

    public function cadangkan(string $jenis, ?int $userId): bool
    {
        @mkdir($this->dir(), 0775, true);
        [$host, $port, $user, $db, , $env] = $this->koneksi();
        $nama = 'cadangan_' . date('Ymd_His') . '.sql';
        $path = $this->path($nama);

        try {
            $hasil = Process::env($env)->timeout(300)->run([
                config('umkm.mysqldump'), '--routines', '-h', $host, '-P', $port, '-u', $user, '--result-file=' . $path, $db,
            ]);
            $ok = $hasil->successful() && is_file($path) && filesize($path) > 0;
        } catch (Throwable $e) {
            report($e);
            $ok = false;
        }

        DB::table('log_cadangan')->insert([
            'jenis' => $jenis, 'nama_file' => $nama, 'status' => $ok ? 'Berhasil' : 'Gagal',
            'ukuran_kb' => $ok ? (int) ceil(filesize($path) / 1024) : null, 'id_pengguna' => $userId,
        ]);

        if ($ok) {
            DB::update('UPDATE jadwal_cadangan SET terakhir_dijalankan = NOW()');
            $file = glob($this->dir() . '/cadangan_*.sql') ?: [];
            rsort($file);
            foreach (array_slice($file, config('umkm.maks_cadangan')) as $lama) {
                @unlink($lama);
            }
        } else {
            @unlink($path);
        }

        return $ok;
    }

    public function pulihkan(int $id): bool
    {
        $b = DB::table('log_cadangan')->where('id_cadangan', $id)->where('status', 'Berhasil')->first();
        if (! $b || ! is_file($this->path($b->nama_file))) {
            return false;
        }
        [$host, $port, $user, $db, , $env] = $this->koneksi();
        $handle = fopen($this->path($b->nama_file), 'r');

        try {
            $hasil = Process::env($env)->timeout(300)->input($handle)
                ->run([config('umkm.mysql'), '-h', $host, '-P', $port, '-u', $user, $db]);
            $ok = $hasil->successful();
        } catch (Throwable $e) {
            report($e);
            $ok = false;
        } finally {
            fclose($handle);
        }

        if ($ok) {
            DB::update('UPDATE log_cadangan SET dipulihkan_pada = NOW() WHERE id_cadangan = ?', [$id]);
        }

        return $ok;
    }

    /** Dipanggil saat login: buat cadangan otomatis bila jadwalnya sudah jatuh tempo. */
    public function otomatis(?int $userId): void
    {
        $j = DB::table('jadwal_cadangan')->first();
        if (! $j) {
            return;
        }
        $jatuhTempo = ! $j->terakhir_dijalankan
            || (time() - strtotime($j->terakhir_dijalankan)) / 86400 >= config('umkm.interval_cadangan')[$j->frekuensi];
        $adaData = DB::table('barang')->exists() || DB::table('penjualan')->exists();

        if ($jatuhTempo && $adaData) {
            $this->cadangkan('Otomatis', $userId);
        }
    }
}
