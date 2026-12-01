# Mochimono ブランドアセット

このディレクトリは、承認された**淡いパステル・丸いシマエナガ**のロゴ、ファビコン、子ども用アバターの**原本**を置く場所です。READMEや将来のDrupalテーマで再利用するため、Drupalの未作成の `web/` ディレクトリには先回りしてファイルを置きません。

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
| `avatars/shimaenaga-ribbon.png` | 512 × 512 | Childプリセット：リボン（`ribbon`、既定） |
| `avatars/shimaenaga-scarf.png` | 512 × 512 | Childプリセット：マフラー（`scarf`） |
| `avatars/shimaenaga-beret.png` | 512 × 512 | Childプリセット：ベレー帽（`beret`） |
| `avatars/shimaenaga-flower.png` | 512 × 512 | Childプリセット：花（`flower`） |

PNGは透過を持つ**パレットPNG（RGBAに変換可能）**です。子ども用4羽は承認済みの1枚絵から個別に切り出して背景を透過し、同じ512×512へ配置しました。ロゴと子ども用アバターの表示コントラストは配置先で確認してください。

**固定キー対応表（P0）**：`ribbon` / `scarf` / `beret` / `flower`。Child Nodeの`field_avatar_key`に保存し、**固定された上記ファイルへの許可リストマッピング**で表示する。`field_card_color_key`（`pink` / `mint` / `yellow` / `lavender`）とは独立して選べる。ユーザー入力から任意パスを組み立てない。**旧設計の`rabbit` / `bear` / `apple` / `strawberry`は未実装のまま廃止**し、実データの移行は不要な前提（着手時に要確認）。

画像は512px以下でも表示できるが、特に16/32pxのファビコンと小さな切替ボタンでは視認性を実機で確認する。

## 使い方

GitHub README（リポジトリ直下）での参照例：

```md
![Mochimono ロゴ](assets/brand/logo-horizontal.png)
```

DrupalをM-03で導入した後、M-17のテーマ/UI実装で必要な原本を `web/themes/custom/` 以下のテーマ管理領域に配置し、Drupalのライブラリ/テーマ設定から参照します。この `assets/brand/` はその元データであり、**リポジトリ直下の画像がDrupal公開URLから直接見えることを前提としません**。

- ロゴ・アイコンの変更は今回の承認済みブランド画像（2026-11-21）を基準に、デザイン承認なく再生成しません。
- デザイン切替履歴は[ADR 0003](../../docs/decisions/0003-shimaenaga-avatar-brand-refresh.md)を参照します。
- 実在の子どもの写真・個人情報をブランド素材へ混ぜません。
- ブランド画像には専用の利用条件が適用されます。Markdown文書と独自コード等の適用範囲はルートREADMEを参照してください。 [画像素材の利用条件](LICENSE.md) · [リポジトリのライセンス](../../README.md#ライセンス)
- 制作経緯と再配布条件は公開前監査で確認しました。 [公開前監査の概要](../../docs/development/public-release-summary.md)
