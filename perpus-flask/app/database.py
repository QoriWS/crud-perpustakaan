import mysql.connector
from contextlib import contextmanager

from .config import Config


def get_db_connection():
    return mysql.connector.connect(**Config.DB_CONFIG)


@contextmanager
def get_db_cursor(dictionary=True):
    connection = get_db_connection()
    cursor = connection.cursor(dictionary=dictionary)

    try:
        yield connection, cursor
    except Exception:
        connection.rollback()
        raise
    finally:
        cursor.close()
        connection.close()
