# Prompt untuk implementasi penerima API PMB di SIAKAD

Salin bagian prompt di bawah ke sesi Codex yang membuka repo SIAKAD.

## Prompt

Implementasikan endpoint penerima PMB di repo Laravel SIAKAD untuk domain `siakad.stitmambaulhikmah.com`. Admin PMB mengirim satu pendaftar yang lulus seleksi PMB dan memilih tahun angkatan masuk. Endpoint membuat akun dan data mahasiswa baru di SIAKAD, lalu mengembalikan NIM. Ini adalah impor awal satu arah. Data akademik selanjutnya dikelola di SIAKAD.

Baca instruksi repo lalu periksa `bootstrap/app.php`, rute yang aktif, skema dan model `User`, `Mahasiswa`, `Prodi`, `Admin/MahasiswaController`, alur reset kata sandi, dan aturan penomoran NIM yang sudah ada. Repo yang diperiksa di PMB memakai tabel `mahasiswa` dan `prodi`. Alur admin membuat `User` dengan `role=mahasiswa`, lalu membuat `Mahasiswa` dengan `user_id`, `nim`, `prodi_id`, `angkatan`, `status=aktif`, dan `dosen_pa_id` yang boleh kosong. Konfirmasi dari skema repo saat mengimplementasikan.

### Permintaan HTTP

Daftarkan rute stateless `POST /api/v1/pmb/mahasiswa`. Jika repo belum memuat rute API, daftarkan file rute API melalui konfigurasi Laravel yang tersedia. Pastikan prefiks `/api` muncul tepat satu kali.

- Header `Authorization: Bearer <token>`. Baca token dari konfigurasi server yang mengambil `SIAKAD_PMB_TOKEN` dari environment. Gunakan perbandingan waktu konstan dengan `hash_equals` dan tolak saat konfigurasi kosong.
- Header `Content-Type: application/json` dan `Accept: application/json`. Respons endpoint selalu JSON. Terapkan pembatasan laju.
- Payload contoh dengan data fiktif

```json
{
  "nomor_peserta": "PMB-2026-00042",
  "status_kelulusan": "lulus",
  "name": "Mahasiswa Contoh",
  "email": "mahasiswa@example.com",
  "prodi": "pai",
  "angkatan": 2026
}
```

Validasi `nomor_peserta` dengan pola `^PMB-[0-9]{4}-[0-9]{5,}$` dan maksimum 64 karakter, `status_kelulusan` tepat `lulus`, `name` string wajib maksimal 255 karakter, `email` email valid maksimal 255 karakter, `prodi` salah satu dari `pai` atau `pba`, dan `angkatan` integer dari 2000 sampai tahun berjalan + 1. `pai` berarti S1 Pendidikan Agama Islam dan `pba` berarti S1 Pendidikan Bahasa Arab. Gunakan konfigurasi lokal SIAKAD untuk memetakan keduanya ke ID pada tabel `prodi`. Validasi bahwa prodi hasil pemetaan ada sebelum membuat mahasiswa. Gunakan whitelist field pada operasi penyimpanan.

### Penyimpanan dan pengiriman ulang

