<?php
// Pengaturan aplikasi. Sesuaikan sebelum dipakai.
return [
    'app_name'  => 'Absensi Magang Tiga Serangkai',
    'timezone'  => 'Asia/Jakarta',

    'db' => [
        'host'    => 'localhost',
        'name'    => 'absensi_tiga_serangkai',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    // Kunci untuk mengenkripsi salinan password mahasiswa yang dilihat admin.
    // Kosongkan (null) agar dibuat otomatis di inc/.app_key. Jangan diubah setelah dipakai,
    // karena password yang sudah tersimpan jadi tidak terbaca (admin tinggal reset password).
    'app_key' => null,

    // Titik kantor dan radius absen yang diizinkan.
    // CONTOH saja: ganti dengan koordinat kantor yang sebenarnya
    // (buka Google Maps, klik kanan di lokasi kantor, salin angka koordinatnya).
    'kantor' => [
        'lat'      => -7.5561,
        'lng'      => 110.8316,
        'radius_m' => 150,
    ],

    // Akun contoh yang ditampilkan di bawah form login: [peran, username, password].
    // Kosongkan ([]) sebelum aplikasi dipakai sungguhan.
    'akun_demo' => [
        ['Admin',     'admin',    'admin123'],
        ['Satpam',    'satpam1',  'satpam123'],
        ['Mahasiswa', '24100001', 'mhs12345'],
    ],

    // Aturan jam
    'jam_masuk'        => '08:00',   // batas jam masuk
    'toleransi_menit'  => 15,        // lewat dari batas + toleransi = terlambat
    'jam_pulang'       => '16:00',   // sebelum jam ini dicatat "pulang cepat"
    // Sistem poin: masuk sampai batas (jam_masuk + toleransi) = +poin_tepat; telat = -poin_per_menit tiap menit.
    'poin_tepat'       => 10,
    'poin_per_menit'   => 1,
    'poin_alpa'        => 15,        // alpa (hari kerja tanpa absen dan tanpa izin/sakit) = -15. Izin/sakit = 0.
    'akurasi_maks_m'   => 100,       // GPS dengan akurasi lebih buruk dari ini ditolak

    // Ambang kemiripan wajah (jarak Euclidean). Makin kecil makin ketat.
    // 0.45 ketat, 0.5 seimbang, 0.6 longgar.
    'wajah_ambang' => 0.5,

    // Isi jika aplikasi ada di subfolder dan alamatnya salah terdeteksi, contoh: '/absensi'
    'base_url' => null,
];
