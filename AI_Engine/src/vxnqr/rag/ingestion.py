from .parser import parse_file, SUPPORTED
from .chunker import chunk_text, split_markdown, stable_id
from .embeddings import embed_passages
from .store import get_collection
from ..config import KNOWLEDGE_DIR

BATCH = 500


def _build_chunks(path, source: str):
    texts, ids, metadatas = [], [], []
    for page_data in parse_file(path):
        page = page_data["page"]
        if path.suffix.lower() == ".md":
            parts = [(h, p) for h, body in split_markdown(page_data["text"]) for p in chunk_text(body)]
        else:
            parts = [("", p) for p in chunk_text(page_data["text"])]

        for index, (heading, piece) in enumerate(parts):
            # Gắn tiêu đề vào đầu chunk để truy xuất đúng chủ đề
            text = f"{heading}\n{piece}" if heading else piece
            texts.append(text)
            ids.append(stable_id(source, page, index, text))
            metadatas.append({
                "source": source,
                "page": int(page) if page is not None else 0,
                "chunk_index": index,
                "heading": heading,
            })
    return texts, ids, metadatas


def ingest_knowledge_base() -> dict:
    collection = get_collection()
    files_seen, chunks_indexed, errors = 0, 0, []
    seen_sources: set[str] = set()

    for path in sorted(KNOWLEDGE_DIR.rglob("*")):
        if not path.is_file() or path.suffix.lower() not in SUPPORTED:
            continue
        files_seen += 1
        source = path.relative_to(KNOWLEDGE_DIR).as_posix()
        seen_sources.add(source)  # file lỗi vẫn giữ dữ liệu cũ, không bị coi là đã xóa

        try:
            texts, ids, metadatas = _build_chunks(path, source)
            vectors = embed_passages(texts) if texts else []

            # Embed xong mới xóa: nếu lỗi ở trên thì dữ liệu cũ vẫn còn nguyên.
            # Xóa toàn bộ chunk cũ của file để nội dung đã sửa không còn "ma".
            collection.delete(where={"source": source})
            for i in range(0, len(texts), BATCH):
                collection.upsert(
                    ids=ids[i:i + BATCH],
                    documents=texts[i:i + BATCH],
                    metadatas=metadatas[i:i + BATCH],
                    embeddings=vectors[i:i + BATCH],
                )
            chunks_indexed += len(texts)
        except Exception as exc:
            errors.append({"file": source, "error": f"{type(exc).__name__}: {exc}"})

    # Xóa chunk của những file đã bị gỡ khỏi knowledge_base/
    removed = []
    existing = {m.get("source") for m in collection.get(include=["metadatas"])["metadatas"] or []}
    for source in existing - seen_sources:
        collection.delete(where={"source": source})
        removed.append(source)

    return {
        "files_seen": files_seen,
        "chunks_indexed": chunks_indexed,
        "removed_sources": removed,
        "collection_count": collection.count(),
        "errors": errors,
    }
