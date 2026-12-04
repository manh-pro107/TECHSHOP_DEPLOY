from functools import lru_cache
from sentence_transformers import SentenceTransformer
from ..config import EMBEDDING_MODEL

@lru_cache(maxsize=1)
def get_model():
    print(f"[RAG] Loading embedding model: {EMBEDDING_MODEL}")
    return SentenceTransformer(EMBEDDING_MODEL)

def embed_passages(texts: list[str]) -> list[list[float]]:
    model = get_model()
    if "multilingual-e5" in EMBEDDING_MODEL.lower():
        texts = [f"passage: {text}" for text in texts]
    vectors = model.encode(
        texts,
        normalize_embeddings=True,
        convert_to_numpy=True,
        show_progress_bar=False
    )
    return vectors.tolist()

def embed_query(text: str) -> list[float]:
    model = get_model()
    if "multilingual-e5" in EMBEDDING_MODEL.lower():
        text = f"query: {text}"
    vector = model.encode(
        [text],
        normalize_embeddings=True,
        convert_to_numpy=True,
        show_progress_bar=False
    )[0]
    return vector.tolist()
