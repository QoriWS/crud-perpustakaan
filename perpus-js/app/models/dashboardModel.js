const pool = require("../config/database");

const getSummary = async () => {
  const [resultBuku] = await pool.query(`
        SELECT
            COUNT(*) AS total_buku,
            COALESCE(SUM(stok), 0) AS total_stok
        FROM buku
    `);

  const [resultAnggota] = await pool.query(`
        SELECT COUNT(*) AS total_anggota
        FROM anggota
    `);

  const [resultPinjam] = await pool.query(`
        SELECT
            COUNT(
                CASE
                    WHEN status = 'dipinjam' THEN 1
                END
            ) AS sedang_dipinjam,

            COUNT(
                CASE
                    WHEN status = 'dipinjam'
                    AND DATEDIFF(CURDATE(), tgl_pinjam) > 7
                    THEN 1
                END
            ) AS terlambat
        FROM peminjaman
    `);

  return {
    total_buku: Number(resultBuku[0].total_buku),
    total_stok: Number(resultBuku[0].total_stok),
    total_anggota: Number(resultAnggota[0].total_anggota),
    sedang_dipinjam: Number(resultPinjam[0].sedang_dipinjam),
    terlambat: Number(resultPinjam[0].terlambat),
  };
};

const getRecentTransactions = async () => {
  const [rows] = await pool.query(`
        SELECT
            p.id_pinjam,
            DATE_FORMAT(p.tgl_pinjam, '%d-%m-%Y') AS tanggal_pinjam,
            p.status,
            a.nama AS nama_anggota,
            b.judul AS judul_buku,

            CASE
                WHEN p.status = 'dipinjam'
                AND DATEDIFF(CURDATE(), p.tgl_pinjam) > 7
                THEN 1
                ELSE 0
            END AS terlambat

        FROM peminjaman p
        INNER JOIN anggota a ON p.id_anggota = a.id_anggota
        INNER JOIN buku b ON p.id_buku = b.id_buku

        ORDER BY p.id_pinjam DESC
        LIMIT 5
    `);

  return rows;
};

module.exports = {
  getSummary,
  getRecentTransactions,
};
