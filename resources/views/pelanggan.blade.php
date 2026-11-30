@extends('layouts.app')
@section('isi')
@php($daftar = collect($hasil))
<div class="stats">
  <x-stat icon="users" label="Pelanggan">{{ $daftar->count() }}</x-stat>
  <x-stat icon="receipt" label="Sudah pernah transaksi">{{ $daftar->where('trx', '>', 0)->count() }}</x-stat>
  <x-stat icon="shield" label="Data dianonimkan">{{ $daftar->where('status', 'Anonim')->count() }}</x-stat>
</div>
<form method="POST" action="{{ route('pelanggan.simpan') }}">@csrf
  <section>
    <h3>3.1 Registrasi &amp; 3.2 pembaruan pelanggan</h3>
    <input type="hidden" name="id" value="{{ old('id', $edit->id_pelanggan ?? '') }}">
    <div class="form-grid">
      <x-input label="Nama" name="nama" :value="$edit->nama ?? ''" />
      <x-input label="No. HP / WhatsApp" name="hp" type="tel" :value="$edit->no_hp ?? ''" />
      <x-input label="Email" name="email" type="email" :value="$edit->email ?? ''" />
      <x-select label="Kanal utama" name="kanal">
        @foreach ($kanal as $k)<option value="{{ $k->id_kanal }}" @selected(old('kanal', $edit->id_kanal ?? null) == $k->id_kanal)>{{ $k->nama_kanal }}</option>@endforeach
      </x-select>
      <x-input label="Alamat" name="alamat" :value="$edit->alamat ?? ''" />
    </div>
    <button class="btn">Simpan pelanggan</button>
    <a class="btn btn-soft" href="{{ route('pelanggan') }}">Kosongkan form</a>
  </section>
</form>

<section>
  <h3>3.3 Cari pelanggan</h3>
  <form method="GET" action="{{ route('pelanggan') }}" class="search">
    <x-input label="Nama, HP, atau email" name="q" type="search" :value="$q" />
    <button class="btn btn-soft">Cari</button>
  </form>
  <div class="table-wrap"><table>
    <tr><th>ID</th><th>Nama</th><th>HP</th><th>Email</th><th>Kanal</th><th>Transaksi</th><th></th></tr>
    @forelse ($hasil as $p)
      <tr>
        <td>C-{{ str_pad($p->id_pelanggan, 3, '0', STR_PAD_LEFT) }}</td><td>{{ $p->nama }}</td><td>{{ $p->no_hp }}</td>
        <td>{{ $p->email }}</td><td>{{ $p->nama_kanal }}</td><td>{{ $p->trx }}</td>
        <td>
          <a class="btn btn-soft" href="{{ route('pelanggan', ['edit' => $p->id_pelanggan]) }}">Ubah</a>
          <form method="POST" action="{{ route('pelanggan.hapus', $p->id_pelanggan) }}" class="inline" onsubmit="return confirm('Hapus data pelanggan ini?')">
            @csrf<button class="btn btn-danger">Hapus</button>
          </form>
        </td>
      </tr>
    @empty
      <tr><td colspan="7" class="muted">Belum ada data.</td></tr>
    @endforelse
  </table></div>
  <p class="muted">3.4 Hapus: pelanggan tanpa transaksi dihapus penuh. Pelanggan yang punya transaksi dianonimkan agar laporan tetap utuh.</p>
</section>
@endsection
