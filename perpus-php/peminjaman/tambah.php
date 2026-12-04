<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$errors = [];

$formData = [
    'id_anggota' => '',
    'id_buku' => '',
];

// Proses form peminjaman
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $idAnggota = trim($_POST['id_anggota'] ?? '');
    $idBuku = trim($_POST['id_buku'] ?? '');

    $formData = [
        'id_anggota' => $idAnggota,
        'id_buku' => $idBuku,
    ];

    if ($idAnggota === '') {
        $errors[] = 'Anggota wajib dipilih.';
    }

    if ($idBuku === '') {
        $errors[] = 'Buku wajib dipilih.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // Pastikan anggota terdaftar
            $stmt = $pdo->prepare(
                'SELECT id_anggota FROM anggota WHERE id_anggota = :id'
            );
            $stmt->execute(['id' => $idAnggota]);

            if (!$stmt->fetch()) {
                throw new RuntimeException('Anggota tidak ditemukan.');
            }

            // Kunci data buku selama transaksi berlangsung
            $stmt = $pdo->prepare(
                'SELECT stok FROM buku
                 WHERE id_buku = :id
                 FOR UPDATE'
            );
            $stmt->execute(['id' => $idBuku]);

            $buku = $stmt->fetch();

            if (!$buku) {
                throw new RuntimeException('Buku tidak ditemukan.');
            }

            if ((int) $buku['stok'] <= 0) {
                throw new RuntimeException(
                    'Stok buku habis. Silakan pilih buku lain.'
                );
            }

            // Kurangi stok buku
            $stmt = $pdo->prepare(
                'UPDATE buku
                 SET stok = stok - 1
                 WHERE id_buku = :id AND stok > 0'
            );
            $stmt->execute(['id' => $idBuku]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException(
                    'Stok buku tidak tersedia.'
                );
            }

            // Catat transaksi peminjaman
            $stmt = $pdo->prepare(
                "INSERT INTO peminjaman
                    (id_anggota, id_buku, tgl_pinjam, status)
                 VALUES
                    (:anggota, :buku, CURDATE(), 'dipinjam')"
            );

            $stmt->execute([
                'anggota' => $idAnggota,
                'buku' => $idBuku,
            ]);

            $pdo->commit();

            setFlash('success', 'Peminjaman buku berhasil dicatat.');
            redirect('/peminjaman/');

        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = $e->getMessage();

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());
            $errors[] = 'Terjadi kesalahan saat menyimpan peminjaman.';
        }
    }
}

// Ambil data anggota
$stmt = $pdo->query(
    'SELECT id_anggota, nama FROM anggota ORDER BY nama ASC'
);
$anggota = $stmt->fetchAll();

// Ambil buku yang stoknya masih tersedia
$stmt = $pdo->query(
    'SELECT id_buku, judul, pengarang, stok
     FROM buku
     WHERE stok > 0
     ORDER BY judul ASC'
);
$buku = $stmt->fetchAll();

$pageTitle = 'Tambah Peminjaman';
$currentPage = 'peminjaman';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Tambah Peminjaman</h2>
        <p class="text-muted mb-0">
            Catat transaksi peminjaman buku baru.
        </p>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST"
              action="<?= BASE_URL ?>/peminjaman/tambah.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrfToken()) ?>"
            >

            <div class="mb-3">
                <label for="id_anggota" class="form-label">
                    Anggota
                </label>

                <select name="id_anggota"
                        id="id_anggota"
                        class="form-select"
                        required>

                    <option value="">-- Pilih Anggota --</option>

                    <?php foreach ($anggota as $item): ?>
                        <option
                            value="<?= e($item['id_anggota']) ?>"
                            <?= $formData['id_anggota'] === $item['id_anggota'] ? 'selected' : '' ?>
                        >
                            <?= e($item['nama']) ?>
                            (<?= e($item['id_anggota']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="id_buku" class="form-label">
                    Buku
                </label>

                <select name="id_buku"
                        id="id_buku"
                        class="form-select"
                        required>

                    <option value="">-- Pilih Buku --</option>

                    <?php foreach ($buku as $item): ?>
                        <option
                            value="<?= e($item['id_buku']) ?>"
                            <?= $formData['id_buku'] === $item['id_buku'] ? 'selected' : '' ?>
                        >
                            <?= e($item['judul']) ?>
                            - Stok: <?= e($item['stok']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <?php if (!$buku): ?>
                    <div class="form-text text-danger">
                        Tidak ada buku yang tersedia untuk dipinjam.
                    </div>
                <?php endif; ?>
            </div>

            <div class="alert alert-info">
                <strong>Informasi:</strong>
                Masa peminjaman adalah 7 hari sejak tanggal peminjaman.
                Stok buku akan otomatis berkurang setelah transaksi berhasil.
            </div>

            <div class="d-flex gap-2">
                <button type="submit"
                        class="btn btn-primary"
                        <?= !$buku ? 'disabled' : '' ?>>
                    Simpan Peminjaman
                </button>

                <a href="<?= BASE_URL ?>/peminjaman/"
                   class="btn btn-outline-secondary">
                    Batal
                </a>
            </div>

        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
