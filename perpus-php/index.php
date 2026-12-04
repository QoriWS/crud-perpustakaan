<?php

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

require_once __DIR__ . '/config/config.php';

// Ringkasan buku
$stmt = $pdo->query("
    SELECT
        COUNT(*) AS total_buku,
        COALESCE(SUM(stok), 0) AS total_stok
    FROM buku
");
$statistikBuku = $stmt->fetch();

// Ringkasan anggota
$stmt = $pdo->query("
    SELECT COUNT(*) AS total_anggota
    FROM anggota
");
$totalAnggota = $stmt->fetch()['total_anggota'];

// Ringkasan peminjaman
$stmt = $pdo->query("
    SELECT
        COUNT(CASE WHEN status = 'dipinjam' THEN 1 END) AS sedang_dipinjam,
        COUNT(
            CASE
                WHEN status = 'dipinjam'
                AND DATEDIFF(CURDATE(), tgl_pinjam) > 7
                THEN 1
            END
        ) AS terlambat
    FROM peminjaman
");
$statistikPinjam = $stmt->fetch();

// Lima transaksi terbaru
$stmt = $pdo->query("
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
            THEN 1
            ELSE 0
        END AS terlambat
    FROM peminjaman p
    INNER JOIN anggota a ON p.id_anggota = a.id_anggota
    INNER JOIN buku b ON p.id_buku = b.id_buku
    ORDER BY p.id_pinjam DESC
    LIMIT 5
");
$transaksiTerbaru = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';

?>

<!-- Judul Dashboard -->
<div class="mb-4">
    <h3 class="fw-bold mb-1">Dashboard</h3>
    <p class="text-muted mb-0">
        Ringkasan informasi dan aktivitas perpustakaan.
    </p>
</div>

<!-- Statistik -->
<div class="row g-3 mb-4">

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-muted mb-2">Total Buku</p>
                <h3 class="fw-bold mb-1">
                    <?= number_format($statistikBuku['total_buku']) ?>
                </h3>
                <small class="text-muted">Buku terdaftar</small>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-muted mb-2">Stok Tersedia</p>
                <h3 class="fw-bold mb-1">
                    <?= number_format($statistikBuku['total_stok']) ?>
                </h3>
                <small class="text-muted">Total eksemplar tersedia</small>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-muted mb-2">Sedang Dipinjam</p>
                <h3 class="fw-bold mb-1">
                    <?= number_format($statistikPinjam['sedang_dipinjam']) ?>
                </h3>
                <small class="text-muted">Transaksi aktif</small>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-muted mb-2">Terlambat</p>
                <h3 class="fw-bold mb-1 text-danger">
                    <?= number_format($statistikPinjam['terlambat']) ?>
                </h3>
                <small class="text-muted">Melewati batas 7 hari</small>
            </div>
        </div>
    </div>

</div>

<!-- Akses Cepat -->
<div class="row g-3 mb-4">

    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title fw-semibold">Data Buku</h5>
                <p class="card-text text-muted">
                    Tambahkan atau kelola koleksi buku perpustakaan.
                </p>

                <a href="<?= BASE_URL ?>/buku/"
                    class="btn btn-primary">
                    Kelola Buku
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title fw-semibold">Peminjaman</h5>
                <p class="card-text text-muted">
                    Kelola transaksi peminjaman dan pengembalian buku.
                </p>

                <a href="<?= BASE_URL ?>/peminjaman/"
                    class="btn btn-primary">
                    Kelola Peminjaman
                </a>
            </div>
        </div>
    </div>

</div>

<!-- Transaksi Terbaru -->
<div class="card mb-4">
    <div class="card-body">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="card-title fw-semibold mb-1">
                    Transaksi Terbaru
                </h5>
                <small class="text-muted">
                    Lima transaksi peminjaman terakhir.
                </small>
            </div>

            <a href="<?= BASE_URL ?>/peminjaman/"
                class="btn btn-sm btn-outline-primary">
                Lihat Semua
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Anggota</th>
                        <th>Judul Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($transaksiTerbaru)): ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                Belum ada transaksi peminjaman.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transaksiTerbaru as $item): ?>
                            <tr>
                                <td><?= e($item['nama_anggota']) ?></td>
                                <td><?= e($item['judul_buku']) ?></td>
                                <td>
                                    <?= date('d-m-Y', strtotime($item['tgl_pinjam'])) ?>
                                </td>
                                <td>
                                    <?php if ($item['status'] === 'kembali'): ?>
                                        <span class="badge text-bg-success">
                                            Kembali
                                        </span>
                                    <?php elseif ($item['terlambat']): ?>
                                        <span class="badge text-bg-danger">
                                            Terlambat
                                        </span>
                                    <?php else: ?>
                                        <span class="badge text-bg-warning">
                                            Dipinjam
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>



<?php require_once __DIR__ . '/includes/footer.php'; ?>