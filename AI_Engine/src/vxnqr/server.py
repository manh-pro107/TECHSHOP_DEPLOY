import hmac
import logging
from contextlib import asynccontextmanager
from functools import lru_cache
from typing import Literal

from fastapi import FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

from .agent import Agent, AgentError
from .config import AI_ENGINE_SECRET, RAG_TOP_K, EMBEDDING_MODEL
from .locks import rag_lock
from .rag.embeddings import get_model
from .rag.ingestion import ingest_knowledge_base
from .rag.retriever import retrieve, format_context
from .rag.store import get_collection

log = logging.getLogger("techshop-ai")


@asynccontextmanager
async def lifespan(app: FastAPI):
    get_model()  # nạp model embedding lúc khởi động, request đầu không bị chậm
    yield


app = FastAPI(
    title="TechShop AI Engine",
    lifespan=lifespan,
    docs_url=None, redoc_url=None, openapi_url=None,
)


@lru_cache(maxsize=1)
def get_agent() -> Agent:
    return Agent()


def _auth(key: str) -> None:
    if not AI_ENGINE_SECRET:
        raise HTTPException(status_code=503, detail="AI_ENGINE_SECRET chưa được cấu hình")
    if not hmac.compare_digest(key.encode(), AI_ENGINE_SECRET.encode()):
        raise HTTPException(status_code=401, detail="Unauthorized")


# ---------------------------------------------------------------- RAG
class RetrieveRequest(BaseModel):
    query: str = Field(min_length=1, max_length=1000)
    top_k: int = Field(default=RAG_TOP_K, ge=1, le=8)


@app.get("/health")
def health():
    with rag_lock:
        count = get_collection().count()
    return {"ok": True, "embedding_model": EMBEDDING_MODEL, "chunks": count}


@app.post("/retrieve")
def retrieve_endpoint(body: RetrieveRequest, x_api_key: str = Header(default="")):
    _auth(x_api_key)
    with rag_lock:
        hits = retrieve(body.query, body.top_k)
    return {
        "context": format_context(hits),
        # Không kèm nội dung, chỉ để debug/hiệu chỉnh ngưỡng RAG_MAX_DISTANCE
        "hits": [{"source": h["source"], "page": h["page"], "distance": round(h["distance"], 4)} for h in hits],
    }


@app.post("/ingest")
def ingest_endpoint(x_api_key: str = Header(default="")):
    """Nạp lại knowledge_base/ ngay trong tiến trình này (tránh lỗi khóa Chroma khi chạy 2 tiến trình)."""
    _auth(x_api_key)
    with rag_lock:
        return ingest_knowledge_base()


# -------------------------------------------------------------- Agent
class ChatMessage(BaseModel):
    role: Literal["user", "assistant"]
    content: str = Field(max_length=2000)


class ChatRequest(BaseModel):
    message: str = Field(min_length=1, max_length=2000)
    # Laravel gửi tối đa 8 tin gần nhất (cũ -> mới), KHÔNG gồm tin hiện tại
    history: list[ChatMessage] = Field(default_factory=list, max_length=8)


@app.post("/chat")
def chat_endpoint(body: ChatRequest, x_api_key: str = Header(default="")):
    _auth(x_api_key)
    try:
        result = get_agent().run(body.message, [m.model_dump() for m in body.history])
    except AgentError as exc:
        # Laravel nhận 502 sẽ chuyển sang Gemini dự phòng
        log.warning("Agent lỗi: %s", exc)
        raise HTTPException(status_code=502, detail="Agent không thể trả lời lúc này")
    except Exception:
        log.exception("Lỗi không mong đợi trong agent")
        raise HTTPException(status_code=500, detail="Lỗi nội bộ")
    return {
        "reply": result.reply,
        "recommended_ma_sp": result.recommended_ma_sp,
        "steps": result.steps,
        "tools": result.tools,
    }
