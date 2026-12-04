import re

from flask import Blueprint, flash, redirect, render_template, request, url_for
from mysql.connector import IntegrityError

from ..database import get_db_cursor

buku_bp = Blueprint("buku", __name__, url_prefix="/buku")


@buku_bp.route("/")
def index():
    keyword = request.args.get("q", "").strip()

    with get_db_cursor() as (_, cursor):
        sql = """
            SELECT
                b.id_buku,
                b.judul,
                b.pengarang,
                b.penerbit,
                b.tahun_terbit,
                b.stok
            FROM buku b
        """

        params = ()

        if keyword:
            sql += """
                WHERE b.judul LIKE %s
                OR b.pengarang LIKE %s
            """
            params = (f"%{keyword}%", f"%{keyword}%")

        sql += " ORDER BY b.id_buku ASC"

        cursor.execute(sql, params)
        buku = cursor.fetchall()

    return render_template(
        "buku/index.html",
        buku=buku,
        keyword=keyword,
    )


@buku_bp.route("/tambah", methods=["GET", "POST"])
def tambah():
    if request.method == "POST":
        data = {
            "id_buku": request.form.get("id_buku", "").strip().upper(),
            "judul": request.form.get("judul", "").strip(),
            "pengarang": request.form.get("pengarang", "").strip(),
            "penerbit": request.form.get("penerbit", "").strip(),
            "tahun_terbit": request.form.get("tahun_terbit", "").strip(),
            "stok": request.form.get("stok", "").strip(),
        }

        if not re.fullmatch(r"B\d{3}", data["id_buku"]):
            flash("Format ID buku harus Bxxx, contoh B008.", "danger")
            return render_template("buku/form.html", data=data, mode="tambah")

        if not all(data.values()):
            flash("Semua kolom wajib diisi.", "danger")
            return render_template("buku/form.html", data=data, mode="tambah")

        try:
            tahun = int(data["tahun_terbit"])
            stok = int(data["stok"])

            if tahun < 1 or stok < 0:
                raise ValueError
        except ValueError:
            flash("Tahun terbit harus positif dan stok tidak boleh negatif.", "danger")
            return render_template("buku/form.html", data=data, mode="tambah")

        try:
            with get_db_cursor() as (connection, cursor):
                cursor.execute(
                    """
                    INSERT INTO buku
                    (id_buku, judul, pengarang, penerbit, tahun_terbit, stok)
                    VALUES (%s, %s, %s, %s, %s, %s)
                    """,
                    (
                        data["id_buku"],
                        data["judul"],
                        data["pengarang"],
                        data["penerbit"],
                        tahun,
                        stok,
                    ),
                )
                connection.commit()

            flash("Buku berhasil ditambahkan.", "success")
            return redirect(url_for("buku.index"))

        except IntegrityError as error:
            if error.errno == 1062:
                flash("ID buku sudah digunakan. Gunakan ID yang berbeda.", "danger")
            else:
                flash("Data buku gagal disimpan.", "danger")

    return render_template("buku/form.html", data={}, mode="tambah")


@buku_bp.route("/edit/<id_buku>", methods=["GET", "POST"])
def edit(id_buku):
    with get_db_cursor() as (_, cursor):
        cursor.execute("SELECT * FROM buku WHERE id_buku = %s", (id_buku,))
        buku = cursor.fetchone()

    if not buku:
        flash("Buku tidak ditemukan.", "danger")
        return redirect(url_for("buku.index"))

    if request.method == "POST":
        data = {
            "judul": request.form.get("judul", "").strip(),
            "pengarang": request.form.get("pengarang", "").strip(),
            "penerbit": request.form.get("penerbit", "").strip(),
            "tahun_terbit": request.form.get("tahun_terbit", "").strip(),
            "stok": request.form.get("stok", "").strip(),
        }

        if not all(data.values()):
            flash("Semua kolom wajib diisi.", "danger")
            return render_template("buku/form.html", data={**buku, **data}, mode="edit")

        try:
            tahun = int(data["tahun_terbit"])
            stok = int(data["stok"])

            if tahun < 1 or stok < 0:
                raise ValueError
        except ValueError:
            flash("Tahun terbit harus positif dan stok tidak boleh negatif.", "danger")
            return render_template("buku/form.html", data={**buku, **data}, mode="edit")

        with get_db_cursor() as (connection, cursor):
            cursor.execute(
                """
                UPDATE buku
                SET judul = %s,
                    pengarang = %s,
                    penerbit = %s,
                    tahun_terbit = %s,
                    stok = %s
                WHERE id_buku = %s
                """,
                (
                    data["judul"],
                    data["pengarang"],
                    data["penerbit"],
                    tahun,
                    stok,
                    id_buku,
                ),
            )
            connection.commit()

        flash("Data buku berhasil diperbarui.", "success")
        return redirect(url_for("buku.index"))

    return render_template("buku/form.html", data=buku, mode="edit")


@buku_bp.route("/hapus/<id_buku>", methods=["POST"])
def hapus(id_buku):
    try:
        with get_db_cursor() as (connection, cursor):
            cursor.execute("DELETE FROM buku WHERE id_buku = %s", (id_buku,))
            connection.commit()

        flash("Buku berhasil dihapus.", "success")

    except IntegrityError as error:
        if error.errno == 1451:
            flash(
                "Buku tidak dapat dihapus karena memiliki riwayat peminjaman.",
                "danger",
            )
        else:
            flash("Buku gagal dihapus.", "danger")

    return redirect(url_for("buku.index"))
