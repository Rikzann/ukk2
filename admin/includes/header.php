<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/MyBooks/includes/config.php';
if (!isLoggedIn() || !isAdmin()) {
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' - ' : '' ?>Admin MyBooks</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
</head>
<body>

<nav class="navbar">
    <a href="<?= BASE_URL ?>admin/" class="navbar-brand">My<span>Books</span> <small style="font-size:.7rem;color:rgba(255,255,255,.5);font-family:DM Sans">Admin</small></a>
    <ul class="navbar-nav">
        <li><a href="<?= BASE_URL ?>" target="_blank" style="color:rgba(255,255,255,.6);font-size:.82rem">🌐 Lihat Website</a></li>
        <li style="color:rgba(255,255,255,.6);font-size:.85rem">👤 <?= htmlspecialchars($_SESSION['nama']) ?></li>
        <li><a href="<?= BASE_URL ?>logout.php" class="btn-nav">Keluar</a></li>
    </ul>
</nav>

<div class="admin-layout">
<aside class="sidebar">
    <div class="sidebar-logo">
        <p>Panel Admin</p>
        <small>MyBooks Management</small>
    </div>

    <div class="sidebar-section">Menu Utama</div>
    <a href="<?= BASE_URL ?>admin/" class="<?= basename($_SERVER['PHP_SELF']) === 'index.php' && strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? 'active' : '' ?>">
        <span class="icon">📊</span> Dashboard
    </a>

    <div class="sidebar-section">Manajemen</div>
    <a href="<?= BASE_URL ?>admin/pages/buku.php" class="<?= basename($_SERVER['PHP_SELF']) === 'buku.php' ? 'active' : '' ?>">
        <span class="icon">📚</span> Buku
    </a>
    <a href="<?= BASE_URL ?>admin/pages/kategori.php" class="<?= basename($_SERVER['PHP_SELF']) === 'kategori.php' ? 'active' : '' ?>">
        <span class="icon">🏷️</span> Kategori Buku
    </a>
    <a href="<?= BASE_URL ?>admin/pages/peminjaman.php" class="<?= basename($_SERVER['PHP_SELF']) === 'peminjaman.php' ? 'active' : '' ?>">
        <span class="icon">📋</span> Peminjaman
    </a>
    <a href="<?= BASE_URL ?>admin/pages/ulasan.php" class="<?= basename($_SERVER['PHP_SELF']) === 'ulasan.php' ? 'active' : '' ?>">
        <span class="icon">⭐</span> Ulasan Buku
    </a>
    <a href="<?= BASE_URL ?>admin/pages/koleksi.php" class="<?= basename($_SERVER['PHP_SELF']) === 'koleksi.php' ? 'active' : '' ?>">
        <span class="icon">🔖</span> Koleksi Pribadi
    </a>
    <a href="<?= BASE_URL ?>admin/pages/user.php" class="<?= basename($_SERVER['PHP_SELF']) === 'user.php' ? 'active' : '' ?>">
        <span class="icon">👥</span> Pengguna
    </a>
</aside>

<main class="admin-main">
<?php showAlert(); ?>
