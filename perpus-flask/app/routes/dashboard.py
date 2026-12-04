from flask import Blueprint, render_template

from ..database import get_db_cursor

dashboard_bp = Blueprint("dashboard", __name__)


@dashboard_bp.route("/")
def index():
    with get_db_cursor() as (_, cursor):
        # Ringkasan buku
        cursor.execute("""
            SELECT
                COUNT(*) AS total_buku,
                COALESCE(SUM(stok), 0) AS total_stok
            FROM buku
        """)
        statistik_buku = cursor.fetchone()

        # Ringkasan anggota
        cursor.execute("""
            SELECT COUNT(*) AS total_anggota
            FROM anggota
        """)
        total_anggota = cursor.fetchone()["total_anggota"]

        # Ringkasan peminjaman
        cursor.execute("""
            SELECT
                COUNT(
                    CASE WHEN status = 'dipinjam' THEN 1 END
                ) AS sedang_dipinjam,
                COUNT(
                    CASE
                        WHEN status = 'dipinjam'
                        AND DATEDIFF(CURDATE(), tgl_pinjam) > 7
                        THEN 1
                    END
                ) AS terlambat
            FROM peminjaman
        """)
        statistik_pinjam = cursor.fetchone()

        # Lima transaksi terbaru
        cursor.execute("""
            SELECT
                p.id_pinjam,
                p.tgl_pinjam,
                p.tgl_kembali,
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
            INNER JOIN anggota a
                ON p.id_anggota = a.id_anggota
            INNER JOIN buku b
                ON p.id_buku = b.id_buku
            ORDER BY p.id_pinjam DESC
            LIMIT 5
        """)
        transaksi_terbaru = cursor.fetchall()

    return render_template(
        "dashboard.html",
        statistik_buku=statistik_buku,
        total_anggota=total_anggota,
        statistik_pinjam=statistik_pinjam,
        transaksi_terbaru=transaksi_terbaru,
    )
