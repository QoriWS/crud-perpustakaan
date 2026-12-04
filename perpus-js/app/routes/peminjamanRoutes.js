const express = require("express");
const router = express.Router();

const peminjamanController = require("../controllers/peminjamanController");
const { verifyCsrf } = require("../middlewares/csrf");

// Menampilkan daftar peminjaman.
router.get("/", peminjamanController.index);

// Menampilkan form tambah peminjaman.
router.get("/tambah", peminjamanController.createForm);

// Menyimpan peminjaman baru.
router.post("/tambah", verifyCsrf, peminjamanController.store);

// Memproses pengembalian buku.
router.post("/kembalikan", verifyCsrf, peminjamanController.returnBook);

// Menghapus transaksi peminjaman.
router.post("/hapus", verifyCsrf, peminjamanController.destroy);

module.exports = router;
