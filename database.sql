-- =============================================
-- DATABASE: MyBooks
-- =============================================

CREATE DATABASE IF NOT EXISTS MyBooks CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE MyBooks;

-- Tabel user
CREATE TABLE IF NOT EXISTS user (
    UserID INT(11) AUTO_INCREMENT PRIMARY KEY,
    Username VARCHAR(255) NOT NULL UNIQUE,
    Password VARCHAR(255) NOT NULL,
    Email VARCHAR(255) NOT NULL UNIQUE,
    NamaLengkap VARCHAR(255),
    Alamat TEXT,
    Role ENUM('admin','customer') DEFAULT 'customer',
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel kategoribuku
CREATE TABLE IF NOT EXISTS kategoribuku (
    KategoriID INT(11) AUTO_INCREMENT PRIMARY KEY,
    NamaKategori VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- Tabel buku
CREATE TABLE IF NOT EXISTS buku (
    BukuID INT(11) AUTO_INCREMENT PRIMARY KEY,
    Judul VARCHAR(255) NOT NULL,
    Penulis VARCHAR(255) NOT NULL,
    Penerbit VARCHAR(255),
    TahunTerbit INT(11),
    Deskripsi TEXT,
    Stok INT(11) DEFAULT 0,
    CoverBuku VARCHAR(255) DEFAULT 'default.jpg',
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel kategoribuku_relasi (pivot buku <-> kategori)
CREATE TABLE IF NOT EXISTS kategoribuku_relasi (
    KategoriBukuID INT(11) AUTO_INCREMENT PRIMARY KEY,
    BukuID INT(11) NOT NULL,
    KategoriID INT(11) NOT NULL,
    FOREIGN KEY (BukuID) REFERENCES buku(BukuID) ON DELETE CASCADE,
    FOREIGN KEY (KategoriID) REFERENCES kategoribuku(KategoriID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabel peminjaman
CREATE TABLE IF NOT EXISTS peminjaman (
    PeminjamanID INT(11) AUTO_INCREMENT PRIMARY KEY,
    UserID INT(11) NOT NULL,
    BukuID INT(11) NOT NULL,
    TanggalPeminjaman DATE NOT NULL,
    TanggalPengembalian DATE,
    StatusPeminjaman VARCHAR(50) DEFAULT 'Dipinjam',
    FOREIGN KEY (UserID) REFERENCES user(UserID) ON DELETE CASCADE,
    FOREIGN KEY (BukuID) REFERENCES buku(BukuID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabel ulasanbuku
CREATE TABLE IF NOT EXISTS ulasanbuku (
    UlasanID INT(11) AUTO_INCREMENT PRIMARY KEY,
    UserID INT(11) NOT NULL,
    BukuID INT(11) NOT NULL,
    Ulasan TEXT,
    Rating INT(11) CHECK (Rating BETWEEN 1 AND 5),
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (UserID) REFERENCES user(UserID) ON DELETE CASCADE,
    FOREIGN KEY (BukuID) REFERENCES buku(BukuID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabel koleksipribadi
CREATE TABLE IF NOT EXISTS koleksipribadi (
    KoleksiID INT(11) AUTO_INCREMENT PRIMARY KEY,
    UserID INT(11) NOT NULL,
    BukuID INT(11) NOT NULL,
    TanggalDitambah TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (UserID) REFERENCES user(UserID) ON DELETE CASCADE,
    FOREIGN KEY (BukuID) REFERENCES buku(BukuID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- DATA AWAL
-- =============================================

-- Admin default: zanadmin@gmail.com / 2007
INSERT INTO user (Username, Password, Email, NamaLengkap, Role) VALUES
('zanadmin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'zanadmin@gmail.com', 'Zan Administrator', 'admin');

-- Password hash untuk '2007' dibuat dengan password_hash('2007', PASSWORD_BCRYPT)
-- Tapi kita akan update dengan hash yang benar via PHP atau gunakan md5 sementara:
UPDATE user SET Password = '$2y$10$LqKKfBjM7rJwlpSHO4SILO0LGnl9ZBq7A1UoqD/wEMoTENiZFCzXu' WHERE Email = 'zanadmin@gmail.com';

-- Kategori buku
INSERT INTO kategoribuku (NamaKategori) VALUES
('Fiksi'),
('Non-Fiksi'),
('Sains & Teknologi'),
('Sejarah'),
('Biografi'),
('Pengembangan Diri'),
('Novel'),
('Komik & Manga');

-- Buku contoh
INSERT INTO buku (Judul, Penulis, Penerbit, TahunTerbit, Deskripsi, Stok, CoverBuku) VALUES
('Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, 'Novel tentang perjuangan anak-anak Belitung dalam menggapai mimpi.', 10, 'default.jpg'),
('Bumi Manusia', 'Pramoedya Ananta Toer', 'Hasta Mitra', 1980, 'Kisah Minke, pemuda Jawa terpelajar di masa kolonial Belanda.', 8, 'default.jpg'),
('Sapiens', 'Yuval Noah Harari', 'KPG', 2014, 'Sejarah singkat umat manusia dari zaman purba hingga modern.', 5, 'default.jpg'),
('Atomic Habits', 'James Clear', 'Gramedia', 2018, 'Cara membangun kebiasaan kecil yang memberikan hasil luar biasa.', 12, 'default.jpg'),
('Dilan 1990', 'Pidi Baiq', 'Pastel Books', 2014, 'Kisah cinta remaja di Bandung tahun 1990.', 7, 'default.jpg');

-- Relasi buku-kategori
INSERT INTO kategoribuku_relasi (BukuID, KategoriID) VALUES
(1, 7), (1, 1),
(2, 7), (2, 4),
(3, 4), (3, 2),
(4, 6), (4, 2),
(5, 7), (5, 1);
