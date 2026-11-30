@extends('layouts.app')
@section('isi')
@php
  $hariIni = now()->toDateString();
  $trxHari = collect($riwayat)->filter(fn ($s) => substr($s->tanggal, 0, 10) === $hariIni && $s->status === 'Selesai');
  $batal = collect($riwayat)->where('status', '!=', 'Selesai')->count();
@endphp
<div class="stats">
  <x-stat icon="receipt" label="Transaksi hari ini">{{ $trxHari->count() }}</x-stat>
  <x-stat icon="wallet" label="Omzet hari ini">@rupiah($trxHari->sum('total'))</x-stat>
  <x-stat icon="cart" label="Barang di keranjang">{{ count($cart) }}</x-stat>
  <x-stat icon="undo" label="Retur / batal" tone="{{ $batal ? 'warn' : '' }}">{{ $batal }}</x-stat>
</div>
<div class="grid">
  {{-- 2.1 Input pesanan: tombol memakai formaction supaya satu form melayani tambah, hapus, dan simpan --}}
  <form method="POST" action="{{ route('penjualan.tambah') }}">@csrf
    <section>
      <h3>2.1 Input pesanan</h3>
      <div class="form-grid">
        <x-select label="Kanal penjualan" name="kanal">
          @foreach ($kanal as $k)<option value="{{ $k->id_kanal }}" @selected(old('kanal') == $k->id_kanal)>{{ $k->nama_kanal }}</option>@endforeach
        </x-select>
        <x-select label="Pelanggan" name="pelanggan">
          <option value="">Umum (tanpa data)</option>
          @foreach ($pelanggan as $p)<option value="{{ $p->id_pelanggan }}" @selected(old('pelanggan') == $p->id_pelanggan)>{{ $p->nama }}</option>@endforeach
        </x-select>
        <x-input label="No. pesanan marketplace / catatan" name="note" />
      </div>
      <div class="form-grid">
        <x-select label="Barang" name="sku">
          @foreach ($barang as $b)
            <option value="{{ $b->kode_sku }}">{{ $b->kode_sku }} · {{ $b->nama_barang }} (tersedia {{ $b->stok - ($cart[$b->kode_sku]['q'] ?? 0) }})</option>
          @endforeach
        </x-select>
        <x-input label="Jumlah" name="qty" type="number" min="1" value="1" />
      </div>
      <p class="muted">2.2 Jumlah tersedia sudah dikurangi isi keranjang.</p>
      <button class="btn btn-soft">Tambah ke pesanan</button>

      <div class="table-wrap"><table>
        <tr><th>Barang</th><th>Jml</th><th>Harga</th><th>Subtotal</th><th></th></tr>
        @php($total = 0)
        @forelse ($cart as $sku => $c)
          @php($total += $c['q'] * $c['price'])
          <tr>
            <td>{{ $c['name'] }}</td><td>{{ $c['q'] }}</td><td>@rupiah($c['price'])</td><td>@rupiah($c['q'] * $c['price'])</td>
            <td><button class="btn btn-danger" name="sku" value="{{ $sku }}" formaction="{{ route('penjualan.hapus') }}">Hapus</button></td>
          </tr>
        @empty
          <tr><td colspan="5" class="muted">Belum ada data.</td></tr>
        @endforelse
        @if ($cart)<tr><td><b>Total</b></td><td></td><td></td><td><b>@rupiah($total)</b></td><td></td></tr>@endif
      </table></div>

      <button class="btn" formaction="{{ route('penjualan.simpan') }}">2.3 Simpan transaksi</button>
    </section>
  </form>

  <form method="POST" action="{{ route('penjualan.retur') }}">@csrf
    <section>
      <h3>2.5 Retur atau pembatalan</h3>
      <div class="form-grid">
        <x-select label="Transaksi" name="id">
          @foreach ($selesai as $s)<option value="{{ $s->id_penjualan }}">@trx($s->id_penjualan) · {{ $s->nama_kanal }} · @rupiah($s->total)</option>@endforeach
        </x-select>
        <x-select label="Jenis" name="jenis"><option>Retur</option><option>Batal</option></x-select>
        <x-input label="Alasan" name="alasan" />
      </div>
      <button class="btn btn-danger">Proses</button>
      <p class="muted">Seluruh barang pada transaksi dikembalikan ke stok.</p>
    </section>
  </form>
</div>

<section>
  <h3>2.4 Riwayat transaksi &amp; struk</h3>
  <div class="table-wrap"><table>
    <tr><th>No.</th><th>Tanggal</th><th>Kanal</th><th>Pelanggan</th><th>Total</th><th>Status</th><th></th></tr>
    @forelse ($riwayat as $s)
      <tr>
        <td>@trx($s->id_penjualan)</td><td>{{ substr($s->tanggal, 0, 10) }}</td><td>{{ $s->nama_kanal }}</td><td>{{ $s->nama ?: 'Umum' }}</td>
        <td>@rupiah($s->total)</td>
        <td><span class="tag {{ $s->status !== 'Selesai' ? 'tag-danger' : '' }}">{{ $s->status }}</span></td>
        <td><a class="btn btn-soft" href="{{ route('penjualan', ['struk' => $s->id_penjualan]) }}">Struk</a></td>
      </tr>
    @empty
      <tr><td colspan="7" class="muted">Belum ada data.</td></tr>
    @endforelse
  </table></div>
</section>
@endsection

{{-- 2.4 Struk (modal) --}}
@if ($struk)
  @section('struk')
    @php($s = $struk['s'])
    <div class="receipt">
      <b>STRUK @trx($s->id_penjualan)</b><br>
      {{ \Illuminate\Support\Carbon::parse($s->tanggal)->format('d/m/Y H.i.s') }}<br>
      Kanal: {{ $s->nama_kanal }}<br>
      Pelanggan: {{ $s->nama ?: 'Umum' }}<br>
      Kasir: {{ $s->username }}
      <hr>
      @foreach ($struk['items'] as $l)
        {{ $l->nama_barang }}
        <div class="row-between"><span>{{ $l->jumlah }} x @rupiah($l->harga_jual)</span><span>@rupiah($l->jumlah * $l->harga_jual)</span></div>
      @endforeach
      <hr>
      <div class="row-between"><b>TOTAL</b><b>@rupiah($s->total)</b></div>
      Status: {{ $s->status }}
      <hr>Terima kasih.<br><br>
      <button class="btn" onclick="cetak('print-receipt')">Cetak</button>
      <a class="btn btn-soft" href="{{ route('penjualan') }}">Tutup</a>
    </div>
  @endsection
@endif
