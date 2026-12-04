const bukuModel = require("../models/bukuModel");

const getTextLength = (value) => Array.from(value).length;

const getFormData = (body) => ({
  id_buku: String(body.id_buku || "")
    .trim()
    .toUpperCase(),
  judul: String(body.judul || "").trim(),
  pengarang: String(body.pengarang || "").trim(),
  penerbit: String(body.penerbit || "").trim(),
  tahun_terbit: String(body.tahun_terbit || "").trim(),
  stok: String(body.stok ?? "0").trim(),
});

const validateAdd = (data) => {
  const errors = [];

  if (!/^B\d{3}$/.test(data.id_buku)) {
    errors.push("ID buku harus menggunakan format B001.");
  }

  if (data.judul === "") {
    errors.push("Judul buku wajib diisi.");
  } else if (getTextLength(data.judul) > 100) {
    errors.push("Judul buku maksimal 100 karakter.");
  }

  if (data.pengarang === "") {
    errors.push("Pengarang wajib diisi.");
  } else if (getTextLength(data.pengarang) > 50) {
    errors.push("Nama pengarang maksimal 50 karakter.");
  }

  if (getTextLength(data.penerbit) > 50) {
    errors.push("Nama penerbit maksimal 50 karakter.");
  }

  let tahunTerbit = null;

  if (data.tahun_terbit !== "") {
    if (
      !/^\d+$/.test(data.tahun_terbit) ||
      Number(data.tahun_terbit) < 1000 ||
      Number(data.tahun_terbit) > 9999
    ) {
      errors.push("Tahun terbit harus berupa angka antara 1000–9999.");
    } else {
      tahunTerbit = Number(data.tahun_terbit);
    }
  }

  let stok = null;

  if (!/^\d+$/.test(data.stok)) {
    errors.push("Stok harus berupa bilangan bulat minimal 0.");
  } else {
    stok = Number(data.stok);

    if (!Number.isSafeInteger(stok)) {
      errors.push("Stok harus berupa bilangan bulat minimal 0.");
    }
  }

  return {
    errors,
    values: {
      ...data,
      penerbit: data.penerbit || null,
      tahun_terbit: tahunTerbit,
      stok,
    },
  };
};

const validateEdit = (data) => {
  const errors = [];

  if (data.judul === "") {
    errors.push("Judul buku wajib diisi.");
  }

  if (data.pengarang === "") {
    errors.push("Nama pengarang wajib diisi.");
  }

  if (data.penerbit === "") {
    errors.push("Nama penerbit wajib diisi.");
  }

  if (
    !/^\d+$/.test(data.tahun_terbit) ||
    Number(data.tahun_terbit) < 1000 ||
    Number(data.tahun_terbit) > 9999
  ) {
    errors.push("Tahun terbit harus berupa angka antara 1000–9999.");
  }

  if (!/^\d+$/.test(data.stok) || !Number.isSafeInteger(Number(data.stok))) {
    errors.push("Stok harus berupa bilangan bulat minimal 0.");
  }

  return {
    errors,
    values: {
      ...data,
      tahun_terbit: Number(data.tahun_terbit),
      stok: Number(data.stok),
    },
  };
};

const index = async (req, res, next) => {
  try {
    const keyword = String(req.query.q || "").trim();
    const buku = await bukuModel.getAll(keyword);

    res.render("buku/index", {
      pageTitle: "Data Buku",
      currentPage: "buku",
      keyword,
      buku,
      successMessages: req.flash("success"),
      dangerMessages: req.flash("danger"),
    });
  } catch (error) {
    next(error);
  }
};

const createForm = (req, res) => {
  res.render("buku/tambah", {
    pageTitle: "Tambah Buku",
    currentPage: "buku",
    errors: [],
    formData: {
      id_buku: "",
      judul: "",
      pengarang: "",
      penerbit: "",
      tahun_terbit: "",
      stok: "0",
    },
    formAction: "/buku/tambah",
    submitLabel: "Simpan Buku",
    isEdit: false,
  });
};

const store = async (req, res, next) => {
  const formData = getFormData(req.body);
  const { errors, values } = validateAdd(formData);

  if (errors.length > 0) {
    return res.status(422).render("buku/tambah", {
      pageTitle: "Tambah Buku",
      currentPage: "buku",
      errors,
      formData,
      formAction: "/buku/tambah",
      submitLabel: "Simpan Buku",
      isEdit: false,
    });
  }

  try {
    await bukuModel.create(values);

    req.flash("success", "Buku berhasil ditambahkan.");
    res.redirect("/buku");
  } catch (error) {
    if (error.code === "ER_DUP_ENTRY") {
      return res.status(422).render("buku/tambah", {
        pageTitle: "Tambah Buku",
        currentPage: "buku",
        errors: ["ID buku sudah digunakan. Gunakan ID yang berbeda."],
        formData,
        formAction: "/buku/tambah",
        submitLabel: "Simpan Buku",
        isEdit: false,
      });
    }

    next(error);
  }
};

const editForm = async (req, res, next) => {
  try {
    const id = String(req.params.id || "").trim();
    const buku = await bukuModel.getById(id);

    if (!buku) {
      req.flash("danger", "Data buku tidak ditemukan.");
      return res.redirect("/buku");
    }

    res.render("buku/edit", {
      pageTitle: "Edit Buku",
      currentPage: "buku",
      errors: [],
      formData: {
        ...buku,
        tahun_terbit: buku.tahun_terbit ?? "",
        penerbit: buku.penerbit ?? "",
      },
      formAction: `/buku/edit/${encodeURIComponent(id)}`,
      submitLabel: "Simpan Perubahan",
      isEdit: true,
    });
  } catch (error) {
    next(error);
  }
};

const update = async (req, res, next) => {
  try {
    const id = String(req.params.id || "").trim();
    const buku = await bukuModel.getById(id);

    if (!buku) {
      req.flash("danger", "Data buku tidak ditemukan.");
      return res.redirect("/buku");
    }

    const formData = getFormData(req.body);
    const { errors, values } = validateEdit(formData);

    if (errors.length > 0) {
      return res.status(422).render("buku/edit", {
        pageTitle: "Edit Buku",
        currentPage: "buku",
        errors,
        formData: {
          ...formData,
          id_buku: id,
        },
        formAction: `/buku/edit/${encodeURIComponent(id)}`,
        submitLabel: "Simpan Perubahan",
        isEdit: true,
      });
    }

    await bukuModel.update(id, values);

    req.flash("success", "Data buku berhasil diperbarui.");
    res.redirect("/buku");
  } catch (error) {
    next(error);
  }
};

const destroy = async (req, res, next) => {
  try {
    const id = String(req.body.id_buku || "").trim();

    if (!id) {
      req.flash("danger", "ID buku tidak ditemukan.");
      return res.redirect("/buku");
    }

    await bukuModel.remove(id);

    req.flash("success", "Buku berhasil dihapus.");
    res.redirect("/buku");
  } catch (error) {
    if (error.code === "ER_ROW_IS_REFERENCED_2") {
      req.flash(
        "danger",
        "Buku tidak dapat dihapus karena memiliki riwayat peminjaman.",
      );
      return res.redirect("/buku");
    }

    next(error);
  }
};

module.exports = {
  index,
  createForm,
  store,
  editForm,
  update,
  destroy,
};
