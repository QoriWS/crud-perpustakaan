<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

requirePost();
verifyCsrf();

$idPinjam = filter_input(INPUT_POST, 'id_pinjam', FILTER_VALIDATE_INT);

if (!$idPinjam) {
    setFlash('danger', 'ID peminjaman tidak valid.');
    redirect('/peminjaman/index.php');
}

try {
    $pdo->beginTransaction();

    // Ambil data transaksi dan kunci baris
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

    // Jika masih dipinjam, kembalikan stok sebelum menghapus transaksi
    if ($data['status'] === 'dipinjam') {
        $stmt = $pdo->prepare(
            "UPDATE buku
             SET stok = stok + 1
             WHERE id_buku = :id"
        );
        $stmt->execute(['id' => $data['id_buku']]);
    }

    // Hapus transaksi
    $stmt = $pdo->prepare(
        "DELETE FROM peminjaman
         WHERE id_pinjam = :id"
    );
    $stmt->execute(['id' => $idPinjam]);

    $pdo->commit();

    setFlash('success', 'Transaksi peminjaman berhasil dihapus.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    setFlash('danger', 'Transaksi gagal dihapus: ' . $e->getMessage());
}

redirect('/peminjaman/index.php');
