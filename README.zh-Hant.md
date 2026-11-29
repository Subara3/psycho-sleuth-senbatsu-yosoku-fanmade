# 選拔預測產生器（異病偵探 非官方粉絲自製）

**※本工具為粉絲自製，並非官方工具。**

[日本語](README.md)｜[English](README.en.md)

把《異病偵探》（Psycho-Sleuth／開發：PHOSEPO INC.）的 12 名病能者分成「存活」「退場」「狼人」，並把預測做成一張圖片的工具。

- 遊玩：https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/zh-hant/
- 支援語言：日本語／简体中文／繁體中文／English／한국어（依瀏覽器的語言設定自動選擇）
- 卡片有橫式與直式兩種。打開分享連結的人，可以和自己的預測比較。
- 不含本篇的劇透。預測內容只保存在使用者的裝置與分享連結裡。
- 製作圖片時，只有分組內容會送到統計用的伺服器（fanfic.subara3.com）。不會送出名字與留言。

關於這個工具，請不要向開發團隊或發行方詢問。

## 各語言的入口

貼上連結時顯示的預覽（標題、說明、圖片）會是該語言。打開後會前往工具本體。

| 語言 | 網址 |
|---|---|
| 日本語 | https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/ |
| 繁體中文 | https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/zh-hant/ |
| 简体中文 | https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/zh-hans/ |
| English | https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/en/ |
| 한국어 | https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/ko/ |

## 致開發團隊與發行方

這是因為喜歡《異病偵探》而擅自製作的工具。如果有任何派得上用場的地方，請隨意處置。包含介紹、轉載、修改、複製後作為官方工具公開在內，完全不需要聯絡作者，也不需要確認。如果願意標示作者名稱，希望能寫成「頻子（Subara3） https://subara3.com 」。

包含統計用的程式在內，需要的東西都放在這個儲存庫裡了。修改方法整理在下面的「內容與修改方法」。

反過來說，如果這個工具有任何問題，我會立刻修正或撤下。詳細內容寫在 [LICENSE.md](LICENSE.md)。

## 關於素材

角色頭像（`assets/chibi/`）使用的是開發團隊在 X 上提供的圖片。著作權屬於各權利人。
出處：https://x.com/PHOSEPO_INC/status/2123767038732833149

嵌入的預告片（YouTube）與 Steam 小工具，都是直接顯示各服務提供的內容。

## 內容與修改方法

不需要建置。把檔案直接放上去就能運作（GitHub Pages，或任何伺服器）。

| 檔案 | 用途 |
|---|---|
| `index.html` | 工具本體。畫面、文字、處理都在這一個檔案裡 |
| `assets/chibi/{id}.png` | 角色頭像（正方形 PNG，256px） |
| `ogp.png`、`ogp-*.png` | 連結的預覽圖片（1200×630，各語言一張） |
| `zh-hant/` `zh-hans/` `en/` `ko/` | 各語言的入口頁 |
| `tools/build_lang_pages.py` | 重新產生入口頁 |
| `tools/ogp.html` | 重新產生預覽圖片 |
| `server/api.php` | 接收「大家的預測」統計的程式（PHP 與 SQLite） |

### 增加角色

1. 把 `{id}.png` 放進 `assets/chibi/`。
2. 在 `index.html` 的 `CAST` **最後面**加一行（寫上各語言的名字）。請不要更動順序，分享連結與統計都依賴這個順序。
3. 打開 `tools/ogp.html`，重新產生預覽圖片。

人數改變後，之前做出的分享連結會無法開啟。卡片的版面是配合 12 人調整的，增加之後請確認橫式與直式兩種卡片。

### 修改文字

文字放在 `index.html` 的 `T`（各語言的表），以及下面的 `TX`、`TS`、`TM`。如果改了標題（`title`）或導言（`catch`、`lead1`），請用 `python tools/build_lang_pages.py` 重新產生入口頁，並用 `tools/ogp.html` 重新產生預覽圖片。

### 更改主題標籤

改寫 `index.html` 的 `TOOL_TAG`（工具的標籤，所有語言共用）與 `TAG`（遊戲名稱的標籤、官方活動的標籤）。

### 更改公開位置

換了放置的位置後，請把 `index.html` 開頭的 `og:url` 與 `og:image` 改成新的網址，再執行 `python tools/build_lang_pages.py`。

### 「大家的預測」的統計

製作圖片時，會把分組內容送到 `API_URL`。

- 停止統計：把 `index.html` 的 `API_URL` 改成 `''`。之後不會送出，也不會顯示。
- 不在畫面上顯示統計結果：把 `SHOW_STATS` 改成 `false`（目前是 `true`，以「大家的排行榜」顯示）。
- 自己架設統計：接收用的程式放在 `server/api.php`（目前運作中的那一份，放在作者的伺服器 fanfic.subara3.com）。步驟如下。
  1. 把 `api.php` 放到可以使用 PHP 8 與 SQLite（PDO）的伺服器。資料會保存在同一個位置自動建立的 `data/` 資料夾。
  2. 在 `api.php` 的 `ALLOWED_ORIGINS` 寫上工具公開的位置（例：`https://example.com`）。
  3. 把 `index.html` 的 `API_URL` 改成 `api.php` 的網址。

`api.php` 接收的只有分組內容，以及用來避免同一裝置重複計算的隨機字串。不接收名字與留言。不保存連線來源的 IP 位址，只把它轉成無法還原的短字串，用來防止過量送出。
