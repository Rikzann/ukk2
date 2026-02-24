<?php
// =============================================
// MyBooks - Setup Script
// Jalankan sekali: http://localhost/MyBooks/setup.php
// =============================================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Setup MyBooks</title>
    <style>
        body { font-family: sans-serif; background: #2C1810; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .box { background: #fff; padding: 2.5rem; border-radius: 16px; max-width: 600px; width: 100%; box-shadow: 0 20px 60px rgba(0,0,0,.3); }
        h1 { color: #2C1810; font-size: 1.8rem; margin-bottom: .5rem; }
        h2 { color: #5C3D2E; font-size: 1.1rem; margin: 1.5rem 0 .5rem; }
        .step { border-left: 4px solid #D4870B; padding: .75rem 1rem; margin-bottom: 1rem; background: #FFF9F0; border-radius: 0 8px 8px 0; }
        .ok { color: #2ecc71; font-weight: 700; }
        .err { color: #e74c3c; font-weight: 700; }
        code { background: #f0f0f0; padding: .2rem .5rem; border-radius: 4px; font-size: .9rem; }
        .btn { display: inline-block; padding: .75rem 1.5rem; background: #D4870B; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600; margin-top: 1rem; }
    </style>
</head>
<body>
<div class="box">
    <h1>📚 Setup MyBooks</h1>
    <p style="color:#8B6355">Instalasi database dan data awal</p>

    <?php
    $host = 'localhost';
    $user = 'root';
    $pass = '';
    $dbname = 'MyBooks';

    // Connect
    $conn = new mysqli($host, $user, $pass);
    if ($conn->connect_error) {
        echo "<div class='step'><span class='err'>✗ Gagal koneksi MySQL:</span> " . $conn->connect_error . "</div>";
        echo "<p>Pastikan XAMPP MySQL sudah berjalan!</p>";
        die('</div></body></html>');
    }
    echo "<div class='step'><span class='ok'>✓ Koneksi MySQL berhasil</span></div>";

    // Create DB
    $conn->query("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db($dbname);
    echo "<div class='step'><span class='ok'>✓ Database '$dbname' siap</span></div>";

    // Create tables
    $tables = [
        "CREATE TABLE IF NOT EXISTS user (
            UserID INT(11) AUTO_INCREMENT PRIMARY KEY,
            Username VARCHAR(255) NOT NULL UNIQUE,
            Password VARCHAR(255) NOT NULL,
            Email VARCHAR(255) NOT NULL UNIQUE,
            NamaLengkap VARCHAR(255),
            Alamat TEXT,
            Role ENUM('admin','customer') DEFAULT 'customer',
            CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS kategoribuku (
            KategoriID INT(11) AUTO_INCREMENT PRIMARY KEY,
            NamaKategori VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS buku (
            BukuID INT(11) AUTO_INCREMENT PRIMARY KEY,
            Judul VARCHAR(255) NOT NULL,
            Penulis VARCHAR(255) NOT NULL,
            Penerbit VARCHAR(255),
            TahunTerbit INT(11),
            Deskripsi TEXT,
            Stok INT(11) DEFAULT 0,
            CoverBuku VARCHAR(255) DEFAULT 'default.jpg',
            CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS kategoribuku_relasi (
            KategoriBukuID INT(11) AUTO_INCREMENT PRIMARY KEY,
            BukuID INT(11) NOT NULL,
            KategoriID INT(11) NOT NULL,
            FOREIGN KEY (BukuID) REFERENCES buku(BukuID) ON DELETE CASCADE,
            FOREIGN KEY (KategoriID) REFERENCES kategoribuku(KategoriID) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS peminjaman (
            PeminjamanID INT(11) AUTO_INCREMENT PRIMARY KEY,
            UserID INT(11) NOT NULL,
            BukuID INT(11) NOT NULL,
            TanggalPeminjaman DATE NOT NULL,
            TanggalPengembalian DATE,
            StatusPeminjaman VARCHAR(50) DEFAULT 'Dipinjam',
            FOREIGN KEY (UserID) REFERENCES user(UserID) ON DELETE CASCADE,
            FOREIGN KEY (BukuID) REFERENCES buku(BukuID) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS ulasanbuku (
            UlasanID INT(11) AUTO_INCREMENT PRIMARY KEY,
            UserID INT(11) NOT NULL,
            BukuID INT(11) NOT NULL,
            Ulasan TEXT,
            Rating INT(11),
            CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (UserID) REFERENCES user(UserID) ON DELETE CASCADE,
            FOREIGN KEY (BukuID) REFERENCES buku(BukuID) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS koleksipribadi (
            KoleksiID INT(11) AUTO_INCREMENT PRIMARY KEY,
            UserID INT(11) NOT NULL,
            BukuID INT(11) NOT NULL,
            TanggalDitambah TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (UserID) REFERENCES user(UserID) ON DELETE CASCADE,
            FOREIGN KEY (BukuID) REFERENCES buku(BukuID) ON DELETE CASCADE
        ) ENGINE=InnoDB",
    ];

    foreach ($tables as $sql) {
        if ($conn->query($sql)) {
            echo "<div class='step'><span class='ok'>✓ Tabel berhasil dibuat</span></div>";
        } else {
            echo "<div class='step'><span class='err'>✗ Error: " . $conn->error . "</span></div>";
        }
    }

    // Insert admin
    $admin_email = 'zanadmin@gmail.com';
    $admin_pw    = '2007';
    $admin_hash  = password_hash($admin_pw, PASSWORD_BCRYPT);
    $chk = $conn->query("SELECT UserID FROM user WHERE Email='$admin_email'");
    if ($chk->num_rows === 0) {
        $st = $conn->prepare("INSERT INTO user (Username, Password, Email, NamaLengkap, Role) VALUES ('zanadmin', ?, ?, 'Zan Administrator', 'admin')");
        $st->bind_param("ss", $admin_hash, $admin_email);
        $st->execute();
        echo "<div class='step'><span class='ok'>✓ Akun admin dibuat:</span> zanadmin@gmail.com / 2007</div>";
    } else {
        // Update hash agar sesuai
        $st = $conn->prepare("UPDATE user SET Password=? WHERE Email=?");
        $st->bind_param("ss", $admin_hash, $admin_email);
        $st->execute();
        echo "<div class='step'><span class='ok'>✓ Akun admin sudah ada (password diperbarui)</span></div>";
    }

    // Insert kategori
    $kategori = ['Fiksi','Non-Fiksi','Sains & Teknologi','Sejarah','Biografi','Pengembangan Diri','Novel','Komik & Manga'];
    $kat_count = $conn->query("SELECT COUNT(*) as c FROM kategoribuku")->fetch_assoc()['c'];
    if ($kat_count == 0) {
        foreach ($kategori as $k) {
            $st = $conn->prepare("INSERT INTO kategoribuku (NamaKategori) VALUES (?)");
            $st->bind_param("s", $k);
            $st->execute();
        }
        echo "<div class='step'><span class='ok'>✓ " . count($kategori) . " kategori buku ditambahkan</span></div>";
    } else {
        echo "<div class='step'><span class='ok'>✓ Kategori sudah ada</span></div>";
    }

    // Insert sample books
    $buku_count = $conn->query("SELECT COUNT(*) as c FROM buku")->fetch_assoc()['c'];
    if ($buku_count == 0) {
        $books = [
            ['Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, 'Novel tentang perjuangan anak-anak Belitung dalam menggapai mimpi di tengah keterbatasan.', 10, [7, 1]],
            ['Bumi Manusia', 'Pramoedya Ananta Toer', 'Hasta Mitra', 1980, 'Kisah Minke, pemuda Jawa terpelajar di masa kolonial Belanda. Karya monumental sastra Indonesia.', 8, [7, 4]],
            ['Sapiens: Sejarah Ringkas Umat Manusia', 'Yuval Noah Harari', 'KPG', 2014, 'Sejarah singkat umat manusia dari zaman purba hingga revolusi ilmiah dan era modern.', 5, [4, 2]],
            ['Atomic Habits', 'James Clear', 'Gramedia', 2018, 'Panduan praktis untuk membangun kebiasaan kecil yang memberikan dampak besar dalam kehidupan.', 12, [6, 2]],
            ['Dilan 1990', 'Pidi Baiq', 'Pastel Books', 2014, 'Kisah cinta remaja di Bandung tahun 1990 yang manis dan penuh kenangan.', 7, [7, 1]],
            ['Sejarah Indonesia Modern', 'M.C. Ricklefs', 'Serambi', 2007, 'Kajian mendalam tentang sejarah Indonesia dari masa kolonial hingga reformasi.', 6, [4]],
            ['Harry Potter dan Batu Bertuah', 'J.K. Rowling', 'Gramedia', 1997, 'Petualangan Harry Potter di dunia sihir Hogwarts yang penuh misteri dan keajaiban.', 15, [1, 7]],
            ['The Alchemist', 'Paulo Coelho', 'Gramedia', 1988, 'Novel inspiratif tentang seorang gembala muda yang mengejar mimpinya melintasi padang pasir.', 9, [1, 6]],
        ];
        foreach ($books as $idx => $b) {
            $st = $conn->prepare("INSERT INTO buku (Judul, Penulis, Penerbit, TahunTerbit, Deskripsi, Stok) VALUES (?,?,?,?,?,?)");
            $st->bind_param("sssisi", $b[0], $b[1], $b[2], $b[3], $b[4], $b[5]);
            $st->execute();
            $bid = $conn->insert_id;
            foreach ($b[6] as $kid) {
                $conn->query("INSERT INTO kategoribuku_relasi (BukuID, KategoriID) VALUES ($bid, $kid)");
            }
        }
        echo "<div class='step'><span class='ok'>✓ " . count($books) . " buku contoh ditambahkan</span></div>";
    } else {
        echo "<div class='step'><span class='ok'>✓ Buku contoh sudah ada</span></div>";
    }

    echo "<h2 style='color:#2ecc71'>✅ Setup Selesai!</h2>";
    echo "<p>Website MyBooks siap digunakan.</p>";
    echo "<p><strong>Login Admin:</strong><br>Email: <code>zanadmin@gmail.com</code><br>Password: <code>2007</code></p>";
    echo "<div style='display:flex;gap:1rem;flex-wrap:wrap;margin-top:1rem'>
        <a href='index.php' class='btn'>🌐 Ke Website</a>
        <a href='admin/' class='btn' style='background:#5C3D2E'>⚙️ Ke Admin</a>
    </div>";
    echo "<p style='color:#e74c3c;margin-top:1.5rem;font-size:.85rem'>⚠️ <strong>Penting:</strong> Hapus file <code>setup.php</code> setelah instalasi selesai!</p>";
    ?>
</div>
</body>
</html>
