const peminjamanModel = require("../models/peminjamanModel");

// Menampilkan daftar peminjaman.
const index = async (req, res, next) => {
  try {
    let { status = "" } = req.query;

    // Validasi filter status.
    if (!["", "dipinjam", "kembali"].includes(status)) {
      status = "";
    }

    const peminjaman = await peminjamanModel.getAll(status);

    res.render("peminjaman/index", {
      pageTitle: "Data Peminjaman",
      currentPage: "peminjaman",
      status,
      peminjaman,
    });
  } catch (error) {
    next(error);
  }
};

// Menampilkan form tambah peminjaman.
const createForm = async (req, res, next) => {
  try {
    const anggota = await peminjamanModel.getAllAnggota();
    const buku = await peminjamanModel.getAvailableBooks();

    res.render("peminjaman/tambah", {
      pageTitle: "Tambah Peminjaman",
      currentPage: "peminjaman",
      anggota,
      buku,
      errors: [],
      formData: {
        id_anggota: "",
        id_buku: "",
      },
    });
  } catch (error) {
    next(error);
  }
};

// Memproses penambahan peminjaman.
const store = async (req, res, next) => {
  try {
    const idAnggota = String(req.body.id_anggota || "").trim();
    const idBuku = String(req.body.id_buku || "").trim();

    const formData = {
      id_anggota: idAnggota,
      id_buku: idBuku,
    };

    const errors = [];

    if (idAnggota === "") {
      errors.push("Anggota wajib dipilih.");
    }

    if (idBuku === "") {
      errors.push("Buku wajib dipilih.");
    }

    // Jika validasi gagal, tampilkan kembali form.
    if (errors.length > 0) {
      const anggota = await peminjamanModel.getAllAnggota();
      const buku = await peminjamanModel.getAvailableBooks();

      return res.status(400).render("peminjaman/tambah", {
        pageTitle: "Tambah Peminjaman",
        currentPage: "peminjaman",
        anggota,
        buku,
        errors,
        formData,
      });
    }

    await peminjamanModel.create(idAnggota, idBuku);

    req.flash("success", "Peminjaman buku berhasil dicatat.");
    return res.redirect("/peminjaman");
  } catch (error) {
    // Kesalahan aturan bisnis ditampilkan pada form.
    if (error.code === "BUSINESS_RULE") {
      try {
        const anggota = await peminjamanModel.getAllAnggota();
        const buku = await peminjamanModel.getAvailableBooks();

        return res.status(400).render("peminjaman/tambah", {
          pageTitle: "Tambah Peminjaman",
          currentPage: "peminjaman",
          anggota,
          buku,
          errors: [error.message],
          formData: {
            id_anggota: String(req.body.id_anggota || "").trim(),
            id_buku: String(req.body.id_buku || "").trim(),
          },
        });
      } catch (renderError) {
        return next(renderError);
      }
    }

    next(error);
  }
};

// Memproses pengembalian buku.
const returnBook = async (req, res, next) => {
  const idPinjam = Number(req.body.id_pinjam);

  if (!Number.isSafeInteger(idPinjam) || idPinjam <= 0) {
    req.flash("error", "ID peminjaman tidak valid.");
    return res.redirect("/peminjaman");
  }

  try {
    await peminjamanModel.returnBook(idPinjam);

    req.flash("success", "Buku berhasil dikembalikan.");
  } catch (error) {
    console.error(error);

    if (error.code === "BUSINESS_RULE") {
      req.flash("error", error.message);
    } else {
      req.flash("error", "Pengembalian buku gagal. Silakan coba lagi.");
    }
  }

  return res.redirect("/peminjaman");
};

// Memproses penghapusan transaksi.
const destroy = async (req, res, next) => {
  const idPinjam = Number(req.body.id_pinjam);

  if (!Number.isSafeInteger(idPinjam) || idPinjam <= 0) {
    req.flash("error", "ID peminjaman tidak valid.");
    return res.redirect("/peminjaman");
  }

  try {
    await peminjamanModel.remove(idPinjam);

    req.flash("success", "Transaksi peminjaman berhasil dihapus.");
  } catch (error) {
    console.error(error);

    if (error.code === "BUSINESS_RULE") {
      req.flash("error", error.message);
    } else {
      req.flash("error", "Transaksi gagal dihapus. Silakan coba lagi.");
    }
  }

  return res.redirect("/peminjaman");
};

module.exports = {
  index,
  createForm,
  store,
  returnBook,
  destroy,
};
