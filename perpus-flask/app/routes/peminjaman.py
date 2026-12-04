from flask import Blueprint, flash, redirect, render_template, request, url_for
from mysql.connector import Error

from ..database import get_db_cursor

peminjaman_bp = Blueprint(
    "peminjaman",
    __name__,
    url_prefix="/peminjaman",
)


@peminjaman_bp.route("/")
def index():
    selected_status = request.args.get("status", "").strip()

    if selected_status not in ("", "dipinjam", "kembali"):
        selected_status = ""

    sql = """
        SELECT
            p.id_pinjam,
            p.tgl_pinjam,
            p.tgl_kembali,
            DATE_ADD(p.tgl_pinjam, INTERVAL 7 DAY) AS tgl_jatuh_tempo,
            p.status,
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
    """

    params = ()

    if selected_status:
        sql += " WHERE p.status = %s"
        params = (selected_status,)

    sql += " ORDER BY p.id_pinjam DESC"

    with get_db_cursor() as (_, cursor):
        cursor.execute(sql, params)
        peminjaman = cursor.fetchall()

    return render_template(
        "peminjaman/index.html",
        peminjaman=peminjaman,
        selected_status=selected_status,
    )


@peminjaman_bp.route("/tambah", methods=["GET", "POST"])
def tambah():
    errors = []

    form_data = {
        "id_anggota": "",
        "id_buku": "",
    }

    if request.method == "POST":
        id_anggota = request.form.get("id_anggota", "").strip()
        id_buku = request.form.get("id_buku", "").strip()

        form_data = {
            "id_anggota": id_anggota,
            "id_buku": id_buku,
        }

        if not id_anggota:
            errors.append("Anggota wajib dipilih.")

        if not id_buku:
            errors.append("Buku wajib dipilih.")

        if not errors:
            try:
                with get_db_cursor() as (connection, cursor):
                    connection.start_transaction()

                    # Pastikan anggota terdaftar
                    cursor.execute(
                        """
                        SELECT id_anggota
                        FROM anggota
                        WHERE id_anggota = %s
                        """,
                        (id_anggota,),
                    )

                    if not cursor.fetchone():
                        raise ValueError("Anggota tidak ditemukan.")

                    # Kunci data buku selama transaksi
                    cursor.execute(
                        """
                        SELECT stok
                        FROM buku
                        WHERE id_buku = %s
                        FOR UPDATE
                        """,
                        (id_buku,),
                    )

                    buku_dipilih = cursor.fetchone()

                    if not buku_dipilih:
                        raise ValueError("Buku tidak ditemukan.")

                    if buku_dipilih["stok"] <= 0:
                        raise ValueError("Stok buku habis. Silakan pilih buku lain.")

                    # Kurangi stok buku
                    cursor.execute(
                        """
                        UPDATE buku
                        SET stok = stok - 1
                        WHERE id_buku = %s AND stok > 0
                        """,
                        (id_buku,),
                    )

                    if cursor.rowcount != 1:
                        raise ValueError("Stok buku tidak tersedia.")

                    # Catat transaksi peminjaman
                    cursor.execute(
                        """
                        INSERT INTO peminjaman
                            (id_anggota, id_buku, tgl_pinjam, status)
                        VALUES
                            (%s, %s, CURDATE(), 'dipinjam')
                        """,
                        (id_anggota, id_buku),
                    )

                    connection.commit()

                flash(
                    "Peminjaman buku berhasil dicatat.",
                    "success",
                )

                return redirect(url_for("peminjaman.index"))

            except ValueError as error:
                errors.append(str(error))

            except Error:
                errors.append("Terjadi kesalahan saat menyimpan peminjaman.")

    # Ambil data anggota
    with get_db_cursor() as (_, cursor):
        cursor.execute("""
            SELECT id_anggota, nama
            FROM anggota
            ORDER BY nama ASC
            """)
        anggota = cursor.fetchall()

        # Ambil buku yang stoknya masih tersedia
        cursor.execute("""
            SELECT id_buku, judul, pengarang, stok
            FROM buku
            WHERE stok > 0
            ORDER BY judul ASC
            """)
        buku = cursor.fetchall()

    return render_template(
        "peminjaman/form.html",
        anggota=anggota,
        buku=buku,
        errors=errors,
        form_data=form_data,
    )


@peminjaman_bp.route("/kembalikan/<int:id_pinjam>", methods=["POST"])
def kembalikan(id_pinjam):
    try:
        with get_db_cursor() as (connection, cursor):
            connection.start_transaction()

            cursor.execute(
                """
                SELECT id_buku, status
                FROM peminjaman
                WHERE id_pinjam = %s
                FOR UPDATE
                """,
                (id_pinjam,),
            )
            transaksi = cursor.fetchone()

            if not transaksi:
                connection.rollback()
                flash("Transaksi peminjaman tidak ditemukan.", "danger")
                return redirect(url_for("peminjaman.index"))

            if transaksi["status"] != "dipinjam":
                connection.rollback()
                flash("Peminjaman ini sudah dikembalikan.", "warning")
                return redirect(url_for("peminjaman.index"))

            cursor.execute(
                """
                UPDATE peminjaman
                SET status = 'kembali', tgl_kembali = CURDATE()
                WHERE id_pinjam = %s
                """,
                (id_pinjam,),
            )

            cursor.execute(
                "UPDATE buku SET stok = stok + 1 WHERE id_buku = %s",
                (transaksi["id_buku"],),
            )

            connection.commit()

        flash("Buku berhasil dikembalikan.", "success")

    except Error:
        flash("Terjadi kesalahan saat mengembalikan buku.", "danger")

    return redirect(url_for("peminjaman.index"))


@peminjaman_bp.route("/hapus/<int:id_pinjam>", methods=["POST"])
def hapus(id_pinjam):
    try:
        with get_db_cursor() as (connection, cursor):
            connection.start_transaction()

            cursor.execute(
                """
                SELECT id_buku, status
                FROM peminjaman
                WHERE id_pinjam = %s
                FOR UPDATE
                """,
                (id_pinjam,),
            )
            transaksi = cursor.fetchone()

            if not transaksi:
                connection.rollback()
                flash("Transaksi tidak ditemukan.", "danger")
                return redirect(url_for("peminjaman.index"))

            if transaksi["status"] == "dipinjam":
                cursor.execute(
                    "UPDATE buku SET stok = stok + 1 WHERE id_buku = %s",
                    (transaksi["id_buku"],),
                )

            cursor.execute(
                "DELETE FROM peminjaman WHERE id_pinjam = %s",
                (id_pinjam,),
            )

            connection.commit()

        flash("Transaksi peminjaman berhasil dihapus.", "success")

    except Error:
        flash("Terjadi kesalahan saat menghapus transaksi.", "danger")

    return redirect(url_for("peminjaman.index"))
