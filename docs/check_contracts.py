"""Periksa tautan lokal, inventaris dokumen dan struktur API; bukan tes Laravel."""

import re
import sys
from functools import lru_cache
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import unquote, urlsplit

import yaml  # PyYAML, hanya untuk pemeriksaan dokumentasi.

DOCS = Path(__file__).resolve().parent
ROOT = DOCS.parent


class LandingParser(HTMLParser):
    def __init__(self):
        super().__init__()
        self.ids = set()
        self.links = []
        self.h1_count = 0
        self.lang = None

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "html":
            self.lang = attrs.get("lang")
        if tag == "h1":
            self.h1_count += 1
        if "id" in attrs:
            if attrs["id"] in self.ids:
                raise ValueError(f"ID HTML duplikat: {attrs['id']}")
            self.ids.add(attrs["id"])
        self.links.extend(attrs[k] for k in ("href", "src") if k in attrs)


@lru_cache(maxsize=None)
def markdown_anchors(path):
    text = path.read_text(encoding="utf-8")
    text = re.sub(r"^(`{3,}|~{3,}).*?^\1[ \t]*$", "", text, flags=re.M | re.S)
    anchors = set()
    for heading in re.findall(r"^ {0,3}#{1,6}[ \t]+(.+)$", text, flags=re.M):
        slug = re.sub(r"[^\w -]", "", heading.strip().lower()).replace(" ", "-")
        anchor = slug
        suffix = 0
        while anchor in anchors:
            suffix += 1
            anchor = f"{slug}-{suffix}"
        anchors.add(anchor)
    return anchors


def verify():
    links = 0
    for source in [ROOT / "README.md", *DOCS.rglob("*.md")]:
        content = source.read_text(encoding="utf-8")
        for raw in re.findall(r"\[[^\]\n]*\]\(([^)\s]+)\)", content):
            url = urlsplit(raw)
            if url.scheme or url.netloc or not (url.path or url.fragment):
                continue
            target = (source.parent / unquote(url.path)).resolve() if url.path else source
            if not target.is_relative_to(ROOT) or not target.exists():
                raise ValueError(f"Tautan lokal rusak: {source.name} -> {raw}")
            if url.fragment and target.suffix == ".md" and unquote(url.fragment) not in markdown_anchors(target):
                raise ValueError(f"Anchor Markdown tidak ditemukan: {source.name} -> {raw}")
            links += 1

    for filename, lang in (("index.html", "id"), ("en.html", "en")):
        source = DOCS / "preview" / filename
        page = LandingParser()
        page.feed(source.read_text(encoding="utf-8"))
        if page.lang != lang or page.h1_count != 1:
            raise ValueError(f"Bahasa atau H1 salah: {source.name}")
        for raw in page.links:
            url = urlsplit(raw)
            if url.scheme or url.netloc:
                raise ValueError(f"Preview lokal merujuk ke luar: {raw}")
            if not url.path and url.fragment and url.fragment not in page.ids:
                raise ValueError(f"Target fokus/anchor hilang: {source.name} -> {raw}")
            if url.path and not (source.parent / unquote(url.path)).is_file():
                raise ValueError(f"Aset/tautan HTML hilang: {source.name} -> {raw}")

    def rows(name, start):
        text = (DOCS / name).read_text(encoding="utf-8")
        table = text.split(start, 1)[1].split("\n\n", 1)[0].splitlines()[2:]
        return [[cell.strip() for cell in line.strip("|").split("|")] for line in table]

    dashboards = rows("dashboards.md", "| No.")
    modules = rows("modules.md", "| Grup / ikon Lucide")
    ui = rows("components.md", "| Grup | Kunci URL")
    counts = (len(dashboards), len(modules), sum(len(r[2].split(",")) for r in modules),
              len(ui), sum(len(r[3].split(",")) for r in ui))
    if counts != (37, 40, 378, 13, 193):
        raise ValueError(f"Inventaris tidak cocok dengan baseline YATU 1.0.0: {counts}")
    if len({r[1].rsplit(' / ', 1)[-1] for r in dashboards}) != len(dashboards):
        raise ValueError("Slug dashboard duplikat")

    api = yaml.safe_load((DOCS / "api.yaml").read_text(encoding="utf-8"))
    expected = {"/me": {"get"}, "/me/preferences": {"patch"}, "/templates": {"get"},
                "/me/default-dashboard": {"put"}, "/me/favorites/{slug}": {"put", "delete"},
                "/layouts/{id}": {"get", "put"}, "/widgets/{key}": {"get"}, "/search": {"get"},
                "/notifications": {"get"}, "/notifications/{id}": {"patch"}, "/demo/rag/query": {"post"}}
    actual = {p: set(ops) - {"parameters", "description", "summary"} for p, ops in api["paths"].items()}
    if actual != expected:
        raise ValueError(f"Kombinasi path/metode API berbeda: {actual}")
    ids = [api["paths"][p][m]["operationId"] for p in expected for m in expected[p]]
    if len(set(ids)) != len(ids):
        raise ValueError("operationId duplikat")

    def check_refs(obj):
        if isinstance(obj, list):
            for value in obj:
                check_refs(value)
        if isinstance(obj, dict):
            if "$ref" in obj:
                ref = obj["$ref"]
                if not ref.startswith("#/"):
                    raise ValueError(f"Referensi nonlokal: {ref}")
                node = api
                for key in ref[2:].split("/"):
                    node = node[key.replace("~1", "/").replace("~0", "~")]
            for value in obj.values():
                check_refs(value)

    check_refs(api)
    print(f"OK: {links} tautan Markdown lokal; dua HTML; inventaris {counts}; {len(ids)} operasi, $ref lokal terurai.")


if __name__ == "__main__":
    try:
        verify()
    except (ValueError, KeyError, IndexError, OSError, yaml.YAMLError) as error:
        sys.exit(str(error))
