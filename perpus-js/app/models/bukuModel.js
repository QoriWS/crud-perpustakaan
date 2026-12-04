const pool = require("../config/database");

const getAll = async (keyword = "") => {
  let sql = `
        SELECT
            id_buku,
            judul,
            pengarang,
            penerbit,
            tahun_terbit,
            stok
        FROM buku
    `;

  const params = [];

  if (keyword !== "") {
    sql += `
            WHERE judul LIKE ?
            OR pengarang LIKE ?
        `;

    params.push(`%${keyword}%`, `%${keyword}%`);
  }

  sql += " ORDER BY id_buku ASC";

  const [rows] = await pool.query(sql, params);

  return rows;
};

const getById = async (id) => {
  const [rows] = await pool.query("SELECT * FROM buku WHERE id_buku = ?", [id]);

  return rows[0] || null;
};

const create = async (data) => {
  const [result] = await pool.query(
    `
            INSERT INTO buku (
                id_buku,
                judul,
                pengarang,
                penerbit,
                tahun_terbit,
                stok
            )
            VALUES (?, ?, ?, ?, ?, ?)
        `,
    [
      data.id_buku,
      data.judul,
      data.pengarang,
      data.penerbit,
      data.tahun_terbit,
      data.stok,
    ],
  );

  return result;
};

const update = async (id, data) => {
  const [result] = await pool.query(
    `
            UPDATE buku
            SET
                judul = ?,
                pengarang = ?,
                penerbit = ?,
                tahun_terbit = ?,
                stok = ?
            WHERE id_buku = ?
        `,
    [
      data.judul,
      data.pengarang,
      data.penerbit,
      data.tahun_terbit,
      data.stok,
      id,
    ],
  );

  return result;
};

const remove = async (id) => {
  const [result] = await pool.query("DELETE FROM buku WHERE id_buku = ?", [id]);

  return result;
};

module.exports = {
  getAll,
  getById,
  create,
  update,
  remove,
};
