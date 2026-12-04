<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'Sistem Informasi Perpustakaan';
$currentPage = $currentPage ?? '';

$flash = getFlash();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> | Perpustakaan</title>

    <!-- Link Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- Link CSS -->
    <link
        href="<?= BASE_URL ?>/assets/css/style.css"
        rel="stylesheet">

    <!-- Link Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark app-navbar">
        <div class="container">
            <div class="navbar-brand d-flex align-items-center gap-2">
                <img
                    src="{{ url_for('static', filename='img/icon/buku-icon.svg') }}"
                    alt="Ikon Perpustakaan"
                    width="45"
                    height="45" />

                <a href="{{ url_for('dashboard.index') }}"
                    class="text-decoration-none fw-bold text-white">
                    Perpustakaan
                </a>
            </div>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarMenu"
                aria-controls="navbarMenu"
                aria-expanded="false"
                aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarMenu">
                <ul class="navbar-nav ms-auto gap-lg-2">
                    <li class="nav-item">
                        <a
                            class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>"
                            href="<?= BASE_URL ?>/">
                            Dashboard
                        </a>
                    </li>

                    <li class="nav-item">
                        <a
                            class="nav-link <?= $currentPage === 'buku' ? 'active' : '' ?>"
                            href="<?= BASE_URL ?>/buku/">
                            Data Buku
                        </a>
                    </li>

                    <li class="nav-item">
                        <a
                            class="nav-link <?= $currentPage === 'peminjaman' ? 'active' : '' ?>"
                            href="<?= BASE_URL ?>/peminjaman/">
                            Peminjaman
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container app-main py-4">

        <?php if ($flash): ?>
            <div
                class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show"
                role="alert">
                <?= e($flash['message']) ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup"></button>
            </div>
        <?php endif; ?>