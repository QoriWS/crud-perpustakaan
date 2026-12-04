<?php
$isEdit = $isEdit ?? false;
$formData = $formData ?? [];
$formAction = $formAction ?? '';
$submitLabel = $submitLabel ?? 'Simpan';
?>

<form action="<?= e($formAction) ?>" method="POST">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= e(csrfToken()) ?>">

    <div class="row g-3">

        <!-- ID Buku -->
        <div class="col-md-6">
            <label for="id_buku" class="form-label">
                ID Buku
            </label>

            <input
                type="text"
                name="id_buku"
                id="id_buku"
                class="form-control"
                value="<?= e($formData['id_buku'] ?? '') ?>"
                maxlength="4"
                autocomplete="off"
                required
                <?= $isEdit ? 'readonly' : '' ?>>

            <div class="form-text">
                Format ID buku: B diikuti tiga angka.
            </div>
        </div>

        <!-- Judul Buku -->
        <div class="col-md-6">
            <label for="judul" class="form-label">
                Judul Buku
            </label>

            <input
                type="text"
                name="judul"
                id="judul"
                class="form-control"
                value="<?= e($formData['judul'] ?? '') ?>"
                maxlength="100"
                autocomplete="off"
                required>
        </div>

        <!-- Pengarang -->
        <div class="col-md-6">
            <label for="pengarang" class="form-label">
                Pengarang
            </label>

            <input
                type="text"
                name="pengarang"
                id="pengarang"
                class="form-control"
                value="<?= e($formData['pengarang'] ?? '') ?>"
                maxlength="50"
                autocomplete="off"
                required>
        </div>

        <!-- Penerbit -->
        <div class="col-md-6">
            <label for="penerbit" class="form-label">
                Penerbit
            </label>

            <input
                type="text"
                name="penerbit"
                id="penerbit"
                class="form-control"
                value="<?= e($formData['penerbit'] ?? '') ?>"
                autocomplete="off"
                maxlength="50">

        </div>

        <!-- Tahun Terbit -->
        <div class="col-md-6">
            <label for="tahun_terbit" class="form-label">
                Tahun Terbit
            </label>

            <input
                type="number"
                name="tahun_terbit"
                id="tahun_terbit"
                class="form-control"
                value="<?= e($formData['tahun_terbit'] ?? '') ?>"
                autocomplete="off"
                min="1000"
                max="9999">
        </div>

        <!-- Stok -->
        <div class="col-md-6">
            <label for="stok" class="form-label">
                Stok
            </label>

            <input
                type="number"
                name="stok"
                id="stok"
                class="form-control"
                value="<?= e($formData['stok'] ?? '0') ?>"
                min="0"
                autocomplete="off"
                required>
        </div>

    </div>

    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-primary">
            <?= e($submitLabel) ?>
        </button>

        <a href="<?= BASE_URL ?>/buku/" class="btn btn-outline-secondary">
            Batal
        </a>
    </div>

</form>