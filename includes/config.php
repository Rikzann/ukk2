<?php
// =============================================
// KONFIGURASI DATABASE
// File: includes/config.php
// =============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // sesuaikan dengan username MySQL Anda
define('DB_PASS', '');           // sesuaikan dengan password MySQL Anda
define('DB_NAME', 'MyBooks');

define('SITE_NAME', 'MyBooks');
define('BASE_URL', 'http://localhost/MyBooks/');
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/MyBooks/uploads/books/');
define('UPLOAD_URL', BASE_URL . 'uploads/books/');

// Koneksi database menggunakan MySQLi
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;padding:40px;text-align:center;">
        <h2 style="color:#e74c3c;">❌ Koneksi Database Gagal</h2>
        <p>' . $conn->connect_error . '</p>
        <p>Pastikan XAMPP MySQL sudah berjalan dan database <strong>MyBooks</strong> sudah dibuat.</p>
    </div>');
}

$conn->set_charset("utf8mb4");

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit();
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function alert($type, $message) {
    $_SESSION['alert'] = ['type' => $type, 'message' => $message];
}

function showAlert() {
    if (isset($_SESSION['alert'])) {
        $a = $_SESSION['alert'];
        $color = $a['type'] === 'success' ? '#2ecc71' : ($a['type'] === 'error' ? '#e74c3c' : '#f39c12');
        echo "<div class='alert alert-{$a['type']}' style='background:{$color}'>{$a['message']}</div>";
        unset($_SESSION['alert']);
    }
}

function formatDate($date) {
    if (!$date) return '-';
    return date('d M Y', strtotime($date));
}

function bookCover($coverFile, $judul = '', $size = 'small') {
    $height     = $size === 'large' ? '380px' : '250px';
    $fontSize   = $size === 'large' ? '5rem' : '3.5rem';
    $uploadPath = BASE_URL . 'uploads/books/' . $coverFile;
    $filePath   = $_SERVER['DOCUMENT_ROOT'] . '/MyBooks/uploads/books/' . $coverFile;
    $hasImage   = $coverFile && $coverFile !== 'default.jpg' && file_exists($filePath);

    if ($hasImage) {
        $safe = htmlspecialchars($judul);
        return "<div style='width:100%;height:{$height};overflow:hidden'>
            <img src='{$uploadPath}' alt='{$safe}'
                 style='width:100%;height:{$height};object-fit:cover;display:block'
                 onerror=\"this.outerHTML='<div style=&quot;width:100%;height:{$height};background:linear-gradient(135deg,#d4b896,#b8916d);display:flex;align-items:center;justify-content:center;font-size:{$fontSize}&quot;>📚</div>'\">
        </div>";
    }
    return "<div style='width:100%;height:{$height};background:linear-gradient(135deg,#d4b896 0%,#b8916d 50%,#8B6355 100%);display:flex;align-items:center;justify-content:center;font-size:{$fontSize}'>📚</div>";
}

function starRating($rating) {
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        $stars .= $i <= $rating ? '★' : '☆';
    }
    return $stars;
}
?>
