const pool = require("../config/database");

// Mengambil seluruh data peminjaman dengan filter status.
const getAll = async (status = "") => {
  let sql = `
        SELECT
            p.id_pinjam,
            p.id_anggota,
            p.id_buku,
            p.tgl_pinjam,
            p.tgl_kembali,
            p.status,
            DATE_FORMAT(p.tgl_pinjam, '%d-%m-%Y') AS tanggal_pinjam,
            DATE_FORMAT(
                DATE_ADD(p.tgl_pinjam, INTERVAL 7 DAY),
                '%d-%m-%Y'
            ) AS batas_pengembalian,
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
    `;

  const params = [];

  if (status !== "") {
    sql += " WHERE p.status = ?";
    params.push(status);
  }

  sql += " ORDER BY p.id_pinjam DESC";

  const [rows] = await pool.query(sql, params);

  return rows;
};

// Mengambil seluruh anggota untuk dropdown.
const getAllAnggota = async () => {
  const [rows] = await pool.query(`
        SELECT id_anggota, nama
        FROM anggota
        ORDER BY nama ASC
    `);

  return rows;
};

// Mengambil buku yang stoknya masih tersedia.
const getAvailableBooks = async () => {
  const [rows] = await pool.query(`
        SELECT id_buku, judul, pengarang, stok
        FROM buku
        WHERE stok > 0
        ORDER BY judul ASC
    `);

  return rows;
};

// Mencatat peminjaman dan mengurangi stok buku.
const create = async (idAnggota, idBuku) => {
  const connection = await pool.getConnection();

  try {
    await connection.beginTransaction();

    // Pastikan anggota terdaftar.
    const [anggota] = await connection.query(
      `SELECT id_anggota
             FROM anggota
             WHERE id_anggota = ?`,
      [idAnggota],
    );

    if (anggota.length === 0) {
      const error = new Error("Anggota tidak ditemukan.");
      error.code = "BUSINESS_RULE";
      throw error;
    }

    // Kunci baris buku selama transaksi berlangsung.
    const [buku] = await connection.query(
      `SELECT stok
             FROM buku
             WHERE id_buku = ?
             FOR UPDATE`,
      [idBuku],
    );

    if (buku.length === 0) {
      const error = new Error("Buku tidak ditemukan.");
      error.code = "BUSINESS_RULE";
      throw error;
    }

    if (Number(buku[0].stok) <= 0) {
      const error = new Error("Stok buku habis. Silakan pilih buku lain.");
      error.code = "BUSINESS_RULE";
      throw error;
    }

    // Kurangi stok buku.
    const [resultStok] = await connection.query(
      `UPDATE buku
             SET stok = stok - 1
             WHERE id_buku = ? AND stok > 0`,
      [idBuku],
    );

    if (resultStok.affectedRows !== 1) {
      const error = new Error("Stok buku tidak tersedia.");
      error.code = "BUSINESS_RULE";
      throw error;
    }

    // Catat transaksi peminjaman.
    await connection.query(
      `INSERT INTO peminjaman
                (id_anggota, id_buku, tgl_pinjam, status)
             VALUES (?, ?, CURDATE(), 'dipinjam')`,
      [idAnggota, idBuku],
    );

    await connection.commit();
  } catch (error) {
    await connection.rollback();
    throw error;
  } finally {
    connection.release();
  }
};

// Memproses pengembalian buku.
const returnBook = async (idPinjam) => {
  const connection = await pool.getConnection();

  try {
    await connection.beginTransaction();

    // Kunci transaksi peminjaman.
    const [rows] = await connection.query(
      `SELECT id_buku, status
             FROM peminjaman
             WHERE id_pinjam = ?
             FOR UPDATE`,
      [idPinjam],
    );

    if (rows.length === 0) {
      const error = new Error("Data peminjaman tidak ditemukan.");
      error.code = "BUSINESS_RULE";
      throw error;
    }

    const peminjaman = rows[0];

    if (peminjaman.status !== "dipinjam") {
      const error = new Error("Buku ini sudah dikembalikan sebelumnya.");
      error.code = "BUSINESS_RULE";
      throw error;
    }

    // Ubah status dan tanggal pengembalian.
    await connection.query(
      `UPDATE peminjaman
             SET status = 'kembali',
                 tgl_kembali = CURDATE()
             WHERE id_pinjam = ?`,
      [idPinjam],
    );

    // Tambahkan kembali stok buku.
    const [resultStok] = await connection.query(
      `UPDATE buku
             SET stok = stok + 1
             WHERE id_buku = ?`,
      [peminjaman.id_buku],
    );

    if (resultStok.affectedRows !== 1) {
      throw new Error("Gagal memperbarui stok buku.");
    }

    await connection.commit();
  } catch (error) {
    await connection.rollback();
    throw error;
  } finally {
    connection.release();
  }
};

// Menghapus transaksi peminjaman.
const remove = async (idPinjam) => {
  const connection = await pool.getConnection();

  try {
    await connection.beginTransaction();

    // Ambil dan kunci data transaksi.
    const [rows] = await connection.query(
      `SELECT id_buku, status
             FROM peminjaman
             WHERE id_pinjam = ?
             FOR UPDATE`,
      [idPinjam],
    );

    if (rows.length === 0) {
      const error = new Error("Data peminjaman tidak ditemukan.");
      error.code = "BUSINESS_RULE";
      throw error;
    }

    const peminjaman = rows[0];

    // Kembalikan stok jika buku masih dipinjam.
    if (peminjaman.status === "dipinjam") {
      const [resultStok] = await connection.query(
        `UPDATE buku
                 SET stok = stok + 1
                 WHERE id_buku = ?`,
        [peminjaman.id_buku],
      );

      if (resultStok.affectedRows !== 1) {
        throw new Error("Gagal memperbarui stok buku.");
      }
    }

    // Hapus transaksi.
    await connection.query(
      `DELETE FROM peminjaman
             WHERE id_pinjam = ?`,
      [idPinjam],
    );

    await connection.commit();
  } catch (error) {
    await connection.rollback();
    throw error;
  } finally {
    connection.release();
  }
};

module.exports = {
  getAll,
  getAllAnggota,
  getAvailableBooks,
  create,
  returnBook,
  remove,
};
