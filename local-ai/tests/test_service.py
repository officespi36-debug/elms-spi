"""Run in local-ai: python -m pytest. The embedding model is replaced, so nothing is downloaded."""

import sys
import zlib
from pathlib import Path

import numpy as np
import pytest
from fastapi.testclient import TestClient

sys.path.insert(0, str(Path(__file__).parents[1]))
from app import create_app
from knowledge import KnowledgeIndex

SIZE = 256


def embed(texts, query=False):
    rows = np.zeros((len(texts), SIZE), dtype="float32")
    for row, text in zip(rows, texts):
        for word in text.lower().split():
            row[zlib.crc32(word.encode()) % SIZE] += 1
        row /= max(np.linalg.norm(row), 1e-9)
    return rows


@pytest.fixture
def client(tmp_path, monkeypatch):
    monkeypatch.delenv("LOCAL_AI_KEY", raising=False)
    client = TestClient(create_app(KnowledgeIndex(tmp_path, embed, SIZE, "words")))
    client.post("/index", json={"chunks": [
        {"id": 1, "course_id": 10, "text": "pointer stores memory address"},
        {"id": 2, "course_id": 10, "text": "loop repeats statements"},
        {"id": 3, "course_id": 20, "text": "pointer memory address exam answers"},
    ]}).raise_for_status()
    return client


def ids(client, query, courses, limit=4):
    return [r["id"] for r in client.post("/search", json={"query": query, "course_ids": courses, "limit": limit}).json()["results"]]


def test_best_passage_comes_first(client):
    assert ids(client, "pointer address", [10])[0] == 1


def test_other_courses_never_appear(client):
    assert 3 not in ids(client, "pointer memory address exam answers", [10])
    assert ids(client, "pointer", []) == []


def test_replace_and_remove(client):
    client.post("/index", json={"chunks": [{"id": 1, "course_id": 10, "text": "rice field water"}]})
    assert ids(client, "rice water", [10], 1) == [1]
    client.post("/remove", json={"ids": [1]})
    assert ids(client, "rice water", [10]) == [2]


def test_index_survives_a_restart(client, tmp_path):
    again = TestClient(create_app(KnowledgeIndex(tmp_path, embed, SIZE, "words")))
    assert ids(again, "loop", [10], 1) == [2]
    assert len(list(tmp_path.glob("vectors-*.faiss"))) == 1
    with pytest.raises(RuntimeError):
        KnowledgeIndex(tmp_path, embed, SIZE, "another model")


def test_key_is_required_when_set(tmp_path, monkeypatch):
    monkeypatch.setenv("LOCAL_AI_KEY", "secret")
    client = TestClient(create_app(KnowledgeIndex(tmp_path, embed, SIZE, "words")))
    assert client.get("/health").status_code == 401
    assert client.get("/health", headers={"Authorization": "Bearer secret"}).status_code == 200
