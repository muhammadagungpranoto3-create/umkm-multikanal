@extends('layouts.app')
@section('isi')
<section class="login-box">
  <div class="login-brand">
    <span class="logo"><svg class="ic"><use href="#i-store"/></svg></span>
    <h2>Kelola Toko UMKM</h2>
    <p>Stok, penjualan multikanal, pelanggan, dan laporan dalam satu tempat.</p>
  </div>
  <form method="POST" action="{{ route('masuk') }}">
    @csrf
    <div class="form-grid one">
      <x-input label="Nama pengguna" name="username" placeholder="mis. admin" autocomplete="username" autofocus />
      <x-input label="Kata sandi" name="password" type="password" placeholder="Kata sandi Anda" autocomplete="current-password" />
    </div>
    <button class="btn btn-block">Masuk</button>
  </form>
  <p class="muted center">Akun awal: admin / admin123. Ganti segera di menu Akses.</p>
</section>
@endsection
