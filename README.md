# 📚 MyBooks — Dokumentasi Lengkap

## Informasi Proyek
- **Nama Website:** MyBooks
- **Nama Database:** MyBooks
- **Bahasa:** PHP + MySQL (XAMPP)
- **URL Lokal:** http://localhost/MyBooks/

---

## 📁 Struktur Folder

```
MyBooks/
│
├── 📄 index.php              ← Halaman utama / beranda
├── 📄 login.php              ← Halaman login
├── 📄 register.php           ← Halaman registrasi member
├── 📄 logout.php             ← Proses logout
├── 📄 setup.php              ← Script instalasi database (hapus setelah dipakai!)
├── 📄 database.sql           ← File SQL manual (opsional)
│
├── 📁 includes/
│   └── config.php            ← Konfigurasi database & helper functions
│
├── 📁 assets/
│   ├── css/
│   │   └── style.css         ← Stylesheet utama (desain keren)
│   ├── js/
│   │   └── main.js           ← JavaScript (modal, interaksi)
│   └── images/
│       └── books/            ← Folder gambar buku (kosong, isi sendiri)
│
├── 📁 uploads/
│   └── books/                ← Upload cover buku
│
├── 📁 customer/              ← Semua halaman untuk member/customer
│   ├── includes/
│   │   ├── header.php        ← Header navbar customer
│   │   └── footer.php        ← Footer customer
│   └── pages/
│       ├── katalog.php       ← Katalog buku (dengan filter & pencarian)
│       ├── detail_buku.php   ← Detail buku + ulasan + pinjam
│       ├── koleksi.php       ← Koleksi pribadi
│       ├── peminjaman.php    ← Riwayat & kelola peminjaman
│       └── profil.php        ← Profil & ganti password
│
└── 📁 admin/                 ← Semua halaman untuk admin
    ├── index.php             ← Dashboard admin
    ├── includes/
    │   ├── header.php        ← Header sidebar admin
    │   └── footer.php        ← Footer admin
    └── pages/
        ├── buku.php          ← CRUD buku + kategori relasi
        ├── kategori.php      ← CRUD kategori buku
        ├── peminjaman.php    ← Kelola semua peminjaman
        ├── ulasan.php        ← Lihat & hapus ulasan
        ├── koleksi.php       ← Lihat koleksi semua member
        └── user.php          ← CRUD pengguna + reset password
```

---

## 🗄️ Tabel Database (sesuai ERD)

| Tabel | Deskripsi |
|-------|-----------|
| `user` | Data pengguna (admin & customer) |
| `buku` | Data koleksi buku |
| `kategoribuku` | Kategori/genre buku |
| `kategoribuku_relasi` | Pivot table buku ↔ kategori (many-to-many) |
| `peminjaman` | Riwayat peminjaman buku |
| `ulasanbuku` | Ulasan dan rating buku oleh member |
| `koleksipribadi` | Koleksi buku pribadi tiap member |

---

## 🚀 Cara Instalasi

### 1. Persiapan
- Pastikan XAMPP sudah terinstall dan Apache + MySQL berjalan
- Pastikan PHP versi 7.4+ (disarankan PHP 8.x)

### 2. Letakkan Folder
```
Salin folder MyBooks ke: C:\xampp\htdocs\MyBooks\
```

### 3. Jalankan Setup
Buka browser dan akses:
```
http://localhost/MyBooks/setup.php
```
Script ini akan otomatis:
- Membuat database `MyBooks`
- Membuat semua tabel
- Memasukkan akun admin
- Memasukkan kategori dan buku contoh

### 4. Hapus setup.php
Setelah setup berhasil, **hapus file `setup.php`** untuk keamanan!

### 5. Akses Website
- **Website:** http://localhost/MyBooks/
- **Admin:** http://localhost/MyBooks/admin/

---

## 🔑 Akun Default

### Admin
- **Email:** zanadmin@gmail.com
- **Password:** 2007

### Member (buat sendiri via Register)
- Daftar di: http://localhost/MyBooks/register.php

---

## ⚙️ Konfigurasi Database

Edit file `includes/config.php` jika perlu:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');    // username MySQL Anda
define('DB_PASS', '');        // password MySQL Anda (kosong di XAMPP default)
define('DB_NAME', 'MyBooks');
```

---

## ✨ Fitur Lengkap

### 🌐 Halaman Publik
- Beranda dengan hero, statistik, kategori, dan buku terbaru
- Katalog buku dengan pencarian dan filter kategori
- Detail buku dengan informasi lengkap

### 👤 Fitur Member (Customer)
- Registrasi & login akun
- Jelajahi katalog buku
- Filter buku berdasarkan kategori
- Lihat detail buku
- **Pinjam buku** (stok otomatis berkurang)
- **Kembalikan buku** (stok otomatis bertambah)
- **Tambah ke koleksi pribadi**
- **Tulis ulasan & rating** (bintang 1-5)
- Lihat riwayat peminjaman
- Kelola koleksi pribadi
- Edit profil & ganti password

### 🔧 Fitur Admin
- **Dashboard** dengan statistik real-time
- **Manajemen Buku:** Tambah, edit, hapus buku + kategori (multi-pilih)
- **Manajemen Kategori:** CRUD kategori buku
- **Manajemen Peminjaman:** Lihat semua, tambah manual, tandai dikembalikan, filter status
- **Manajemen Ulasan:** Lihat semua ulasan, hapus, filter by rating, top rated books
- **Koleksi Pribadi:** Lihat koleksi semua member, buku paling populer
- **Manajemen User:** CRUD user, reset password, lihat statistik aktivitas

---

## 🎨 Desain

Tema **Warm Literary / Bookshop Cozy** dengan:
- **Font:** Playfair Display (heading) + DM Sans (body)
- **Warna:** Coklat hangat, amber/gold, cream
- **Fitur UI:** Modal popup, animasi, responsive, badge status, star rating

---

## ❓ Troubleshooting

**Tidak bisa login admin?**
→ Jalankan ulang `setup.php` — script akan memperbarui hash password.

**Halaman error "Cannot connect to database"?**
→ Pastikan MySQL XAMPP sudah running. Cek `includes/config.php`.

**Gambar buku tidak muncul?**
→ Gambar perlu ditambahkan manual di `uploads/books/`. Saat ini menggunakan emoji placeholder 📚.

**Error "Access Denied"?**
→ Pastikan permission folder `uploads/books/` bisa ditulis (write).
