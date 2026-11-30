# UMKM Multikanal di Laravel

Zip ini berisi file yang perlu digabung ke proyek Laravel Anda (struktur folder sama). Pilih "Replace/Merge" bila ditanya.
Tampilan (CSS) dan alur fitur sama dengan versi sebelumnya. Data tersimpan di MySQL dan stok dihitung oleh trigger database.

## 1. Gabungkan file
Salin isi zip ke folder proyek, mis. `C:\laragon\www\umkm-multikanal\`.

| File | Keterangan |
|---|---|
| `.env`, `.env.example` | DB MySQL `umkm_multikanal`, sesi dan cache memakai file, `APP_KEY` tidak diubah |
| `config/app.php` | hanya zona waktu menjadi `Asia/Jakarta` |
| `config/umkm.php` | daftar tab, jadwal cadangan |
| `bootstrap/app.php` | alias middleware `login` dan `akses`, pesan galat dari trigger |
| `routes/web.php` | semua rute |
| `app/Http/Controllers/*`, `app/Http/Middleware/*`, `app/Services/CadanganService.php`, `app/Providers/AppServiceProvider.php` | logika aplikasi |
| `resources/views/*`, `public/assets/css/style.css`, `lang/id/validation.php` | tampilan dan pesan validasi |
| `database/umkm_multikanal.sql` | skema, trigger, prosedur, dan data awal |

## 2. Impor database (sekali saja)
Impor `database/umkm_multikanal.sql` lewat HeidiSQL atau phpMyAdmin. Database `umkm_multikanal` dibuat otomatis.
Tidak perlu `php artisan migrate`: tabel aplikasi sudah ada di file SQL.

## 3. Periksa `.env`
Sesuaikan `DB_USERNAME` dan `DB_PASSWORD`. Untuk cadangan, isi lokasi lengkap (garis miring biasa), mis.:
```env
MYSQLDUMP_PATH="C:/laragon/bin/mysql/mysql-8.0.30-winx64/bin/mysqldump.exe"
MYSQL_PATH="C:/laragon/bin/mysql/mysql-8.0.30-winx64/bin/mysql.exe"
```
Lalu jalankan `php artisan config:clear`.

## 4. Jalankan
```bash
php artisan route:list      # harus ada /login, /stok, /penjualan, /pelanggan, /laporan, /akses
php artisan serve           # atau buka http://umkm-multikanal.test di Laragon
```
Masuk dengan **admin / admin123**. Kata sandi otomatis diubah ke bcrypt saat login pertama. Ganti segera di menu Akses.

## Daftar uji cepat
1. Tab Stok: 3 barang contoh muncul, BRG-002 tampil "Menipis".
2. Tambah barang, catat stok masuk, lakukan opname. Cek di Laporan > Mutasi stok.
3. Buat transaksi: stok berkurang **satu kali** (oleh trigger). Struk tampil.
4. Proses Retur pada transaksi itu: stok kembali.
5. Tab Akses: buat pengguna Kasir, keluar, masuk sebagai Kasir. Hanya Penjualan dan Pelanggan yang tampil.
6. Tab Akses: Cadangkan sekarang, lalu Pulihkan.

## Jika ada masalah
| Gejala | Solusi |
|---|---|
| 419 Page Expired | Buka lewat alamat yang sama dengan `APP_URL`, jangan campur `localhost` dan `127.0.0.1` |
| 500 saat login | Lihat `storage/logs/laravel.log`; pastikan database sudah diimpor dan `php artisan config:clear` sudah dijalankan |
| Cadangan gagal | `MYSQLDUMP_PATH` salah. Jalankan `php artisan config:clear` setelah mengubah `.env` |
| "Stok tidak mencukupi" | Itu trigger database bekerja. Muat ulang halaman lalu periksa stok |

Untuk internet publik: aktifkan HTTPS, set `APP_DEBUG=false`, dan ganti kata sandi `admin`.
