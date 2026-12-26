<?php

return [
    'required' => ':Attribute wajib diisi.', 'email' => ':Attribute harus berupa alamat email yang benar.', 'integer' => ':Attribute harus berupa angka bulat.',
    'numeric' => ':Attribute harus berupa angka.', 'string' => ':Attribute harus berupa teks.', 'url' => ':Attribute harus berupa tautan yang benar.', 'regex' => 'Format :attribute tidak sesuai.', 'not_regex' => 'Format :attribute tidak sesuai.',
    'unique' => ':Attribute ini sudah dipakai.', 'confirmed' => 'Ulangi :attribute dengan isi yang sama.', 'in' => 'Pilihan :attribute tidak tersedia.', 'distinct' => ':Attribute tidak boleh sama.',
    'mimes' => ':Attribute harus berupa berkas: :values.', 'mimetypes' => ':Attribute harus berupa berkas: :values.', 'uploaded' => ':Attribute gagal diunggah. Mungkin ukurannya terlalu besar.', 'image' => ':Attribute harus berupa gambar.', 'file' => ':Attribute harus berupa berkas.', 'starts_with' => ':Attribute harus diawali: :values.',
    'max' => ['string' => ':Attribute maksimal :max karakter.', 'numeric' => ':Attribute maksimal :max.', 'file' => ':Attribute maksimal :max KB.', 'array' => ':Attribute maksimal :max butir.'],
    'min' => ['string' => ':Attribute minimal :min karakter.', 'numeric' => ':Attribute minimal :min.', 'file' => ':Attribute minimal :min KB.', 'array' => ':Attribute minimal :min butir.'],
    'between' => ['string' => ':Attribute harus :min sampai :max karakter.', 'numeric' => ':Attribute harus antara :min dan :max.', 'file' => ':Attribute harus :min sampai :max KB.', 'array' => ':Attribute harus :min sampai :max butir.'],
    'gt' => ['numeric' => ':Attribute harus lebih besar dari harga jual.'],
    'attributes' => ['nama' => 'nama', 'telepon' => 'nomor telepon', 'alamat' => 'alamat', 'kontak' => 'email atau WhatsApp', 'pesan' => 'pesan', 'metode' => 'cara bayar', 'bukti' => 'bukti pembayaran', 'sandi' => 'kata sandi', 'nama_situs' => 'nama website', 'db_nama' => 'nama database', 'db_user' => 'pengguna database', 'db_host' => 'host database', 'kas_awal' => 'kas awal', 'kas_akhir' => 'uang di laci'],
];