1. Buat migrasi untuk menyimpan identitas sumber yang unik, yaitu `nomor_peserta` PMB. Gunakan kolom nullable dan indeks unik di tabel `mahasiswa` atau tabel integrasi dengan relasi unik ke mahasiswa. Biarkan mahasiswa lama tetap dapat dikelola melalui alur admin saat ini.
2. Periksa identitas sumber sebelum memeriksa keunikan email untuk pembuatan akun. Jika impor dengan nomor peserta itu sudah selesai, balas HTTP 200 dan NIM mahasiswa yang terhubung. Pengiriman ulang tidak mengubah akun, prodi, angkatan, status akademik, atau NIM. Jika email sudah dipakai akun lain dan nomor peserta belum terhubung, balas 409 dan ikuti proses rekonsiliasi manual. Jangan menggabungkan akun berdasarkan email.
3. Simpan akun, mahasiswa, dan identitas sumber dalam satu transaksi. Gunakan aturan penomoran NIM resmi SIAKAD. Kalau repo belum memilikinya, minta aturan kampus sebelum memilih skema NIM. Pastikan alokasi NIM aman saat permintaan paralel dan ditopang indeks unik. Tangani pelanggaran keunikan setelah rollback dengan membaca ulang identitas sumber. Jika impor yang sama telah selesai, balas 200 dengan NIM yang sama. Pastikan dua pengiriman paralel tidak menghasilkan mahasiswa, akun, atau NIM ganda.
4. Buat kredensial awal dengan nilai acak yang kuat dan simpan sebagai hash. Manfaatkan alur aktivasi atau reset kata sandi SIAKAD yang sudah tersedia. Jika diperlukan pekerjaan tambahan untuk aktivasi, jelaskan kepada operator sebelum dipakai. Jangan kembalikan kata sandi, token reset, atau informasi akun lain dalam respons integrasi.

### Respons

Kembalikan HTTP 201 untuk impor baru yang sudah berhasil disimpan, atau HTTP 200 untuk pengiriman ulang yang sudah pernah berhasil. Pada keduanya wajib gunakan bentuk berikut. `data.nomor_peserta` harus sama persis dengan permintaan. `data.nim` adalah string maksimal 64 karakter agar angka nol di awal tetap tersimpan.

```json
{
  "data": {
    "nomor_peserta": "PMB-2026-00042",
    "nim": "00123456"
  }
}
```

Kembalikan 401 untuk autentikasi gagal, 422 untuk data atau pemetaan prodi tidak valid, 409 untuk konflik akun atau data, dan 429 saat permintaan melampaui batas. Gunakan pesan JSON yang aman. Jaga agar nama, email, isi request, token, dan kredensial tidak bocor ke log atau pesan error. PMB hanya menandai berhasil saat respons 200 atau 201 mengembalikan nomor peserta cocok dan NIM yang valid.

### Verifikasi dan serah terima

- Tambahkan pengujian untuk autentikasi, token kosong, status selain lulus, prodi tidak terpetakan, validasi payload, impor sukses, 200 dengan NIM sama saat dikirim ulang, email yang sudah dipakai, serta rollback jika pembuatan mahasiswa gagal. Verifikasi penanganan permintaan paralel melalui pengujian yang sesuai dengan basis data produksi.
- Dokumentasikan variabel environment dan pemetaan prodi aktual, migrasi, langkah aktivasi akun, dan cara menjalankan pengujian. Jangan commit token, menulis ke data produksi, atau menggunakan identitas mahasiswa asli dalam pengujian.
- Jalankan tes dan tampilkan rute hasil `php artisan route:list --path=api/v1/pmb/mahasiswa`. Laporkan file yang diubah, hasil pengujian, konfigurasi yang masih harus diisi, dan keputusan kampus yang masih diperlukan.

## Aktivasi PMB

1. Setelah penerima SIAKAD siap, pasang nilai `SIAKAD_PMB_TOKEN` yang sama dan acak pada environment server PMB dan SIAKAD. Muat ulang konfigurasi Laravel jika memakai cache konfigurasi.
2. Jalankan `php artisan migrate` dari repo PMB untuk menambahkan kolom NIM dan waktu sinkronisasi. Jalankan migrasi penerima secara terpisah dari repo SIAKAD.
3. Di PMB buka **Admin → Sinkronisasi Pendaftar**, periksa periode dan angkatan masuk, lalu klik **Sinkron Sekarang**. Biarkan halaman terbuka sampai ringkasan muncul. Untuk satu orang, buka detail pendaftar Lulus dan klik **Kirim ke SIAKAD**. Verifikasi NIM di kedua sistem.
