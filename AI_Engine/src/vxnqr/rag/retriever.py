from .embeddings import embed_query
from .store import get_collection
from ..config import RAG_TOP_K, RAG_MAX_DISTANCE


def retrieve(query: str, top_k: int = RAG_TOP_K, max_distance: float = RAG_MAX_DISTANCE) -> list[dict]:
    collection = get_collection()
    total = collection.count()
    if total == 0:
        return []

    result = collection.query(
        query_embeddings=[embed_query(query)],
        n_results=min(top_k, total),
        include=["documents", "metadatas", "distances"],
    )

    hits = []
    docs = result.get("documents", [[]])[0]
    metas = result.get("metadatas", [[]])[0]
    distances = result.get("distances", [[]])[0]

    for document, metadata, distance in zip(docs, metas, distances):
        if float(distance) > max_distance:
            continue  # không đủ liên quan: bỏ, tránh làm nhiễu prompt
        hits.append({
            "text": document,
            "source": metadata.get("source", "unknown"),
            "page": metadata.get("page", 0) or None,
            "chunk_index": metadata.get("chunk_index"),
            "distance": float(distance),
        })
    return hits


def format_context(hits: list[dict]) -> str:
    if not hits:
        return ""  # rỗng để Laravel bỏ qua, không chèn câu "không tìm thấy" vào prompt
    blocks = []
    for i, hit in enumerate(hits, start=1):
        page = f", trang {hit['page']}" if hit.get("page") else ""
        blocks.append(f"[Nguồn {i}: {hit['source']}{page}]\n{hit['text']}")
    return "\n\n".join(blocks)
