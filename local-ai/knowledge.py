"""Vector index of lesson passages. FAISS holds the vectors; ids and texts belong to the Laravel database."""

import json
import os
import threading
from pathlib import Path

import faiss
import numpy as np


class KnowledgeIndex:
    def __init__(self, folder, embed, size, name):
        """embed(list[str]) -> float32 array (n, size), each row of length 1. name identifies the embedding model."""
        self.folder = Path(folder)
        self.folder.mkdir(parents=True, exist_ok=True)
        self.embed = embed
        self.lock = threading.Lock()
        self.index = faiss.IndexIDMap2(faiss.IndexFlatIP(size))
        self.courses = {}  # passage id -> course id
        self.name = name

        saved = self.folder / "courses.json"
        if saved.exists():
            data = json.loads(saved.read_text(encoding="utf-8"))
            if data["model"] != name:
                raise RuntimeError(
                    f"The index was built with {data['model']}. Delete {self.folder} and run: php artisan ai:knowledge-sync --all"
                )
            self.index = faiss.deserialize_index(np.fromfile(self.folder / data["file"], dtype="uint8"))
            self.courses = {int(k): v for k, v in data["courses"].items()}

    def add(self, chunks):
        vectors = self.embed([c["text"] for c in chunks])
        ids = np.array([c["id"] for c in chunks], dtype="int64")
        with self.lock:
            self.index.remove_ids(ids)
            self.index.add_with_ids(vectors, ids)
            self.courses.update({c["id"]: c["course_id"] for c in chunks})
            self._save()

    def remove(self, ids):
        with self.lock:
            self.index.remove_ids(np.array(ids, dtype="int64"))
            for i in ids:
                self.courses.pop(i, None)
            self._save()

    def search(self, query, course_ids, limit):
        vector = self.embed([query], query=True)
        with self.lock:
            wanted = set(course_ids)
            allowed = np.array([i for i, course in self.courses.items() if course in wanted], dtype="int64")
            if not len(allowed):
                return []
            # Only passages of these courses are compared, so other courses cannot crowd them out.
            params = faiss.SearchParameters(sel=faiss.IDSelectorBatch(allowed))
            scores, ids = self.index.search(vector, min(limit, len(allowed)), params=params)
        return [{"id": int(i), "score": float(s)} for i, s in zip(ids[0], scores[0]) if i != -1]

    def _save(self):
        """The two files change together: courses.json names the vector file it belongs to."""
        old = [p for p in self.folder.glob("vectors-*.faiss")]
        number = max((int(p.stem.split("-")[1]) for p in old), default=0) + 1
        file = self.folder / f"vectors-{number}.faiss"
        faiss.serialize_index(self.index).tofile(file)
        temporary = self.folder / "courses.json.tmp"
        temporary.write_text(
            json.dumps({"model": self.name, "file": file.name, "courses": self.courses}), encoding="utf-8"
        )
        os.replace(temporary, self.folder / "courses.json")
        for p in old:
            p.unlink(missing_ok=True)
