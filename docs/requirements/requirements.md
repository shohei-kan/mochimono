# 要件定義 — Mochimono Drupal版

**状態：要件・画面方針確定／実装・受け入れテスト未実施（2026-11-20）**。

関連：[README](../../README.md) / [画面設計（Q1〜Q16正本）](../design/screens/screen-design.md) / [アーキテクチャ](../design/architecture.md) / [DB・ER図](../design/database/er-diagram.md) / [実装計画](../development/implementation-plan.md)

## 1. 目的・対象

子どもが学校・学童などの持ち物を自分でチェックでき、家族がパターンを管理できるスマホ中心のWebアプリを作る。Drupal 11・PHP・Twig・Entity API・Form API・Ajax・権限制御を学び、GitHubで再現可能な成果物を優先する。

**利用者**：管理者が作成する家族用Drupal Userでログインした保護者と子ども。同じ家族内では1つのUserを共有する。ChildはログインUserではなくプロフィール。**別のDrupal User間はデータを共有しない**。

**前提**：管理者だけがUserを発行する。公開セルフ登録は無効化する。デモの一般公開やAWSホスティングは今期の必須条件ではない。

## 2. ロールと認可

| 対象 | できること | 禁止事項 |
| --- | --- | --- |
| 匿名 | ログイン画面の閲覧 | Child/Pattern/Item、設定、チェックの閲覧・変更 |
| 家族用User（認証済み） | 自分のChild/Pattern/Itemの表示・管理、チェック・ログアウト | 別Userのデータの一覧・直接URL・Ajax・参照候補・編集・削除 |
| サイト管理者 | 標準Drupal User管理、テストUserの発行・管理 | 実データのGit登録。管理権限を家族用Userに付与しない |

家族共有Userには子ども専用の権限レベルは存在しない。「おうちの人の せってい」はUIの分離でありPIN・保護者認証ではない。

## 3. MVPの範囲

| 優先度 | 範囲 | 備考 |
| --- | --- | --- |
| **P0** | User認証、Child/Pattern/Item CRUD、Childのプリセット（シマエナガの装飾4種／背景4色）、選択・前回Pattern、Ajaxチェック、進捗と全件完了、設定管理画面、削除確認と連鎖、所有権、DDEVローカル環境、テスト・ドキュメント | まずGitHub-public-readyなコード |
| **P1** | 選択Patternのみ手動一括チェック解除と確認画面、Pattern/Itemのプリセットアイコン選択UI、細かな装飾 | P0完成後に着手 |
| **P2** | Patternを別Childへコピー、Itemの手動並べ替え | 時間があれば |
| **対象外** | React / DRF / 単独REST API、公開セルフ登録、子どもごとのログイン、日次履歴、自動リセット、ユーザーの画像アップロード、外部サービス・公開デモ | MVPを短期間に限定 |

### 主要ユースケース

1. 管理者がテスト用のDrupal Userを作成し、家族がログインする。
2. 子どものカードを選び、前回利用Patternまたは初回の登録順先頭のPatternを開く。
3. Patternタブを切り替え、持ち物の行全体を押して状態を保存する。
4. 進捗を確認し、全件完了なら同じ画面に「ぜんぶ できた！」を見る。
5. 設定ハブで子ども・Pattern・Itemを追加／編集／削除し、元のチェック画面へ戻る。

## 4. 機能要件

