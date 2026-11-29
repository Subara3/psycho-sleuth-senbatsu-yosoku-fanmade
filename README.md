# 選抜予測メーカー（病能探偵 非公式ファンメイド）

**※このツールはファンメイドです。公式のツールではありません。**

[繁體中文](README.zh-Hant.md)｜[English](README.en.md)

『病能探偵』（Psycho-Sleuth／開発：PHOSEPO INC.）の12人の病能者を「生き残る」「脱落する」「人狼」に振り分けて、予測を1枚の画像にするツールです。

- 遊ぶ：https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/
- 対応言語：日本語／简体中文／繁體中文／English／한국어（ブラウザの言語設定から自動で選びます）
- カードは横長・縦長から選べます。共有リンクを開いた人は、自分の予測と比べられます。
- 本編のネタバレは含みません。予測の内容は、お使いの端末と共有リンクの中に保存されます。
- 画像を作ると、振り分けの内容だけが集計用のサーバー（fanfic.subara3.com）に送られます。名前・ひとことは送りません。

このツールについて、開発チームや販売元に問い合わせるのはご遠慮ください。

## 言語ごとの入口

リンクを貼ったときのプレビュー（題名・説明・画像）が、その言語で出ます。開くとツール本体に移ります。

| 言語 | URL |
|---|---|
| 日本語 | https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/ |
| 繁體中文 | https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/zh-hant/ |
| 简体中文 | https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/zh-hans/ |
| English | https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/en/ |
| 한국어 | https://subara3.github.io/psycho-sleuth-senbatsu-yosoku-fanmade/ko/ |

## 開発チーム・販売元のみなさまへ

『病能探偵』が好きで、勝手に作らせていただいたツールです。もしお役に立つところがありましたら、どのように扱っていただいても差し支えありません。紹介、転載、改変、複製して公式のツールとして公開することも含めて、作者への連絡や確認は一切必要ありません。作者名を表示していただける場合は、「頻子（Subara3） https://subara3.com 」としていただけると嬉しいです。

集計用のプログラムも含めて、必要なものはすべてこのリポジトリに置いてあります。直し方は、下の「中身と直し方」にまとめました。

反対に、このツールに問題がありましたら、すぐに直すか取り下げます。くわしくは [LICENSE.md](LICENSE.md) に書いています。

## 素材について

キャラクターのアイコン（`assets/chibi/`）は、開発チームが X で「ご希望の方はご自由にお使いください！」と配布している画像を使用しています。著作権は各権利者に帰属します。
配布元：https://x.com/PHOSEPO_INC/status/2123767038732833149

埋め込んでいるトレーラー（YouTube）と Steam のウィジェットは、それぞれのサービスが配信しているものをそのまま表示しています。

## 中身と直し方

ビルドは不要です。ファイルをそのまま置けば動きます（GitHub Pages、または好きなサーバー）。

| ファイル | 役目 |
|---|---|
| `index.html` | ツール本体。画面・文言・処理がすべてこの1つに入っています |
| `assets/chibi/{id}.png` | キャラクターのアイコン（正方形の PNG、256px） |
| `ogp.png`、`ogp-*.png` | リンクのプレビュー画像（1200×630、言語ごと） |
| `zh-hant/` `zh-hans/` `en/` `ko/` | 言語ごとの入口ページ |
| `tools/build_lang_pages.py` | 入口ページを作り直す |
| `tools/ogp.html` | プレビュー画像を作り直す |
| `server/api.php` | 「みんなの予測」の集計を受け取るプログラム（PHP と SQLite） |

### キャラクターを足す

1. `assets/chibi/` に `{id}.png` を置きます。
2. `index.html` の `CAST` の**末尾**に1行足します（各言語の名前を書きます）。並び順は変えないでください。共有リンクと集計が、この順番に頼っています。
3. `tools/ogp.html` を開いて、プレビュー画像を作り直します。

人数が変わると、それまでに作られた共有リンクは開けなくなります。カードの配置は12人に合わせて調整してあるので、足したあとは横長・縦長の両方を見て確かめてください。

### 文言を直す

`index.html` の `T`（言語ごとの表）と、その下の `TX`・`TS`・`TM` に入っています。題名（`title`）や導入文（`catch`・`lead1`）を変えたら、`python tools/build_lang_pages.py` で入口ページを、`tools/ogp.html` でプレビュー画像を作り直してください。

### ハッシュタグを変える

`index.html` の `TOOL_TAG`（ツールのタグ。全言語で共通）と `TAG`（ゲーム名のタグ、公式企画のタグ）を書き換えます。

### 公開先を変える

置く場所を変えたら、`index.html` の先頭にある `og:url` と `og:image` を新しい URL に直し、`python tools/build_lang_pages.py` を実行してください。

### 「みんなの予測」の集計

画像を作ったときに、振り分けの内容を `API_URL` へ送っています。

- 集計をやめる：`index.html` の `API_URL` を `''` にします。送信も表示も行われなくなります。
- 集計結果を画面から隠す：`SHOW_STATS` を `false` にします（いまは `true` で、「みんなのランキング」として出しています）。
- 集計先を自分たちで持つ：受け取り側のプログラムは `server/api.php` に置いてあります（いま動いているものは、作者のサーバー fanfic.subara3.com に置いています）。手順は次のとおりです。
  1. PHP 8 と SQLite（PDO）が使えるサーバーに `api.php` を置きます。データは、同じ場所に自動で作られる `data/` フォルダに保存されます。
  2. `api.php` の `ALLOWED_ORIGINS` に、ツールを公開している場所（例：`https://example.com`）を書きます。
  3. `index.html` の `API_URL` を、置いた `api.php` の URL に書き換えます。

`api.php` が受け取るのは、振り分けの内容と、同じ端末の二重集計を防ぐためのランダムな文字列だけです。名前・ひとことは受け取りません。接続元の IP アドレスは保存せず、元に戻せない短い文字列に変えたものだけを、送りすぎを防ぐために使います。
