"""言語ごとの入口ページ（zh-hans/ zh-hant/ en/ ko/）を作り直す。

入口ページの役目は、リンクを貼ったときのプレビュー（題名・説明・画像）を
その言語で出すことだけ。開くとすぐ、ツール本体（1つ上の index.html）へ移る。

index.html の題名や導入文を変えたら、これを実行して入口ページも作り直す。

    python tools/build_lang_pages.py
"""
import html
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SRC = (ROOT / "index.html").read_text(encoding="utf-8")

# ツールの言語コード → (フォルダ名, html の lang, og:locale)
PAGES = {
    "zhs": ("zh-hans", "zh-Hans", "zh_CN"),
    "zht": ("zh-hant", "zh-Hant", "zh_TW"),
    "en": ("en", "en", "en_US"),
    "ko": ("ko", "ko", "ko_KR"),
}

BASE = re.search(r'<meta property="og:url" content="([^"]+)"', SRC).group(1)


def strings(lang):
    """index.html の文言の表から、その言語の文字列を取り出す。"""
    head = "T.ko = {" if lang == "ko" else f"\n{lang}:{{"
    block = SRC[SRC.index(head):]
    block = block[: block.index("\n},") if "\n}," in block[:6000] else 6000]

    def pick(key):
        return re.search(rf"\b{key}:'((?:[^'\\]|\\.)*)'", block).group(1)

    return {k: pick(k) for k in ("title", "title_sub", "game", "tag", "catch", "lead1")}


def plain(text):
    text = re.sub(r"<br\s*/?>", " ", text)
    return re.sub(r"<[^>]+>", "", text).strip()


def build(lang):
    folder, htmllang, locale = PAGES[lang]
    s = strings(lang)
    title = f"{s['title']}｜{s['game']} {s['tag']}"
    e = lambda v: html.escape(v, quote=True)
    page = f"""<!doctype html>
<html lang="{htmllang}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{e(title)}</title>
<meta name="description" content="{e(plain(s['lead1']))}">
<meta property="og:title" content="{e(title)}">
<meta property="og:description" content="{e(plain(s['catch']))}">
<meta property="og:type" content="website">
<meta property="og:url" content="{BASE}{folder}/">
<meta property="og:image" content="{BASE}ogp-{folder}.png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:site_name" content="{e(s['title'])}（{e(s['title_sub'])}）">
<meta property="og:locale" content="{locale}">
<meta name="twitter:card" content="summary_large_image">
<script>location.replace('../' + location.search + location.hash);</script>
<style>body{{margin:0;padding:24px;background:#0a0d13;color:#f2f5f7;font-family:sans-serif}}a{{color:#3be8c4}}</style>
</head>
<body>
<p><a href="../">{e(s['title'])}</a></p>
</body>
</html>
"""
    out = ROOT / folder / "index.html"
    out.parent.mkdir(exist_ok=True)
    out.write_text(page, encoding="utf-8", newline="\n")
    return out


if __name__ == "__main__":
    for lang in PAGES:
        print("wrote", build(lang).relative_to(ROOT).as_posix())
