from functools import lru_cache
import chromadb
from ..config import CHROMA_DIR

COLLECTION_NAME = "techshop_knowledge"


@lru_cache(maxsize=1)
def _client():
    # Tạo client một lần cho cả tiến trình (trước đây tạo lại ở mỗi lần gọi)
    return chromadb.PersistentClient(path=str(CHROMA_DIR))


def get_collection():
    return _client().get_or_create_collection(
        name=COLLECTION_NAME,
        metadata={"hnsw:space": "cosine"},
    )
