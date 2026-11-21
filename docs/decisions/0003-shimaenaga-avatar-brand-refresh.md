# ADR 0003：ブランド画像とChildアバターをシマエナガに統一

- **状態**：採用（デザイン・ファイル差し替え。Drupal実装・ブラウザ検証は未実施）
- **日付**：2026-11-21
- **関連**：[要件定義](../requirements/requirements.md) / [UI設計](../design/screens/ui/p0-ui-design-system.md) / [ER図](../design/database/er-diagram.md) / [ブランド画像](../../assets/brand/README.md)

## 背景

P0の初期設計では、Childの固定アバターを「うさぎ・くま・りんご・いちご」（キー：`rabbit/bear/apple/strawberry`）としていた。その後、ロゴのマスコットと見た目を統一するため、**淡いパステルのシマエナガを4種類**にすることを承認した。ロゴは羽が3本あるように見えないよう**左右2枚の羽のうち右側でバインダーを保持**する構図とし、体の輪郭は滑らかな丸型、質感は柔らかく少しだけ手描き風へ調整した。

## 決定

1. **Childアバターの4択（P0）**を`ribbon`（リボン）／`scarf`（マフラー）／`beret`（ベレー帽）／`flower`（花飾り）に統一する。初期値は**`ribbon`**。
2. 原本は`assets/brand/avatars/shimaenaga-{ribbon,scarf,beret,flower}.png`。シートから個別切り出し、**背景透過512×512 PNG**として保存する。
3. Child Nodeの`field_avatar_key`に保存するのは**上記4つの固定キー**だけ。画面表示はこれらのPNGへの許可リストマッピングとし、外部画像URL・アップロード・任意パスは受け付けない。
4. Childの**カード背景色は独立**した`field_card_color_key`（`pink/mint/yellow/lavender`、既定`pink`）を維持する。4種のアバターと4色の組み合わせは自由。
5. メイン・横長ロゴ、アイコン/faviconsは**承認済みの新しい淡いシマエナガ絵柄に置換**する。既存ファイル名は変えず、参照先（README等）もそのまま動く。
6. 旧`rabbit/bear/apple/strawberry`は**未実装時点の設計値を廃止**したもので、通常のデータマイグレーションは不要。ただし、M-04着手時に既存のChild実データやConfigがまだないことを再確認する。
7. ワイヤーフレーム画像は**画面配置の参考**として残し、描かれた旧動物・果物を実装要件としない。最新仕様はMarkdownを優先する。

## ファイルと用途

- `assets/brand/logo-main.png`：1536×1024、メインロゴ。
- `assets/brand/logo-horizontal.png`：2400×800、ヘッダー/README用。
- `assets/brand/icons/favicon.ico`：16/32/48/64px、ブラウザ用。
- `assets/brand/icons/favicon-{16,32,48,192,512}.png`、`apple-touch-icon-180.png`：各用途に合わせた透過PNG。
- `assets/brand/avatars/shimaenaga-*.png`：4種類のChildアイコン（512×512、透過）。

## 実装で確認すること

- [ ] M-04：4択の許可リスト・既定値・旧キー拒否・欠損時の安全なフォールバック。
- [ ] M-08：Childフォームでアバター4択と背景4色を独立して選択/保存できる。
- [ ] M-12：SCR-002のカードに名前＋選択アバター/色を表示し、人数に応じ可変グリッドで折り返す。
- [ ] M-17：Drupalテーマにブランド原本を配置して参照し、ファビコン16/32pxとアイコンの縮小時視認性・文字コントラスト・アクセシブル名を実ブラウザで確認する。
- [ ] 実際の画像ファイルやDrupalのUIが正常動作したことを、この設計更新のみで「試験済み」と記載しない。
