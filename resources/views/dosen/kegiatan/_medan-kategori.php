<?php

/*
 * Konfigurasi layout kategori yang masih memiliki field khusus di form.
 * Isian Penelitian dan Pengabdian didefinisikan admin melalui pengaturan kategori.
 *
 * Per kategori:
 *   'penyelenggara' => label + contoh isian untuk kolom "Penyelenggara" (bisa berubah, mis. "Nama perusahaan")
 *   'medan'         => daftar isian tambahan. Tiap isian:
 *       'nama'  = nama field yang dikirim ke backend (detail[nama])
 *       'label' = tulisan label
 *       'tipe'  = 'pilihan' (dropdown) | 'radio' | 'teks' | 'angka' | 'tanggal' | 'rupiah' | 'turunan'
 *                 'rupiah'  = isian nominal, titik ribuan otomatis (backend membuang titiknya)
 *                 'turunan' = terisi otomatis dari isian lain, tidak bisa diketik. Butuh 'dari' (nama isian sumber)
 *                             dan 'peta' (nilai sumber => nilai yang ditampilkan)
 *       'opsi'  = daftar pilihan (untuk 'pilihan' dan 'radio')
 *       'wajib' = true / false
 *       'catatan' = (opsional) tulisan kecil di bawah isian
 */

$bawaan = [
    'Lomba' => [
        'penyelenggara' => ['label' => 'Penyelenggara lomba', 'placeholder' => 'Nama penyelenggara lomba'],
        'medan' => [
            ['nama' => 'tingkat', 'label' => 'Tingkat', 'tipe' => 'pilihan', 'wajib' => true,
                'opsi' => ['Internal', 'Kabupaten/Kota', 'Provinsi', 'Nasional', 'Internasional']],
            ['nama' => 'bentuk', 'label' => 'Bentuk keikutsertaan', 'tipe' => 'radio', 'wajib' => true,
                'opsi' => ['Individu', 'Tim'], 'catatan' => 'Pilih Tim untuk menambahkan anggota kegiatan.'],
            ['nama' => 'capaian', 'label' => 'Capaian', 'tipe' => 'pilihan', 'wajib' => true,
                'opsi' => ['Juara 1', 'Juara 2', 'Juara 3', 'Harapan', 'Finalis', 'Peserta']],
        ],
    ],

    'Kunjungan Industri' => [
        'penyelenggara' => ['label' => 'Nama industri tujuan', 'placeholder' => 'PT Contoh Industri'],
        'medan' => [
            ['nama' => 'lokasi', 'label' => 'Kota / lokasi', 'tipe' => 'teks', 'wajib' => true, 'placeholder' => 'Contoh : Bandung'],
            ['nama' => 'jumlah_peserta', 'label' => 'Jumlah peserta', 'tipe' => 'angka', 'wajib' => true, 'placeholder' => 'Contoh : 40'],
        ],
    ],

    'Seminar' => [
        'penyelenggara' => ['label' => 'Penyelenggara', 'placeholder' => 'Nama institusi'],
        'medan' => [
            ['nama' => 'peran', 'label' => 'Peran', 'tipe' => 'pilihan', 'wajib' => true,
                'opsi' => ['Peserta', 'Pembicara', 'Panitia']],
            ['nama' => 'tingkat', 'label' => 'Tingkat', 'tipe' => 'pilihan', 'wajib' => true,
                'opsi' => ['Lokal', 'Nasional', 'Internasional']],
            ['nama' => 'mode', 'label' => 'Mode pelaksanaan', 'tipe' => 'radio', 'wajib' => true,
                'opsi' => ['Luring', 'Daring']],
        ],
    ],

    'Pelatihan' => [
        'penyelenggara' => ['label' => 'Penyelenggara', 'placeholder' => 'Nama institusi'],
        'medan' => [
            ['nama' => 'jumlah_jam', 'label' => 'Jumlah jam pelatihan', 'tipe' => 'angka', 'wajib' => true, 'placeholder' => 'Contoh : 24'],
            ['nama' => 'mode', 'label' => 'Mode pelaksanaan', 'tipe' => 'radio', 'wajib' => true,
                'opsi' => ['Luring', 'Daring']],
            ['nama' => 'sertifikat', 'label' => 'Sertifikat', 'tipe' => 'radio', 'wajib' => true,
                'opsi' => ['Ada', 'Tidak ada']],
        ],
    ],

    'Penelitian' => [
        'penyelenggara' => ['label' => 'Afiliasi', 'placeholder' => 'Program Studi / Jurusan / Perguruan Tinggi'],
        'medan' => [],
    ],

    'Pengabdian' => [
        'penyelenggara' => ['label' => 'Afiliasi', 'placeholder' => 'Program Studi / Jurusan / Perguruan Tinggi'],
        'medan' => [],
    ],

];

return $bawaan;
