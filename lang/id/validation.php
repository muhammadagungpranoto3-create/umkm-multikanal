<?php

// Pesan validasi berbahasa Indonesia. Kunci yang tidak ada memakai bahasa Inggris bawaan Laravel.
return [
    'required' => ':attribute wajib diisi.',
    'unique'   => ':attribute sudah dipakai.',
    'integer'  => ':attribute harus berupa angka bulat.',
    'numeric'  => ':attribute harus berupa angka.',
    'min'      => ['numeric' => ':attribute minimal :min.', 'string' => ':attribute minimal :min karakter.'],
    'max'      => ['numeric' => ':attribute maksimal :max.', 'string' => ':attribute maksimal :max karakter.'],
    'date'     => ':attribute bukan tanggal yang valid.',
    'email'    => ':attribute bukan alamat email yang valid.',
    'in'       => ':attribute yang dipilih tidak valid.',
    'exists'   => ':attribute yang dipilih tidak ditemukan.',

    'attributes' => [
        'sku' => 'Kode barang', 'nama' => 'Nama', 'beli' => 'Harga beli', 'jual' => 'Harga jual', 'stok' => 'Stok awal',
        'min' => 'Ambang batas', 'qty' => 'Jumlah', 'fisik' => 'Jumlah fisik', 'hp' => 'Nomor HP', 'email' => 'Email',
        'username' => 'Nama pengguna', 'password' => 'Kata sandi', 'peran' => 'Peran', 'kanal' => 'Kanal',
        'jenis' => 'Jenis', 'from' => 'Tanggal awal', 'to' => 'Tanggal akhir', 'cost' => 'Biaya operasional',
    ],
];