| ID | 機能 | 受け入れ動作（要約） | 優先度 |
| --- | --- | --- | --- |
| FR-001 | 認証・ログアウト | Drupal標準ログイン・Session。未認証は非公開データにアクセス不可。ログアウトは設定のみ | P0 |
| FR-002 | Child CRUD | 自UserのChildを追加・一覧・名前変更・アイコンと背景色の編集・削除できる | P0 |
| FR-003 | Pattern CRUD | 自UserのChildに属するPatternを追加・一覧・名前変更・削除できる | P0 |
| FR-004 | Item CRUD | 自UserのPatternに属するItemを追加・一覧・名前変更・削除できる | P0 |
| FR-005 | 子ども選択 | ログイン後は独立したカード型Child選択画面。名前・アイコン・背景色を可変グリッドで表示 | P0 |
| FR-006 | Pattern選択・記憶 | チェック画面の横並びタブ。前回Patternを子どもごとに記憶、履歴なしなら登録順最初 | P0 |
| FR-007 | チェックと保存 | 行全体を操作可能にし、Drupal Form API Ajaxで希望する真偽値を操作ごとに保存 | P0 |
| FR-008 | 進捗・完了 | チェック数/総数、進捗バー、1件以上の全件完了時に同一画面でメッセージ | P0 |
| FR-009 | 設定ハブと管理操作の分離 | Child/Pattern/Itemの3メニュー。子ども向け画面にCRUD/ログアウトを直接配置しない | P0 |
| FR-010 | 管理対象・戻り先 | 設定入場時のChild/Patternを初期選択。管理対象は変更可、チェック戻り元は別に固定 | P0 |
| FR-011 | CRUD完了後の遷移 | 追加・編集・削除の成功後は操作した管理一覧へ戻り、失敗時はフォームに留まる | P0 |
| FR-012 | 削除確認・連鎖削除 | 対象と関連件数を表示し確認後のみ削除。Child→Pattern→Item、Pattern→Itemを明示的に削除 | P0 |
| FR-013 | 所有権・参照関係 | URL・一覧・フォーム・Ajax・参照候補から別Userの情報を拒否。Pattern.uid = Child.uidを検証 | P0 |
| FR-014 | 名前の検証 | trim後1〜30文字、Child名はUser内、Pattern名はChild内、Item名はPattern内で重複不可 | P0 |
| FR-015 | 安全な初期・空状態 | Child/Pattern/Item 0件、削除済み戻り元、保存失敗を案内し、0/0は未完了 | P0 |
| FR-016 | Drupal管理者のUser発行 | 管理者が標準管理画面で家族用Userを発行。一般利用者の公開登録は不可 | P0 |
| FR-017 | 手動チェック一括解除 | 設定下のItem管理から選択Patternだけ全解除し、対象・件数を確認する | P1 |
| FR-018 | アイコン選択 | Pattern/Itemの保存済み`icon_key`からプリセットを選択・表示できる | P1 |
| FR-019 | Patternコピー | 自Userの別Childに名前を付けてコピー。独立したItemは未チェックで作成 | P2 |
| FR-020 | Item並び替え | 管理画面で並び順を変更・永続化。チェック操作では順序不変 | P2 |
| FR-021 | Childのプリセット選択 | リボン・マフラー・ベレー帽・花のシマエナガ固定アイコン4種とピンク・ミント・イエロー・ラベンダーの背景色4種をChildごとにP0で選択・保存・表示する | P0 |

### 4.1 入力・データ規則

- Child/PatternはDrupal Node bundle（`child`/`pattern`）、Itemは`mochimono_item` Content Entity。
- Item自体に`uid`は設けない。Item→Pattern→Child→Userで所有者を決定し、Pattern.uidとChild.uid一致を要求する。
- 同じ名前の許容範囲は**Child = User単位、Pattern = Child単位、Item = Pattern単位**。編集時は自分自身を重複判定から除外。P0では前後の余分な空白を除去して完全一致で比較する。
- `is_checked`は新規時`FALSE`、`position`は整数で初期表示順に利用。P0でチェックを付けても表示順は変わらない。
- **ChildはP0**で`field_avatar_key`（`ribbon`/`scarf`/`beret`/`flower`、初期値`ribbon`）と`field_card_color_key`（`pink`/`mint`/`yellow`/`lavender`、初期値`pink`）を必須・単一値の`list_string`として保持。4択の許可外キーはサーバーで保存拒否。表示時に欠損・未知値があれば安全な既定値を使う。
- **Pattern/Itemの**`icon_key`はP0からフィールドとして持ち、既定は`other`。**選択UIはP1**で、Childとは別。
- プリセット画像は[承認済み4羽の透過PNG](../../assets/brand/README.md)への固定マッピングを使い、背景はCSSトークンにマッピングする。ロゴ・ファビコンも同一ブランド素材で統一する。ユーザーによる画像アップロードや任意HEX指定は作らない。
- Patternを別Childへ付け替える操作、Itemを別Patternへ付け替える操作はP0で提供しない。
- 削除はDrupal Entity API側で連鎖処理する。Nodeの参照フィールドのみでSQLの`ON DELETE CASCADE`が働くとは想定しない。
- 名前の並行登録による競合を含む制約強制方法は実装時にテストし、担保できない条件を「保証済み」と表記しない。

### 4.2 画面動作の詳細

- **Q1〜Q16は[screen-design.md](../design/screens/screen-design.md)が正本**。特にQ1子ども独立、Q2Pattern横タブ、Q3行全体、Q4Ajax、Q5管理の分離、Q8チェック戻り元、Q9前回Pattern、Q10並び固定、Q11完了表示、Q14CRUD戻り先、Q15確認、Q16設定のログアウトをP0で実現する。
- Q12/Q13は手動リセットの**配置・確認画面仕様が確定しているだけ**で、実装はP1。
- 一覧・フォーム・参照選択・戻り先URLのすべてに認可チェックを組み込む。
- 削除済みPatternへ明示的に戻るQ8の操作では、Q9による別Patternの自動選択を**抑止**する。通常の子ども選択から入る場合は有効な前回Pattern→登録順先頭へフォールバックする。

