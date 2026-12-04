"""Nạp knowledge_base/ khi server ĐANG TẮT. Nếu server đang chạy, dùng POST /ingest."""
import json
from vxnqr.rag.ingestion import ingest_knowledge_base

if __name__ == "__main__":
    print(json.dumps(ingest_knowledge_base(), ensure_ascii=False, indent=2))
