# Selection Forecast (unofficial Psycho-Sleuth fan tool)

**This tool is fan-made. It is not an official tool.**

[日本語](README.md)｜[繁體中文](README.zh-Hant.md)

Sort the twelve Pathosync users of *Psycho-Sleuth* (developed by PHOSEPO INC.) into "Survives", "Out" and "Wolf", and turn your prediction into a single image.

- Play: https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/en/
- Languages: 日本語 / 简体中文 / 繁體中文 / English / 한국어 (picked automatically from the browser's language settings)
- Cards come in landscape and portrait. Anyone who opens a shared link can compare it with their own prediction.
- No story spoilers. Predictions are stored only on the player's device and inside the shared link.
- When an image is made, only the sorting result is sent to the server that collects the totals (fanfic.subara3.com). Names and comments are not sent.

Please do not contact the developers or publishers about this tool.

## Entry pages by language

Links to these pages show their preview (title, description and image) in that language. Opening one takes you to the tool itself.

| Language | URL |
|---|---|
| 日本語 | https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/ |
| 繁體中文 | https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/zh-hant/ |
| 简体中文 | https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/zh-hans/ |
| English | https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/en/ |
| 한국어 | https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/ko/ |

## To the developers and publishers

I made this on my own initiative because I love *Psycho-Sleuth*. If any part of it is useful to you, please treat it however you see fit. That includes introducing it, reposting it, modifying it, and copying it to publish as an official tool. There is no need to contact the author or check anything first. If you credit the author, I would be glad if you wrote “頻子 (Subara3) https://subara3.com”.

Everything required, including the program that collects the totals, is in this repository. How to change things is described under "What is inside and how to change it" below.

Conversely, if anything about this tool is a problem, I will fix it or take it down right away. The details are in [LICENSE.md](LICENSE.md).

## About the material

The character icons (`assets/chibi/`) are images the development team shared on X. Their copyright belongs to the respective rights holders.
Source: https://x.com/PHOSEPO_INC/status/2123767038732833149

The embedded trailer (YouTube) and Steam widgets are shown exactly as those services provide them.

## What is inside and how to change it

There is no build step. Put the files on any host (GitHub Pages or your own server) and it works.

| File | Role |
|---|---|
| `index.html` | The tool itself. The screen, text and logic are all in this one file |
| `assets/chibi/{id}.png` | Character icons (square PNG, 256px) |
| `ogp.png`, `ogp-*.png` | Link preview images (1200×630, one per language) |
| `zh-hant/` `zh-hans/` `en/` `ko/` | Entry pages by language |
| `tools/build_lang_pages.py` | Rebuilds the entry pages |
| `tools/ogp.html` | Rebuilds the preview images |
| `server/api.php` | The program that receives the "everyone's forecast" totals (PHP and SQLite) |

### Adding a character

1. Put `{id}.png` in `assets/chibi/`.
2. Add one line at the **end** of `CAST` in `index.html`, with the name in each language. Do not change the order: shared links and the totals depend on it.
3. Open `tools/ogp.html` and rebuild the preview images.

Changing the number of characters makes previously shared links stop opening. The card layout was tuned for twelve, so check both the landscape and portrait cards afterwards.

### Changing the text

The text is in `T` (one table per language) in `index.html`, and in `TX`, `TS` and `TM` below it. If you change the title (`title`) or the intro (`catch`, `lead1`), rebuild the entry pages with `python tools/build_lang_pages.py` and the preview images with `tools/ogp.html`.

### Changing the hashtags

Edit `TOOL_TAG` (the tool's tag, shared by all languages) and `TAG` (the game's tag and the official event tags) in `index.html`.

### Moving the site

After moving it, update `og:url` and `og:image` at the top of `index.html` to the new URL, then run `python tools/build_lang_pages.py`.

### The "everyone's forecast" totals

When an image is made, the sorting result is sent to `API_URL`.

- To stop collecting: set `API_URL` in `index.html` to `''`. Nothing is sent or shown after that.
- To hide the totals from the page: set `SHOW_STATS` to `false` (it is `true` now, and the totals are shown as "Everyone's ranking").
- To host the totals yourself: the receiving program is in `server/api.php` (the copy currently running is on the author's server, fanfic.subara3.com).
  1. Put `api.php` on a server with PHP 8 and SQLite (PDO). The data is saved in a `data/` folder that is created automatically next to it.
  2. Add the address where the tool is published (for example `https://example.com`) to `ALLOWED_ORIGINS` in `api.php`.
  3. Change `API_URL` in `index.html` to the URL of your `api.php`.

`api.php` receives only the sorting result and a random string used to avoid counting the same device twice. It does not receive names or comments. The connecting IP address is not stored; only a short string that cannot be turned back into the address is kept, to prevent flooding.
