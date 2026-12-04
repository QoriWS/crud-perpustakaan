<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Filter berdasarkan status peminjaman
$status = $_GET['status'] ?? '';

if (!in_array($status, ['', 'dipinjam', 'kembali'], true)) {
    $status = '';
}

// Query daftar peminjaman
$sql = "
    SELECT
        p.id_pinjam,
        p.tgl_pinjam,
        p.tgl_kembali,
        p.status,
        a.nama AS nama_anggota,
        b.judul AS judul_buku,
        CASE
            WHEN p.status = 'dipinjam'
                AND DATEDIFF(CURDATE(), p.tgl_pinjam) > 7
            THEN DATEDIFF(CURDATE(), p.tgl_pinjam) - 7
            ELSE 0
        END AS hari_terlambat
    FROM peminjaman p
    INNER JOIN anggota a
        ON p.id_anggota = a.id_anggota
    INNER JOIN buku b
        ON p.id_buku = b.id_buku
";

$params = [];

if ($status !== '') {
    $sql .= " WHERE p.status = :status";
    $params['status'] = $status;
}

$sql .= " ORDER BY p.id_pinjam DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$peminjaman = $stmt->fetchAll();

$pageTitle = 'Data Peminjaman';
$currentPage = 'peminjaman';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Data Peminjaman</h2>
        <p class="text-muted mb-0">
            Kelola transaksi peminjaman dan pengembalian buku.
        </p>
    </div>

    <a href="<?= BASE_URL ?>/peminjaman/tambah.php"
        class="btn btn-primary">
        + Tambah Peminjaman
    </a>
</div>

<!-- Filter status -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="status" class="form-label">
                    Filter Status
                </label>

                <select name="status" id="status" class="form-select">
                    <option value="">Semua Status</option>

                    <option value="dipinjam"
                        <?= $status === 'dipinjam' ? 'selected' : '' ?>>
                        Dipinjam
                    </option>

                    <option value="kembali"
                        <?= $status === 'kembali' ? 'selected' : '' ?>>
                        Kembali
                    </option>
                </select>
            </div>

            <div class="col-md-auto">
                <button type="submit" class="btn btn-primary">
                    Terapkan
                </button>

                <a href="<?= BASE_URL ?>/peminjaman/"
                    class="btn btn-outline-secondary">
                    Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tabel peminjaman -->
<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Daftar Transaksi</h5>

            <span class="text-muted">
                Total: <?= count($peminjaman) ?> transaksi
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>ID Pinjam</th>
                        <th>Nama Anggota</th>
                        <th>Judul Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th>Batas Pengembalian</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!$peminjaman): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                Belum ada data peminjaman.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($peminjaman as $index => $item): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= e($item['id_pinjam']) ?>
                                </td>

                                <td>
                                    <?= e($item['nama_anggota']) ?>
                                </td>

                                <td>
                                    <?= e($item['judul_buku']) ?>
                                </td>

                                <td>
                                    <?= date('d-m-Y', strtotime($item['tgl_pinjam'] . ' +7 days')) ?>
                                </td>

                                <td>
                                    <?= $item['tgl_kembali'] ? date('d-m-Y', strtotime($item['tgl_pinjam'])) : '-' ?>
                                </td>

                                <td>
                                    <?php if ($item['status'] === 'kembali'): ?>
                                        <span class="badge bg-success">
                                            Kembali
                                        </span>
                                    <?php elseif ($item['hari_terlambat']): ?>
                                        <span class="badge bg-danger">
                                            Terlambat <?= e($item['hari_terlambat']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">
                                            Dipinjam
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="d-flex gap-1">
                                        <?php if ($item['status'] === 'dipinjam'): ?>
                                            <form
                                                action="<?= BASE_URL ?>/peminjaman/kembalikan.php"
                                                method="POST"
                                                onsubmit="return confirm('Yakin ingin mengembalikan buku ini?')">
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e(csrfToken()) ?>">

                                                <input
                                                    type="hidden"
                                                    name="id_pinjam"
                                                    value="<?= e($item['id_pinjam']) ?>">

                                                <button type="submit"
                                                    class="btn btn-sm btn-success">
                                                    Kembalikan
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <form
                                            action="<?= BASE_URL ?>/peminjaman/hapus.php"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus transaksi ini?')">
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(csrfToken()) ?>">

                                            <input
                                                type="hidden"
                                                name="id_pinjam"
                                                value="<?= e($item['id_pinjam']) ?>">

                                            <button type="submit"
                                                class="btn btn-sm btn-outline-danger">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-trash" viewBox="0 0 16 16">
                                                    <path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0z" />
                                                    <path d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4zM2.5 3h11V2h-11z" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>