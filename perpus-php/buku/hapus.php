<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

requirePost();
verifyCsrf();

$id = trim($_POST['id_buku'] ?? '');

if ($id === '') {
    setFlash('danger', 'ID buku tidak valid.');
    redirect('/buku/');
}

try {
    $stmt = $pdo->prepare(
        'DELETE FROM buku WHERE id_buku = :id'
    );

    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() === 0) {
        setFlash('warning', 'Data buku tidak ditemukan.');
    } else {
        setFlash('success', 'Data buku berhasil dihapus.');
    }

} catch (PDOException $e) {
    // SQLSTATE 23000: pelanggaran constraint, termasuk foreign key
    if ($e->getCode() === '23000') {
        setFlash(
            'danger',
            'Buku tidak dapat dihapus karena sudah memiliki riwayat peminjaman.'
        );
    } else {
        error_log($e->getMessage());
        setFlash('danger', 'Terjadi kesalahan saat menghapus data buku.');
    }
}

redirect('/buku/');
