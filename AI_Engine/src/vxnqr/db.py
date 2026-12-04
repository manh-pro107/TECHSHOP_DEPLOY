import pymysql
import pymysql.cursors
from .config import AI_DB_HOST, AI_DB_PORT, AI_DB_NAME, AI_DB_USER, AI_DB_PASSWORD


def query(sql: str, params: tuple = ()) -> list[dict]:
    """Chạy một câu SELECT có tham số. Mỗi lần mở một kết nối ngắn, phiên chỉ đọc."""
    conn = pymysql.connect(
        host=AI_DB_HOST, port=AI_DB_PORT, user=AI_DB_USER, password=AI_DB_PASSWORD,
        database=AI_DB_NAME, charset="utf8mb4", cursorclass=pymysql.cursors.DictCursor,
        connect_timeout=3, read_timeout=5, autocommit=True,
        init_command="SET SESSION TRANSACTION READ ONLY",
    )
    try:
        with conn.cursor() as cur:
            cur.execute(sql, params)
            return list(cur.fetchall())
    finally:
        conn.close()
