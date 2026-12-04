# Kos Hijau - Sistem Informasi Manajemen Kos (PHP + MariaDB)

Web manajemen kos dengan dua peran: **pemilik kos** dan **penghuni kos**. Tampilan mengikuti desain Figma "tugas 9 RPL".

## Cara menjalankan (XAMPP)
1. Salin folder `kos-app` ke `C:\xampp\htdocs\`.
2. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka `http://localhost/kos-app/setup.php` (membuat database `kos_app`, tabel, kunci enkripsi, dan data contoh).
4. Buka `http://localhost/kos-app/login.php`.
5. **Hapus `setup.php`** setelah selesai.

Butuh PHP 8.1+. Pengaturan database ada di `app/config.php` (bawaan XAMPP: user `root`, tanpa kata sandi).

## Akun contoh
| Peran | Email | Kata sandi |
|---|---|---|
| Pemilik kos | pemilik@kos.test | Pemilik123! |
| Penghuni | ayu.putri@email.com | Penghuni123! |

Penghuni contoh lain: rizky.p@, nabila.z@, fajar.m@ (tagihan terlambat), citra.l@ (terlambat), ardi.s@ (belum jatuh tempo) `@email.com`, kata sandi sama.

## Fitur
**Pemilik:** dashboard; Data Kamar (statistik dan daftar kamar); Data Penghuni (cari, tambah, hapus, akses akun, kata sandi sementara); Pembayaran (persentase, keuntungan, sudah/belum bayar, tandai lunas, notifikasi telat bayar); Keluhan (statistik, filter, cari, detail, ubah status + catatan).
**Penghuni:** beranda (kamar, tagihan bulan ini, peringatan terlambat, notifikasi); riwayat tagihan; ajukan dan pantau keluhan; ganti kata sandi.

## Keamanan
Prepared statement (PDO), password_hash, token CSRF di semua formulir, sesi HttpOnly + SameSite, pembatasan 5x gagal login per 15 menit, pemeriksaan peran di setiap halaman, output di-escape (anti XSS), NIK terenkripsi AES-256-GCM dengan pencarian lewat blind index (HMAC), kata sandi penghuni tidak pernah terlihat pemilik.
Sebelum dipasang di server sungguhan: ubah `debug` menjadi `false` di `app/config.php`, hapus `setup.php`, dan pakai HTTPS.

## Struktur
`app/` (inti: konfigurasi, database, auth, helper) · `pemilik/` · `penghuni/` · `assets/` (CSS, JS, logo dan ilustrasi SVG) · `database/schema.sql`
