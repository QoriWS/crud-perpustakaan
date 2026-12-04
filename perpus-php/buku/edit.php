<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Ambil ID buku dari URL
$id = trim($_GET['id'] ?? '');

if ($id === '') {
    setFlash('danger', 'ID buku tidak ditemukan.');
    redirect('/buku/');
}

// Ambil data buku berdasarkan ID
$stmt = $pdo->prepare(
    'SELECT * FROM buku WHERE id_buku = :id'
);
$stmt->execute(['id' => $id]);

$buku = $stmt->fetch();

if (!$buku) {
    setFlash('danger', 'Data buku tidak ditemukan.');
    redirect('/buku/');
}

// Data awal form
$formData = $buku;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $judul = trim($_POST['judul'] ?? '');
    $pengarang = trim($_POST['pengarang'] ?? '');
    $penerbit = trim($_POST['penerbit'] ?? '');
    $tahun = trim($_POST['tahun_terbit'] ?? '');
    $stok = trim($_POST['stok'] ?? '');

    $formData = [
        'id_buku' => $id,
        'judul' => $judul,
        'pengarang' => $pengarang,
        'penerbit' => $penerbit,
        'tahun_terbit' => $tahun,
        'stok' => $stok,
    ];

    // Validasi
    if ($judul === '') {
        $errors[] = 'Judul buku wajib diisi.';
    }

    if ($pengarang === '') {
        $errors[] = 'Nama pengarang wajib diisi.';
    }

    if ($penerbit === '') {
        $errors[] = 'Nama penerbit wajib diisi.';
    }

    if (
        filter_var($tahun, FILTER_VALIDATE_INT) === false ||
        (int) $tahun < 1000 ||
        (int) $tahun > 9999
    ) {
        $errors[] = 'Tahun terbit harus berupa angka antara 1000–9999.';
    }

    if (
        filter_var($stok, FILTER_VALIDATE_INT) === false ||
        (int) $stok < 0
    ) {
        $errors[] = 'Stok harus berupa bilangan bulat minimal 0.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE buku
                 SET judul = :judul,
                     pengarang = :pengarang,
                     penerbit = :penerbit,
                     tahun_terbit = :tahun,
                     stok = :stok
                 WHERE id_buku = :id'
            );

            $stmt->execute([
                'judul' => $judul,
                'pengarang' => $pengarang,
                'penerbit' => $penerbit,
                'tahun' => (int) $tahun,
                'stok' => (int) $stok,
                'id' => $id,
            ]);

            setFlash('success', 'Data buku berhasil diperbarui.');
            redirect('/buku/');

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Terjadi kesalahan saat memperbarui data buku.';
        }
    }
}

$pageTitle = 'Edit Buku';
$currentPage = 'buku';

$formAction = BASE_URL . '/buku/edit.php?id=' . urlencode($id);
$submitLabel = 'Simpan Perubahan';
$isEdit = true;

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Edit Buku</h2>
        <p class="text-muted mb-0">Perbarui informasi buku.</p>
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

<?php require __DIR__ . '/_form.php'; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
