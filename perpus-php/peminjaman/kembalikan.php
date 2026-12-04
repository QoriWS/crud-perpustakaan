<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Pastikan request menggunakan POST
requirePost();

// Verifikasi CSRF
verifyCsrf();

$idPinjam = filter_input(INPUT_POST, 'id_pinjam', FILTER_VALIDATE_INT);

if (!$idPinjam) {
    setFlash('danger', 'ID peminjaman tidak valid.');
    redirect('/peminjaman/index.php');
}

try {
    $pdo->beginTransaction();

    // Ambil data peminjaman dan kunci baris selama transaksi
    $stmt = $pdo->prepare(
        "SELECT id_buku, status
         FROM peminjaman
         WHERE id_pinjam = :id
         FOR UPDATE"
    );
    $stmt->execute(['id' => $idPinjam]);

    $data = $stmt->fetch();

    if (!$data) {
        throw new RuntimeException('Data peminjaman tidak ditemukan.');
    }

    if ($data['status'] !== 'dipinjam') {
        throw new RuntimeException('Buku ini sudah dikembalikan sebelumnya.');
    }

    // Ubah status dan tanggal pengembalian
    $stmt = $pdo->prepare(
        "UPDATE peminjaman
         SET status = 'kembali',
             tgl_kembali = CURDATE()
         WHERE id_pinjam = :id"
    );
    $stmt->execute(['id' => $idPinjam]);

    // Tambahkan stok buku
    $stmt = $pdo->prepare(
        "UPDATE buku
         SET stok = stok + 1
         WHERE id_buku = :id"
    );
    $stmt->execute(['id' => $data['id_buku']]);

    $pdo->commit();

    setFlash('success', 'Buku berhasil dikembalikan.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    setFlash('danger', 'Pengembalian buku gagal: ' . $e->getMessage());
}

redirect('/peminjaman/index.php');
