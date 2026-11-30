@php
    $user  = session('user');
    $tabs  = config('umkm.tabs');
    $aktif = request()->route()?->getName();
    $ikon  = ['stok' => 'box', 'penjualan' => 'cart', 'pelanggan' => 'users', 'laporan' => 'chart', 'akses' => 'shield'];
    $sub   = [
        'stok'      => 'Kelola barang, stok masuk, dan koreksi stok.',
        'penjualan' => 'Catat pesanan dari semua kanal penjualan.',
        'pelanggan' => 'Data pelanggan beserta riwayat transaksinya.',
        'laporan'   => 'Rekap penjualan, laba-rugi, dan mutasi stok.',
        'akses'     => 'Atur pengguna, peran, dan pencadangan data.',
    ];
    $judul = isset($tabs[$aktif]) ? \Illuminate\Support\Str::after($tabs[$aktif], ' ') : 'Masuk';
    $css   = 'assets/css/style.css';
    $ver   = file_exists(public_path($css)) ? filemtime(public_path($css)) : 1;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0d1b16">
    <title>{{ $judul }} · Kelola Toko UMKM</title>
    <link rel="stylesheet" href="{{ asset($css) }}?v={{ $ver }}">
</head>
<body class="{{ $user ? 'app' : 'guest' }}">
    {{-- Kumpulan ikon (dipanggil dengan <svg class="ic"><use href="#i-nama"/></svg>) --}}
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <symbol id="i-store" viewBox="0 0 24 24"><path d="M3 9l1.5-5h15L21 9"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/></symbol>
        <symbol id="i-box" viewBox="0 0 24 24"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></symbol>
        <symbol id="i-cart" viewBox="0 0 24 24"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12.4a1 1 0 0 0 1 .8h8.8a1 1 0 0 0 1-.8L20 7H6"/></symbol>
        <symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17.5" cy="9" r="2.5"/><path d="M17 14.5a5 5 0 0 1 4.5 5"/></symbol>
        <symbol id="i-chart" viewBox="0 0 24 24"><path d="M5 20v-7M12 20V5M19 20v-10M3 20h18"/></symbol>
        <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/></symbol>
        <symbol id="i-out" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></symbol>
        <symbol id="i-layers" viewBox="0 0 24 24"><path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/></symbol>
        <symbol id="i-wallet" viewBox="0 0 24 24"><path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h14a1 1 0 0 0 1-1V9a1 1 0 0 0-1-1H5a2 2 0 0 1-2-2"/><circle cx="16.5" cy="14" r="1"/></symbol>
        <symbol id="i-alert" viewBox="0 0 24 24"><path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18v.01"/></symbol>
        <symbol id="i-receipt" viewBox="0 0 24 24"><path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2z"/><path d="M9 8h6M9 12h6"/></symbol>
        <symbol id="i-trend" viewBox="0 0 24 24"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></symbol>
        <symbol id="i-undo" viewBox="0 0 24 24"><path d="M9 14L4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/></symbol>
    </svg>

@if ($user)
    <aside class="sidebar">
        <a class="brand" href="{{ route($user['tabs'][0] ?? 'stok') }}">
            <span class="logo"><svg class="ic"><use href="#i-store"/></svg></span>
            <span><b>Toko UMKM</b><small>Multikanal</small></span>
        </a>
        <nav>
            @foreach ($tabs as $kunci => $label)
                @if (in_array($kunci, $user['tabs'], true))
                    <a href="{{ route($kunci) }}" class="{{ $aktif === $kunci ? 'on' : '' }}">
                        <svg class="ic"><use href="#i-{{ $ikon[$kunci] ?? 'box' }}"/></svg><span>{{ \Illuminate\Support\Str::after($label, ' ') }}</span>
                    </a>
                @endif
            @endforeach
        </nav>
        <div class="usercard">
            <span class="avatar">{{ strtoupper(substr($user['u'], 0, 1)) }}</span>
            <span class="who"><b>{{ $user['u'] }}</b><small>{{ $user['role'] }}</small></span>
            <form method="POST" action="{{ route('keluar') }}">@csrf
                <button class="icon-btn" title="Keluar" aria-label="Keluar"><svg class="ic"><use href="#i-out"/></svg></button>
            </form>
        </div>
    </aside>

    <div class="content">
        <header class="topbar">
            <div>
                <h1>{{ $judul }}</h1>
                <p>{{ $sub[$aktif] ?? '' }}</p>
            </div>
            <span class="date-chip">{{ \Illuminate\Support\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}</span>
            <div class="m-user">
                <span class="avatar">{{ strtoupper(substr($user['u'], 0, 1)) }}</span>
                <form method="POST" action="{{ route('keluar') }}">@csrf
                    <button class="icon-btn" title="Keluar" aria-label="Keluar"><svg class="ic"><use href="#i-out"/></svg></button>
                </form>
            </div>
        </header>
        <main id="app">@yield('isi')</main>
    </div>
@else
    <main id="app">@yield('isi')</main>
@endif

    <div id="receipt-modal" class="{{ trim($__env->yieldContent('struk')) ? 'on' : '' }}">@yield('struk')</div>

    @php
        $rawGalat = session('galat') ?? (isset($errors) && $errors->any() ? $errors->first() : null);
        $galat = is_array($rawGalat) ? ($rawGalat[0] ?? null) : $rawGalat;
        $teks = $galat ?: session('pesan');

        $toastClass = '';
        if ($teks) {
            $toastClass = $galat ? 'error show' : 'show';
        }
    @endphp

    <div id="toast" class="{{ $toastClass }}">{{ $teks }}</div>

    <script>
        // Cetak struk / laporan memakai kelas yang sama dengan CSS
        function cetak(kelas) {
            document.body.classList.add(kelas);
            const bersihkan = () => {
                document.body.classList.remove(kelas);
                window.removeEventListener('afterprint', bersihkan);
            };
            window.addEventListener('afterprint', bersihkan);
            window.print();
            setTimeout(bersihkan, 1000);
        }

        setTimeout(function () {
            const toast = document.getElementById('toast');
            if (toast) {
                toast.className = '';
            }
        }, 3200);

        // Ubah awalan nomor sub-proses ("1.1 Judul") menjadi lencana kecil
        document.querySelectorAll('h3').forEach(function (h) {
            const m = h.textContent.trim().match(/^(\d\.\d(?: & \d\.\d)?)\s+(.+)$/);
            if (!m) return;
            const badge = document.createElement('span');
            badge.className = 'step';
            badge.textContent = m[1];
            h.textContent = m[2];
            h.prepend(badge);
        });
    </script>
</body>
</html>
