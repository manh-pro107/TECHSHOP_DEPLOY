import os
from pathlib import Path
from dotenv import load_dotenv

PROJECT_ROOT = Path(__file__).resolve().parents[2]
load_dotenv(PROJECT_ROOT / ".env")


def _path(name: str, default: Path) -> Path:
    """Đường dẫn tương đối luôn tính từ thư mục dự án, không phụ thuộc nơi chạy lệnh."""
    raw = os.getenv(name, "").strip()
    p = Path(raw) if raw else default
    if not p.is_absolute():
        p = PROJECT_ROOT / p
    return p.resolve()


# ---- RAG ----
EMBEDDING_MODEL = os.getenv("EMBEDDING_MODEL", "BAAI/bge-m3").strip()
RAG_TOP_K = int(os.getenv("RAG_TOP_K", "3"))
# Khoảng cách cosine (= 1 - độ tương đồng). Chunk xa hơn ngưỡng này bị bỏ.
RAG_MAX_DISTANCE = float(os.getenv("RAG_MAX_DISTANCE", "0.55"))
KNOWLEDGE_DIR = _path("KNOWLEDGE_DIR", PROJECT_ROOT / "knowledge_base")
CHROMA_DIR = _path("CHROMA_DIR", PROJECT_ROOT / "data" / "chroma")

# ---- Bảo mật service: Laravel gửi kèm header X-Api-Key ----
AI_ENGINE_SECRET = os.getenv("AI_ENGINE_SECRET", "").strip()

# ---- Agent (Groq) ----
GROQ_API_KEY = os.getenv("GROQ_API_KEY", "").strip()
GROQ_MODEL = os.getenv("GROQ_MODEL", "openai/gpt-oss-120b").strip()
MAX_AGENT_STEPS = int(os.getenv("MAX_AGENT_STEPS", "4"))
AGENT_TIMEOUT_SECONDS = float(os.getenv("AGENT_TIMEOUT_SECONDS", "22"))

# ---- MySQL của TechShop (dùng user CHỈ CÓ QUYỀN SELECT) ----
AI_DB_HOST = os.getenv("AI_DB_HOST", "127.0.0.1")
AI_DB_PORT = int(os.getenv("AI_DB_PORT", "3306"))
AI_DB_NAME = os.getenv("AI_DB_NAME", "")
AI_DB_USER = os.getenv("AI_DB_USER", "")
AI_DB_PASSWORD = os.getenv("AI_DB_PASSWORD", "")
WAREHOUSE_ID = int(os.getenv("WAREHOUSE_ID", "1"))        # SanPham::tonKho() đang lọc MaKho = 1
STATUS_ACTIVE = os.getenv("STATUS_ACTIVE", "DangBan")     # giá trị TrangThaiSP nghĩa là "đang bán"

for directory in (KNOWLEDGE_DIR, CHROMA_DIR):
    directory.mkdir(parents=True, exist_ok=True)
