from flask import Flask, redirect, url_for

from .config import Config
from .routes.dashboard import dashboard_bp
from .routes.buku import buku_bp
from .routes.peminjaman import peminjaman_bp


def create_app():
    app = Flask(__name__)
    app.config.from_object(Config)

    app.register_blueprint(dashboard_bp)
    app.register_blueprint(buku_bp)
    app.register_blueprint(peminjaman_bp)

    @app.route("/")
    def index():
        return redirect(url_for("dashboard.index"))

    return app
