@extends('layouts.app')
@section('isi')
<section id="report-section">
  <h3>Periode laporan</h3>
  <form method="GET" action="{{ route('laporan') }}">
    <div class="form-grid">
      <x-input label="Dari" name="from" type="date" :value="$from" />
      <x-input label="Sampai" name="to" type="date" :value="$to" />
      <x-input label="Biaya operasional (untuk laba-rugi)" name="cost" type="number" min="0" :value="$biaya" />
    </div>
    <button class="btn" name="r" value="rekap">4.1 Rekap transaksi</button>
    <button class="btn" name="r" value="laba">4.2 Laba-rugi</button>
    <button class="btn" name="r" value="mutasi">4.3 Mutasi stok</button>
    @if ($lap)
      <a class="btn btn-soft" href="javascript:cetak('print-report')">4.4 Cetak / simpan PDF</a>
      <a class="btn btn-soft" href="{{ $csvUrl }}">4.4 Unduh CSV</a>
    @endif
  </form>

  <div id="report-output" style="margin-top:12px">
    @if ($lap)
      <h3>{{ $lap['judul'] }} ({{ $from }} s/d {{ $to }})</h3>
      @if ($jenis === 'laba' && count($lap['rows']) === 5)
        @php($lb = (float) $lap['rows'][4][1])
        <div class="stats">
          <x-stat icon="wallet" label="Omzet">@rupiah($lap['rows'][0][1])</x-stat>
          <x-stat icon="layers" label="Laba kotor">@rupiah($lap['rows'][2][1])</x-stat>
          <x-stat icon="trend" label="Laba bersih" tone="{{ $lb < 0 ? 'danger' : '' }}">@rupiah($lb)</x-stat>
        </div>
      @endif
      @if ($lap['rows'])
        <div class="table-wrap"><table>
          <tr>@foreach ($lap['header'] as $h)<th>{{ $h }}</th>@endforeach</tr>
          @foreach ($lap['rows'] as $row)
            <tr>@foreach ($row as $i => $c)<td>{{ in_array($i, $lap['rp'], true) ? 'Rp'.number_format((float) $c, 0, ',', '.') : $c }}</td>@endforeach</tr>
          @endforeach
        </table></div>
      @else
        <p class="muted">Tidak ada data pada periode ini.</p>
      @endif
    @endif
  </div>
</section>
@endsection
