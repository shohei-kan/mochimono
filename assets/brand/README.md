# Mochimono ブランドアセット

このディレクトリは、承認されたシマエナガのロゴとアイコンの**原本**を置く場所です。READMEや将来のDrupalテーマで再利用するため、Drupalの未作成の `web/` ディレクトリには先回りしてファイルを置きません。

## ファイル一覧

| ファイル | 画像サイズ | 用途 |
| --- | --- | --- |
| `logo-main.png` | 1536 × 1024 | メインロゴ（背景透過） |
| `logo-horizontal.png` | 2400 × 800 | GitHub READMEやアプリのヘッダー（背景透過） |
| `icons/favicon.ico` | 16/32/48/64 px | ブラウザのファビコン |
| `icons/favicon-16.png` | 16 × 16 | 小型アイコン |
| `icons/favicon-32.png` | 32 × 32 | ブラウザなど |
| `icons/favicon-48.png` | 48 × 48 | 小型アイコン |
| `icons/favicon-192.png` | 192 × 192 | Webアプリ用アイコン |
| `icons/favicon-512.png` | 512 × 512 | 高解像度アイコン |
| `icons/apple-touch-icon-180.png` | 180 × 180 | iOSホーム画面用 |

PNGはすべてRGBA形式の背景透過画像です。画面上の可読性・コントラストは配置先で確認してください。

## 使い方

GitHub README（リポジトリ直下）での参照例：

```md
![Mochimono ロゴ](assets/brand/logo-horizontal.png)
```

DrupalをM-03で導入した後、M-17のテーマ/UI実装で必要な原本を `web/themes/custom/` 以下のテーマ管理領域に配置し、Drupalのライブラリ/テーマ設定から参照します。この `assets/brand/` はその元データであり、**リポジトリ直下の画像がDrupal公開URLから直接見えることを前提としません**。

- ロゴの画像や配色は、デザイン承認なく自動変換・再生成しません。
- 実在の子どもの写真・個人情報をブランド素材へ混ぜません。
- 画像の利用条件・リポジトリ全体のライセンスは、公開前監査（M-19）で決定します。
