import hashlib


def chunk_text(text: str, chunk_size: int = 1100, overlap: int = 180) -> list[str]:
    if chunk_size <= 0 or overlap < 0 or overlap >= chunk_size:
        raise ValueError("Require chunk_size > overlap >= 0.")
    text = " ".join(text.split())
    if not text:
        return []

    chunks = []
    start = 0
    while start < len(text):
        end = min(start + chunk_size, len(text))
        if end < len(text):
            boundary = text.rfind(" ", start + chunk_size // 2, end)
            if boundary > start:
                end = boundary
        piece = text[start:end].strip()
        if piece:
            chunks.append(piece)
        if end >= len(text):
            break
        start = max(end - overlap, start + 1)
    return chunks


def split_markdown(text: str) -> list[tuple[str, str]]:
    """Tách văn bản Markdown theo tiêu đề #, ##, ###.
    Trả về danh sách (tiêu đề, nội dung). Phần trước tiêu đề đầu tiên có tiêu đề rỗng."""
    sections: list[tuple[str, list[str]]] = [("", [])]
    for line in text.splitlines():
        stripped = line.strip()
        if stripped.startswith("#") and stripped.lstrip("#").startswith(" "):
            level = len(stripped) - len(stripped.lstrip("#"))
            if level <= 3:
                sections.append((stripped.lstrip("#").strip(), []))
                continue
        sections[-1][1].append(line)
    return [(h, "\n".join(body).strip()) for h, body in sections if "\n".join(body).strip()]


def stable_id(source: str, page, index: int, text: str) -> str:
    raw = f"{source}|{page}|{index}|{text}".encode("utf-8")
    return hashlib.sha256(raw).hexdigest()
