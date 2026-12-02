# Absensi Magang Tiga Serangkai

Aplikasi absensi untuk mahasiswa magang. PHP 7.4+ dan MySQL/MariaDB, tanpa framework.

## Peran

| Peran | Bisa apa |
|---|---|
| **Admin** | Kelola mahasiswa (tambah dari dasbor, ubah, nonaktifkan, hapus permanen, lihat email/NIM/password akun, reset password, reset wajah), periode magang dan divisi, akun satpam, rekap absensi (+ unduh CSV), log gerbang |
| **Mahasiswa** | Logbook harian, transkrip, daftar wajah (sekali), absen masuk dan absen keluar (masing-masing scan wajah + koordinat lokasi), riwayat absensi, log gerbang pribadi, ganti password |
| **Satpam** | Mencatat mahasiswa keluar / masuk kembali area perusahaan, melihat siapa yang sedang di luar, riwayat per tanggal |

## Pasang (XAMPP / hosting)

1. Salin folder ini ke `htdocs/absensi` (atau `public_html`).
2. Buka phpMyAdmin, tab **Import**, pilih `db.sql`. Database `absensi_tiga_serangkai` dibuat otomatis.
3. Edit `config.php`:
   - `db` : user dan password MySQL.
   - `kantor` : **ganti dengan koordinat kantor yang sebenarnya** dan atur `radius_m`.
   - `jam_masuk`, `toleransi_menit`, `jam_pulang` sesuai aturan perusahaan.
4. Pastikan folder `uploads/absen` bisa ditulis oleh web server.
5. Buka `http://localhost/absensi/`.

### Akun awal (segera ganti password)

| Peran | Username | Password |
|---|---|---|
| Admin | `admin` | `admin123` |
| Satpam | `satpam1` | `satpam123` |
| Mahasiswa (contoh) | `24100001` | `mhs12345` |

## Database lama

Tidak perlu import ulang. Saat halaman dibuka, aplikasi menambah kolom `email` dan `password_enc` ke tabel `users` secara otomatis. Password mahasiswa lama muncul di halaman admin setelah mahasiswa itu login sekali, atau setelah admin menekan Reset password.

## Poin & ranking

- Absen masuk tepat waktu (sampai jam masuk + toleransi): **+10**. Terlambat: **−1 per menit** setelah batas itu.
- Izin / sakit: **0** (dicatat admin di menu Izin, Sakit & Libur). Alpa: **−15** per hari kerja tanpa absen dan tanpa catatan izin/sakit.
- Sabtu, Minggu, dan tanggal yang diisi di Hari libur tidak dihitung alpa. Hari ini baru dihitung alpa mulai besok, dan alpa dihitung sejak akun dibuat atau periode magang mulai (mana yang lebih akhir).
- Nilai poin diatur di `config.php` (`poin_tepat`, `poin_per_menit`, `poin_alpa`).

## Logbook, review, transkrip

- **Mahasiswa** mengisi logbook harian (uraian, durasi, lampiran PDF/gambar/dokumen maks 5 MB). Selama belum disetujui, logbook bisa diubah; setelah diubah ia dikirim ulang untuk direview.
- **Admin (pembimbing)** membuka Logbook & Nilai (dasbor atau Kelola): menyetujui atau meminta revisi dengan catatan, dan memberi penilaian mingguan (disiplin, kualitas, inisiatif, komunikasi; skala 1–5). Dari Data Mahasiswa ada tombol Logbook & nilai per mahasiswa.
- **Transkrip**: rekap kehadiran akumulatif, nilai rata-rata, dan jam kerja logbook disetujui. Admin melihatnya di menu Logbook & Transkrip (satu menu), mahasiswa di halaman Transkrip miliknya. Tidak ada fitur cetak karena perusahaan sudah punya sistem sendiri. Lampiran disimpan di `uploads/logbook` dan hanya dibuka lewat `lampiran.php`.

## Wajib HTTPS

Browser hanya mengizinkan **kamera dan lokasi** di `https://` atau `http://localhost`. Untuk dipakai dari HP, pasang sertifikat SSL di server (di hosting biasanya gratis lewat Let's Encrypt). Tanpa HTTPS, halaman absen menampilkan pesan "Butuh HTTPS".

## Alur absensi

1. Admin menambah mahasiswa (NIM, divisi, tanggal mulai dan selesai magang).
2. Mahasiswa login, lalu **Daftar Wajah** sekali. Sistem merekam 4 sampel dan menyimpan ciri wajahnya (128 angka), bukan foto.
3. Absen masuk: buka kamera, wajah terdeteksi, GPS aktif. Koordinat dan jarak ke kantor tampil di bawah kamera. Server memeriksa periode magang, radius kantor, akurasi GPS, dan kecocokan wajah, lalu menyimpan jam, koordinat, skor wajah, dan foto bukti (berstempel waktu dan koordinat).
4. Absen keluar: sama, wajib scan wajah dan lokasi lagi.
5. Satpam mencatat izin keluar-masuk gerbang di tengah jam magang.

## Catatan keamanan dan batasan

- Pengenalan wajah berjalan di browser (face-api.js), lalu server membandingkan hasilnya dengan data terdaftar. Ini **tidak punya deteksi kehidupan (liveness)**: foto wajah yang ditampilkan ke kamera berpotensi lolos. Foto bukti tersimpan agar admin bisa memeriksa.
- Lokasi GPS dari browser bisa dipalsukan dengan aplikasi tertentu. Server menolak akurasi buruk dan koordinat di luar radius, tapi tidak bisa membuktikan lokasi itu asli.
- Foto absensi disimpan di `uploads/absen` dan hanya dibuka lewat `foto.php` (admin atau pemilik foto).
- Login memakai `password_hash`. Agar admin bisa melihat password mahasiswa, salinannya disimpan terenkripsi AES-256-GCM (kunci di `config.php` `app_key`, atau dibuat otomatis di `inc/.app_key`; jangan dibagikan). Siapa pun yang memegang database **dan** kunci itu bisa membacanya.
- Query memakai prepared statement, form dilindungi token CSRF, login dibatasi 5 percobaan per menit per sesi.
- Hari libur nasional belum dikecualikan dari hitungan alpa di rekap.

## Struktur

```
config.php        pengaturan
db.sql            skema + data awal
login.php  logout.php  akun.php  foto.php
inc/              bootstrap (database, sesi, helper), layout
api/              absen.php, enroll.php  (dipanggil kamera)
mahasiswa/        beranda, absen, wajah, riwayat
satpam/           gerbang, riwayat
admin/            dasbor, mahasiswa, divisi, satpam, rekap, kelola
assets/           style.css, face.js, vendor/face-api.js, models/
uploads/absen/    foto bukti (tidak bisa diakses langsung)
```

Library: [@vladmandic/face-api](https://github.com/vladmandic/face-api) (MIT) beserta model TinyFaceDetector, FaceLandmark68, dan FaceRecognition.
