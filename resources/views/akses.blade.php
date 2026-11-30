@extends('layouts.app')
@section('isi')
<div class="grid">
  <section>
    <h3>5.1 Peran &amp; hak akses</h3>
    <form method="POST" action="{{ route('akses.pengguna') }}">@csrf
      <div class="form-grid">
        <x-input label="Nama pengguna" name="username" />
        <x-input label="Kata sandi" name="password" type="password" />
        <x-select label="Peran" name="peran">
          @foreach ($peran as $p)<option value="{{ $p->id_peran }}">{{ $p->nama_peran }}</option>@endforeach
        </x-select>
      </div>
      <button class="btn">Simpan pengguna</button>
    </form>
    <div class="table-wrap"><table>
      <tr><th>Pengguna</th><th>Peran</th><th>Akses</th><th></th></tr>
      @foreach ($users as $u)
        <tr>
          <td>{{ $u->username }}</td><td>{{ $u->nama_peran }}</td><td>{{ $akses[$u->id_peran] ?? '' }}</td>
          <td>
            @if ($u->username !== 'admin')
              <form method="POST" action="{{ route('akses.pengguna.hapus', $u->id_pengguna) }}" class="inline" onsubmit="return confirm('Hapus pengguna ini?')">
                @csrf<button class="btn btn-danger">Hapus</button>
              </form>
            @endif
          </td>
        </tr>
      @endforeach
    </table></div>
  </section>

  <section>
    <h3>5.3 Jadwal pencadangan</h3>
    <form method="POST" action="{{ route('akses.jadwal') }}">@csrf
      <div class="form-grid">
        <x-select label="Frekuensi" name="frekuensi" onchange="this.form.submit()">
          @foreach (array_keys(config('umkm.interval_cadangan')) as $f)<option @selected(($jadwal->frekuensi ?? 'Harian') === $f)>{{ $f }}</option>@endforeach
        </x-select>
      </div>
    </form>
    <form method="POST" action="{{ route('akses.cadangkan') }}">@csrf<button class="btn">Cadangkan sekarang</button></form>
    <p class="muted">Cadangan otomatis dibuat saat Anda masuk bila sudah jatuh tempo. Disimpan di storage/app/backups, maksimal {{ config('umkm.maks_cadangan') }} salinan.</p>

    <h3>5.4 Pulihkan data</h3>
    <div class="table-wrap"><table>
      <tr><th>Waktu</th><th>Jenis</th><th></th></tr>
      @forelse ($log as $b)
        <tr>
          <td>{{ \Illuminate\Support\Carbon::parse($b->waktu)->format('d/m/Y H.i') }}</td>
          <td>{{ $b->jenis }}{{ $b->status === 'Gagal' ? ' (gagal)' : '' }}</td>
          <td>
            @if ($b->ada)
              <form method="POST" action="{{ route('akses.pulihkan', $b->id_cadangan) }}" class="inline"
                    onsubmit="return confirm('Pulihkan database dari cadangan ini? Data saat ini akan diganti.')">@csrf<button class="btn">Pulihkan</button></form>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="3" class="muted">Belum ada data.</td></tr>
      @endforelse
    </table></div>
  </section>
</div>
@endsection
