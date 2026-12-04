<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Tambah Buku';
$currentPage = 'buku';

$errors = [];

$formData = [
    'id_buku' => '',
    'judul' => '',
    'pengarang' => '',
    'penerbit' => '',
    'tahun_terbit' => '',
    'stok' => '0',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf();

    // Ambil dan bersihkan input
    foreach ($formData as $key => $value) {
        $input = $_POST[$key] ?? '';

        $formData[$key] = is_string($input)
            ? trim($input)
            : '';
    }

    $formData['id_buku'] = strtoupper($formData['id_buku']);

    // Validasi ID buku
    if (!preg_match('/^B\d{3}$/', $formData['id_buku'])) {
        $errors[] = 'ID buku harus menggunakan format B001.';
    }

    // Validasi judul
    if ($formData['judul'] === '') {
        $errors[] = 'Judul buku wajib diisi.';
    } elseif (mb_strlen($formData['judul']) > 100) {
        $errors[] = 'Judul buku maksimal 100 karakter.';
    }

    // Validasi pengarang
    if ($formData['pengarang'] === '') {
        $errors[] = 'Pengarang wajib diisi.';
    } elseif (mb_strlen($formData['pengarang']) > 50) {
        $errors[] = 'Nama pengarang maksimal 50 karakter.';
    }

    // Validasi penerbit
    if (mb_strlen($formData['penerbit']) > 50) {
        $errors[] = 'Nama penerbit maksimal 50 karakter.';
    }

    // Validasi tahun terbit
    $tahunTerbit = null;

    if ($formData['tahun_terbit'] !== '') {
        $tahunTerbit = filter_var(
            $formData['tahun_terbit'],
            FILTER_VALIDATE_INT
        );

        if (
            $tahunTerbit === false ||
            $tahunTerbit < 1000 ||
            $tahunTerbit > 9999
        ) {
            $errors[] = 'Tahun terbit harus berupa angka antara 1000–9999.';
        }
    }

    // Validasi stok
    $stok = filter_var(
        $formData['stok'],
        FILTER_VALIDATE_INT
    );

    if ($stok === false || $stok < 0) {
        $errors[] = 'Stok harus berupa bilangan bulat minimal 0.';
    }

    // Simpan data jika tidak ada kesalahan
    if (empty($errors)) {

        try {
            $sql = "
                INSERT INTO buku (
                    id_buku,
                    judul,
                    pengarang,
                    penerbit,
                    tahun_terbit,
                    stok
                )
                VALUES (
                    :id_buku,
                    :judul,
                    :pengarang,
                    :penerbit,
                    :tahun_terbit,
                    :stok
                )
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'id_buku' => $formData['id_buku'],
                'judul' => $formData['judul'],
                'pengarang' => $formData['pengarang'],
                'penerbit' => $formData['penerbit'] !== ''
                    ? $formData['penerbit']
                    : null,
                'tahun_terbit' => $tahunTerbit,
                'stok' => $stok,
            ]);

            setFlash('success', 'Buku berhasil ditambahkan.');

            redirect('/buku/');

        } catch (PDOException $e) {

            error_log($e->getMessage());

            if ($e->getCode() === '23000') {
                $errors[] = 'ID buku sudah digunakan. Gunakan ID yang berbeda.';
            } else {
                $errors[] = 'Terjadi kesalahan saat menyimpan data buku.';
            }
        }
    }
}

$formAction = BASE_URL . '/buku/tambah.php';
$submitLabel = 'Simpan Buku';
$isEdit = false;

require_once __DIR__ . '/../includes/header.php';

?>

<div class="mb-4">
    <h3 class="fw-bold">Tambah Buku</h3>

    <p class="text-muted">
        Masukkan informasi buku yang akan ditambahkan.
    </p>
</div>

<div class="card">
    <div class="card-body">

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <strong>Periksa kembali input berikut:</strong>

                <ul class="mb-0 mt-2">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php require __DIR__ . '/_form.php'; ?>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
