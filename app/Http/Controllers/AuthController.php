<?php

namespace App\Http\Controllers;

use App\Services\CadanganService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/** 5.2 Autentikasi */
class AuthController extends Controller
{
    public function form()
    {
        return session()->has('user') ? redirect()->route(session('user.tabs.0', 'stok')) : view('login');
    }

    public function masuk(Request $r, CadanganService $cadangan)
    {
        $r->validate(['username' => 'required', 'password' => 'required']);

        $kunci = 'login:' . strtolower($r->input('username')) . '|' . $r->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            return back()->with('galat', 'Terlalu banyak percobaan. Coba lagi dalam ' . RateLimiter::availableIn($kunci) . ' detik.');
        }

        $u = DB::selectOne('SELECT u.*, r.nama_peran FROM pengguna u JOIN peran r USING (id_peran)
                            WHERE u.username = ? AND u.aktif = 1', [$r->input('username')]);
        $pw = (string) $r->input('password');

        // Sandi awal dari file SQL berupa SHA-256 (64 heksa); sisanya bcrypt
        $lama = $u && strlen($u->password_hash) === 64 && ctype_xdigit($u->password_hash);
        $ok = $u && ($lama ? hash_equals($u->password_hash, hash('sha256', $pw)) : Hash::check($pw, $u->password_hash));

        if (! $ok) {
            RateLimiter::hit($kunci, 60);

            return back()->withInput($r->only('username'))->with('galat', 'Nama pengguna atau kata sandi salah.');
        }
        RateLimiter::clear($kunci);

        if ($lama || Hash::needsRehash($u->password_hash)) {
            DB::update('UPDATE pengguna SET password_hash = ? WHERE id_pengguna = ?', [Hash::make($pw), $u->id_pengguna]);
        }
        DB::update('UPDATE pengguna SET terakhir_masuk = NOW() WHERE id_pengguna = ?', [$u->id_pengguna]);

        $modul = DB::table('hak_akses')->where('id_peran', $u->id_peran)->pluck('modul')->all();
        $tabs = array_values(array_filter(array_keys(config('umkm.tabs')), fn ($t) => in_array($t, $modul, true)));

        $r->session()->regenerate();
        session(['user' => ['id' => (int) $u->id_pengguna, 'u' => $u->username, 'role' => $u->nama_peran, 'tabs' => $tabs]]);

        try {
            $cadangan->otomatis((int) $u->id_pengguna);
        } catch (Throwable $e) {
            report($e);
        }

        return redirect()->route($tabs[0] ?? 'stok');
    }

    public function keluar(Request $r)
    {
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }
}
