<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/MyBooks/includes/config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' - ' : '' ?>MyBooks</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
</head>
<body>

<nav class="navbar">
    <a href="<?= BASE_URL ?>" class="navbar-brand">My<span>Books</span></a>
    <ul class="navbar-nav">
        <li><a href="<?= BASE_URL ?>">Beranda</a></li>
        <li><a href="<?= BASE_URL ?>customer/pages/katalog.php">Katalog</a></li>
        <?php if (isLoggedIn()): ?>
            <li><a href="<?= BASE_URL ?>customer/pages/koleksi.php">Koleksi Saya</a></li>
            <li><a href="<?= BASE_URL ?>customer/pages/peminjaman.php">Peminjaman</a></li>
            <li><a href="<?= BASE_URL ?>customer/pages/profil.php">👤 <?= htmlspecialchars($_SESSION['nama']) ?></a></li>
            <li><a href="<?= BASE_URL ?>logout.php" class="btn-nav">Keluar</a></li>
        <?php else: ?>
            <li><a href="<?= BASE_URL ?>login.php">Masuk</a></li>
            <li><a href="<?= BASE_URL ?>register.php" class="btn-nav">Daftar</a></li>
        <?php endif; ?>
    </ul>
</nav>
