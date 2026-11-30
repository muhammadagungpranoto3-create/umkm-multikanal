@extends('layouts.app')
@section('isi')
@php($nilai = $barang->sum(fn ($b) => $b->stok * $b->harga_beli))
<div class="stats">
  <x-stat icon="box" label="Jenis barang">{{ $barang->count() }}</x-stat>
  <x-stat icon="layers" label="Total unit stok">{{ number_format($barang->sum('stok'), 0, ',', '.') }}</x-stat>
  <x-stat icon="wallet" label="Nilai persediaan">@rupiah($nilai)</x-stat>
  <x-stat icon="alert" label="Stok menipis" tone="{{ count($menipis) ? 'warn' : '' }}">{{ count($menipis) }}</x-stat>
</div>
@if ($menipis)
  <div class="alert"><b>1.3 Stok menipis:</b>
    @foreach ($menipis as $i){{ $i->nama_barang }} ({{ $i->stok }} dari ambang {{ $i->ambang_batas }}){{ $loop->last ? '' : ', ' }}@endforeach
  </div>
@endif

<div class="grid">
  <form method="POST" action="{{ route('stok.barang') }}">@csrf
    <section>
      <h3>1.1 Daftarkan barang baru</h3>
      <div class="form-grid">
        <x-input label="SKU / kode" name="sku" />
        <x-input label="Nama barang" name="nama" />
        <x-input label="Kategori" name="kategori" />
        <x-input label="Harga beli" name="beli" type="number" min="0" />
        <x-input label="Harga jual" name="jual" type="number" min="0" />
        <x-input label="Stok awal" name="stok" type="number" min="0" value="0" />
        <x-input label="Ambang batas stok" name="min" type="number" min="0" value="5" />
      </div>
      <button class="btn">Simpan barang</button>
    </section>
  </form>

  <div>
    <form method="POST" action="{{ route('stok.masuk') }}">@csrf
      <section>
        <h3>1.2 Tambah stok masuk</h3>
        <div class="form-grid">
          <x-select label="Barang" name="sku">
            @foreach ($barang as $b)<option value="{{ $b->kode_sku }}">{{ $b->kode_sku }} · {{ $b->nama_barang }} (stok {{ $b->stok }})</option>@endforeach
          </x-select>
          <x-input label="Jumlah masuk" name="qty" type="number" min="1" />
          <x-input label="Pemasok / catatan" name="catatan" />
        </div>
        <button class="btn">Catat stok masuk</button>
      </section>
    </form>

    <form method="POST" action="{{ route('stok.opname') }}">@csrf
      <section>
        <h3>1.4 Koreksi stok (stock opname)</h3>
        <div class="form-grid">
          <x-select label="Barang" name="sku">
            @foreach ($barang as $b)<option value="{{ $b->kode_sku }}">{{ $b->kode_sku }} · {{ $b->nama_barang }} (stok {{ $b->stok }})</option>@endforeach
          </x-select>
          <x-input label="Jumlah fisik" name="fisik" type="number" min="0" />
          <x-input label="Alasan selisih" name="alasan" />
        </div>
        <button class="btn">Simpan koreksi</button>
      </section>
    </form>
  </div>
</div>

<section>
  <h3>1.5 Cari &amp; lihat stok</h3>
  <form method="GET" action="{{ route('stok') }}" class="search">
    <x-input label="Cari kode, nama, atau kategori" name="q" type="search" :value="$q" />
    <button class="btn btn-soft">Cari</button>
  </form>
  <div class="table-wrap"><table>
    <tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Beli</th><th>Jual</th><th>Stok</th><th>Ambang</th><th>Status</th></tr>
    @forelse ($hasil as $i)
      <tr>
        <td>{{ $i->kode_sku }}</td><td>{{ $i->nama_barang }}</td><td>{{ $i->kategori }}</td>
        <td>@rupiah($i->harga_beli)</td><td>@rupiah($i->harga_jual)</td><td>{{ $i->stok }}</td><td>{{ $i->ambang_batas }}</td>
        <td>@if ($i->stok <= $i->ambang_batas)<span class="tag tag-danger">Menipis</span>@else<span class="tag">Aman</span>@endif</td>
      </tr>
    @empty
      <tr><td colspan="8" class="muted">Belum ada data.</td></tr>
    @endforelse
  </table></div>
</section>
@endsection