## 5. 非機能要件

| ID | 観点 | 満たす条件・確認方法 |
| --- | --- | --- |
| NFR-001 | 環境再現 | クリーンな環境でREADME手順どおりDDEV（Drupal 11 / PHP 8.4 / PostgreSQL 16）を起動し、Composer/Drush・設定反映を再現できる（M-03実装後に確認） |
| NFR-002 | ユーザーデータ分離 | 別User・匿名から一覧、Node直接URL、Item URL、フォーム、Ajax、キャッシュ経由で閲覧・変更不可。テストで検証 |
| NFR-003 | CSRF / XSS | Drupal SessionとForm APIの検証、Twigエスケープを利用。意図的な危険入力で確認 |
| NFR-004 | データ整合性 | 参照不整合・所有者不一致・孤立Entity・重複を拒否し、削除・更新後のDBを確認 |
| NFR-005 | 操作性 | スマートフォン優先。チェック行は目安48px以上、状態を色だけに頼らず、キーボード操作可能 |
| NFR-006 | 通信失敗 | Ajaxエラー・二重送信時に未保存の成功表示を出さず、復旧可能な案内を表示 |
| NFR-007 | 設定と内容の分離 | Drupal Config ExportとComposer lockをGit管理、User・Contentの実データや秘密情報はGitに含めない |
| NFR-008 | テスト | 主な正常系・異常系・権限分離・削除・Ajax・空状態の自動テストと実ブラウザ検証を行う |
| NFR-009 | 文書保守 | 変更したFR、画面、Entity、設定、テストを同じPRで整合させ、変更理由をPR/ADRへ残す |
| NFR-010 | 公開準備 | Git公開前に秘密情報・実氏名・危険な設定・依存ライブラリ更新・ライセンスを確認する |

**想定規模（試験データの目安）**：1 UserあたりChild 2〜3件、ChildあたりPattern数件、PatternあたりItem十数件。これは性能保証値ではない。明確な応答時間SLOや負荷試験は今期は未設定。

## 6. MVP一連の受け入れ条件

- [ ] 新規セットアップした環境でDrupalが起動し、管理者が家族用Userを発行できる。
- [ ] ログイン → Child選択 → Patternタブ → Itemチェック → 進捗・完了まで通して操作できる。
- [ ] Child登録・編集でアイコン4種・背景4色を保存でき、SCR-002とSCR-003に反映される。未指定は`ribbon/pink`、不正キーは拒否される。
- [ ] SCR-002はスマホ1列、タブレット縦で基本2列、タブレット横は最大4列を目安とした**可変グリッド**で、子ども1/2/3/5人でも自然に折り返す。
- [ ] チェックはAjaxでDBに保存され、更新後・再ログイン後も状態を保持する。
- [ ] Childごとの前回Pattern記憶と削除済みPatternの例外が期待どおり動作する。
- [ ] CRUD成功後の管理一覧、設定からの元チェック画面への戻り先が区別される。
- [ ] Child削除で関連Pattern/Item、Pattern削除で関連Itemが正しく消える。別Userのデータは不変。
- [ ] 匿名・別Userから既知のID・URL・POST・Ajaxを試しても閲覧・変更できない。
- [ ] P1/P2未着手でもP0完成と判断できる（未実装機能を隠して完了としない）。
- [ ] GitHub公開前のドキュメント・秘密情報・テスト結果がそろう。

## 7. 制約・リスク・未決事項

| 項目 | 状態・対応 |
| --- | --- |
| Drupal / PHP / PostgreSQLの細かなパッチバージョン | M-03で互換性と実動作を確認し、PHP/DB/WebサーバーはDDEV設定、Drupal依存はComposer lockで再現する |
| Drupal Nodeの標準URL・Editフォームの認可 | Entity accessとNode accessを設計・テストする。認証User全員に見せる既定動作を放置しない |
| 一意性制約と並行リクエスト | Nodeの複数テーブルにまたがるスコープ一意性は単純なDB UNIQUEで済まない。P0の検証と競合テストを明示する |
| Ajaxフォーカスと操作の直列化 | Drupal Ajaxで実装し、スマホ・キーボードで確認する |
| 削除時の障害と整合性 | 明示的な削除とトランザクション・例外処理の実装を検討しテストする |
| 本番配備・一般公開 | 今期は決めない。必要になれば公開前に運用要件と脅威モデルを追加する |
