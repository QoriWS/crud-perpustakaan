<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Data Buku';
$currentPage = 'buku';

// Ambil kata kunci pencarian
$keyword = trim($_GET['q'] ?? '');

// Query data buku
$sql = "
    SELECT
        b.id_buku,
        b.judul,
        b.pengarang,
        b.penerbit,
        b.tahun_terbit,
        b.stok
    FROM buku b
";

$params = [];

if ($keyword !== '') {
    $sql .= "
        WHERE judul LIKE :keyword_judul
        OR b.pengarang LIKE :keyword_pengarang
    ";

    $params['keyword_judul'] = '%' . $keyword . '%';
    $params['keyword_pengarang'] = '%' . $keyword . '%';
}

$sql .= " ORDER BY b.id_buku ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$buku = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';

?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Data Buku</h3>
        <p class="text-muted mb-0">
            Kelola koleksi buku perpustakaan.
        </p>
    </div>
</div>

<div class="card">
    <div class="card-body">

        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-5">
                <input
                    type="text"
                    name="q"
                    class="form-control"
                    placeholder="Cari judul atau pengarang..."
                    autocomplete="off"
                    value="<?= e($keyword) ?>">
            </div>

            <div class="col-auto">
                <button type="submit" class="btn btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-search" viewBox="0 0 16 16">
                        <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0" />
                    </svg>
                    Cari
                </button>

                <a href="<?= BASE_URL ?>/buku/" class="btn btn-outline-secondary">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-x-lg" viewBox="0 0 16 16">
                        <path d="M2.146 2.854a.5.5 0 1 1 .708-.708L8 7.293l5.146-5.147a.5.5 0 0 1 .708.708L8.707 8l5.147 5.146a.5.5 0 0 1-.708.708L8 8.707l-5.146 5.147a.5.5 0 0 1-.708-.708L7.293 8z" />
                    </svg>
                </a>
            </div>

            <div class="col-auto ms-auto">
                <a href="<?= BASE_URL ?>/buku/tambah.php" class="btn btn-primary">
                    + Tambah Buku
                </a>
            </div>
        </form>


        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>ID Buku</th>
                        <th>Judul</th>
                        <th>Pengarang</th>
                        <th>Penerbit</th>
                        <th>Tahun</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($buku)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                Data buku tidak ditemukan.
                            </td>
                        </tr>
                    <?php else: ?>

                        <?php foreach ($buku as $index => $item): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= e($item['id_buku']) ?></td>
                                <td><?= e($item['judul']) ?></td>
                                <td><?= e($item['pengarang']) ?></td>
                                <td><?= e($item['penerbit'] ?? '-') ?></td>
                                <td><?= e($item['tahun_terbit'] ?? '-') ?></td>
                                <td><?= e($item['stok']) ?></td>

                                <td>
                                    <div class="d-flex gap-1">
                                        <a
                                            href="<?= BASE_URL ?>/buku/edit.php?id=<?= urlencode($item['id_buku']) ?>"
                                            class="btn btn-sm btn-warning">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-pencil-square" viewBox="0 0 16 16">
                                                <path d="M15.502 1.94a.5.5 0 0 1 0 .706L14.459 3.69l-2-2L13.502.646a.5.5 0 0 1 .707 0l1.293 1.293zm-1.75 2.456-2-2L4.939 9.21a.5.5 0 0 0-.121.196l-.805 2.414a.25.25 0 0 0 .316.316l2.414-.805a.5.5 0 0 0 .196-.12l6.813-6.814z" />
                                                <path fill-rule="evenodd" d="M1 13.5A1.5 1.5 0 0 0 2.5 15h11a1.5 1.5 0 0 0 1.5-1.5v-6a.5.5 0 0 0-1 0v6a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-11a.5.5 0 0 1 .5-.5H9a.5.5 0 0 0 0-1H2.5A1.5 1.5 0 0 0 1 2.5z" />
                                            </svg>
                                        </a>

                                        <form
                                            action="<?= BASE_URL ?>/buku/hapus.php"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus buku ini?')">
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(csrfToken()) ?>">

                                            <input
                                                type="hidden"
                                                name="id_buku"
                                                value="<?= e($item['id_buku']) ?>">

                                            <button
                                                type="submit"
                                                method="POST"
                                                class="btn btn-sm btn-danger">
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

        <small class="text-muted">
            Total buku ditemukan: <?= count($buku) ?>
        </small>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>