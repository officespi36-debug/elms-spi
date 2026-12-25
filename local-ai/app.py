"""Knowledge search service. Start: uvicorn app:create_app --factory --host 127.0.0.1 --port 8090"""

import hmac
import os

from fastapi import Depends, FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

from knowledge import KnowledgeIndex

MODEL = os.environ.get("EMBEDDING_MODEL", "intfloat/multilingual-e5-small")  # reads Khmer and English


class Chunk(BaseModel):
    id: int
    course_id: int
    text: str = Field(max_length=4000)


class IndexRequest(BaseModel):
    chunks: list[Chunk] = Field(min_length=1, max_length=256)


class RemoveRequest(BaseModel):
    ids: list[int] = Field(min_length=1)


class SearchRequest(BaseModel):
    query: str = Field(min_length=1, max_length=4000)
    course_ids: list[int]
    limit: int = Field(default=4, ge=1, le=20)


def load_index():
    from sentence_transformers import SentenceTransformer

    model = SentenceTransformer(MODEL)

    def embed(texts, query=False):
        # E5 models are trained with these two prefixes.
        prefix = "query: " if query else "passage: "
        return model.encode([prefix + t for t in texts], normalize_embeddings=True).astype("float32")

    folder = os.environ.get("KNOWLEDGE_DIR", os.path.join(os.path.dirname(__file__), "data"))
    return KnowledgeIndex(folder, embed, model.get_sentence_embedding_dimension(), MODEL)


def create_app(index=None):
    index = index or load_index()
    key = os.environ.get("LOCAL_AI_KEY", "")

    def check_key(authorization: str = Header(default="")):
        if key and not hmac.compare_digest(authorization.encode(), f"Bearer {key}".encode()):
            raise HTTPException(401, "Wrong key")

    app = FastAPI(title="SPILMS knowledge search", dependencies=[Depends(check_key)])

    @app.get("/health")
    def health():
        return {"model": index.name, "passages": len(index.courses)}

    @app.post("/index")
    def add(request: IndexRequest):
        index.add([c.model_dump() for c in request.chunks])
        return {"passages": len(index.courses)}

    @app.post("/remove")
    def remove(request: RemoveRequest):
        index.remove(request.ids)
        return {"passages": len(index.courses)}

    @app.post("/search")
    def search(request: SearchRequest):
        return {"results": index.search(request.query, request.course_ids, request.limit)}

    return app
