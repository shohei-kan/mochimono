# AGENTS.md — Mochimono（Codex作業ルール）

**状態：開発ルール策定済み、M-05までの保存基盤を実装・検証済み**。

## 1. この文書の目的

このプロジェクトは短期間のDrupal 11アプリ制作を通じて、開発者が**PHP / Drupalのコードを読んで説明し、差分をレビューして学ぶ**ためのもの。Codexは単なるコード生成ではなく、**小さな変更と検証可能な説明**を提出する。

## 2. 作業前の必読文書

1. [requirements.md](docs/requirements/requirements.md)：何を作るか、P0/P1/P2、受け入れ条件。
2. [screen-design.md](docs/design/screens/screen-design.md)：Q1〜Q16、画面・戻り先・Ajax。
3. [architecture.md](docs/design/architecture.md)：Drupalの各層の責務・認証・認可。
4. [er-diagram.md](docs/design/database/er-diagram.md)：Node / Content Entity、所有権、重複制約、削除。
5. [implementation-plan.md](docs/development/implementation-plan.md)：着手順・ゲート。
6. [code-review.md](docs/development/code-review.md)：レビュー項目。
7. [p0-ui-design-system.md](docs/design/screens/ui/p0-ui-design-system.md)：確定ワイヤーの共通UI仕様。
8. [p0-screen-implementation-spec.md](docs/design/screens/ui/p0-screen-implementation-spec.md)：P0全8画面のCodex向け実装契約。

内容が矛盾する場合は独断で仕様を変えず、差異・影響・提案を報告する。要件変更なら関連文書を同じPRで直す。**実装都合でP1/P2をP0へ無断追加しない**。

## 3. 技術上の絶対条件

- Drupal 11 + PHP + Twig + Drupal Form API/Ajax + PostgreSQL。React/Vite/独立REST APIは作らない。
- **ローカル開発の基準はDDEV**（M-03）：`drupal11` / docroot=`web` / PHP 8.4 / `nginx-fpm` / `postgres:16`。DockerをDDEV内部で使用するが、独立したアプリ用Compose構成を追加しない。設定と互換性・動作はM-03で検証する。
- Child = `child` Node bundle、Pattern = `pattern` Node bundle、Item = `mochimono_item` 独自Drupal Content Entity。
- Itemに所有者`uid`を追加しない。`Item.pattern → Pattern.field_child → Child.uid`をたどり、`Pattern.uid === Child.uid`も検証する。
- 家族が共通Userでログインし、別Userのデータを**一覧・直接URL・フォーム・Ajax・参照候補・キャッシュ**から隔離する。
- 公開セルフ登録を無効化する。テスト用Userは管理者が作成し、標準User管理を用いる。
- チェック行全体の操作、希望する真偽値を保存、Ajax成功後に行と進捗を部分更新。チェック操作で並べ替えない。
- 子どもごとの前回PatternはDrupal Core `user.data`を第一候補とし、**選択履歴を権限の根拠にしない**。
- 管理ハブの3メニュー、設定に入る前のチェック戻り元、CRUD後に元の管理一覧へ戻るルールを守る。
- P0は一括リセット・Patternコピー・Itemドラッグ&ドロップ・モーダル・**Pattern/Itemの**アイコン選択UIを作らない。**Childのシマエナガ4種（`ribbon` / `scarf` / `beret` / `flower`）と背景色4色の選択はP0必須の例外**。Childの2フィールドをConfigで管理し、許可外キーを保存拒否する。

## 4. Drupalの実装ルール

- 独自実装は`web/modules/custom/mochimono/`中心（実際のDrupal docrootが`web`で確定した場合）。テーマの独自UIは`web/themes/custom/`に置く。
- Drupal CoreのNode編集フォーム／User認証を再実装しない。Content Entityのフィールドは`baseFieldDefinitions()`等、Drupal標準のEntity APIを用いる。
- ルート権限だけに頼らず、**Entityのview/update/delete、create、参照候補、ロード後の所有者／親子関係**を強制する。Nodeアクセスは既存の直接URLと管理UIも確認する。
- Form APIのCSRFと検証・DrupalのAjax APIを利用する。**フォーム構築・GET・Ajax描画の中でDBを更新しない**。
- 保存状態はサーバー・DBを正とし、Ajax成功前の見た目を確定状態にしない。二重送信・連打・逆順応答・通信失敗を想定する。
- Child / Pattern / Itemの削除連鎖は**明示的なEntity削除処理**と検証で実装する。NodeのReference Fieldだけで自動CASCADEになると想定しない。
- Node Config・フィールド定義・権限等はConfig Exportやモジュール設定の再現可能な形で管理する。Contentを設定エクスポートに混ぜない。
- Childの`field_avatar_key`は`list_string`の単一値（`ribbon` / `scarf` / `beret` / `flower`、既定`ribbon`）。描画は承認済みの[ブランド原本](assets/brand/README.md)の固定透過PNGとCSS色にマッピングし、未知キーを任意ファイルパスに変換しない。旧`rabbit/bear/apple/strawberry`は採用しない。
- 実装時は依存性注入・疎結合・明瞭なメソッド名を優先。複雑な独自仕組みをDrupal標準機能より優先しない。
- PHPコードはDrupal Coding Standardsに従う。ドキュメントのkebab-case命名規約をPHPクラス・Drupal機械名へ機械的に適用しない。

## 5. 作業の大きさと変更範囲

- **1Issue／1PRは原則1機能または1段階**。多数機能の一括生成を避ける。
- 作業開始時に対象FR・SCR・ファイル・必要なテストを短く宣言する。
- 関係のないファイルを変更しない。他のプロジェクトのファイルは触らない。
- 破壊的操作、認証・権限の緩和、外部公開設定、DB全削除、既存履歴の書き換えは**事前承認が必要**。
- GitHubリポジトリ作成・push・PRマージはユーザーから明示的な指示があるときだけ行う。

## 6. セキュリティ・プライバシー

- `.env`実値、秘密鍵、パスワード、セッショントークン、DBダンプ、実在する子どもの氏名をコード・ドキュメント・ログ・テスト・Issue・PRへ入れない。
- テストには架空のUserと子ども名を使用。実アカウントの情報をシードしない。
- 権限のない対象へのアクセスは拒否する。セキュリティ上重要な一覧・参照・Ajaxの結果はユーザーごとに隔離し、キャッシュの漏れにも注意する。
- UI上の「おうちの人の せってい」は誤操作防止であり、**子どもだけのアクセスを技術的に防ぐ役割を持たない**。
- 表示する文字列はTwigの自動エスケープを尊重し、手動で無条件のraw出力をしない。

## 7. テストと完成報告

各作業の終了時に、必ず次の形式で報告する。

1. **実装した範囲**：対象FR/SCR、変更ファイル（相対パス）、変更目的。
2. **処理の説明**：入力例 → Route/Controller/Form → Entity/DBの値 → レスポンスを順に示す。Drupal標準処理と独自実装を分ける。
3. **認可の検証**：自User／他User／匿名／不正なChild-Pattern紐付け／URL直打ちの扱い。
4. **テスト結果**：実行したコマンド、成功・失敗件数、実行できないものと理由。未実行を成功扱いしない。
5. **リスク・残作業**：既知の制約、今後のテスト、Docs更新、レビューしてほしい差分。

コード変更時は、変更範囲の自動テストと[CIガイド](docs/development/ci-guide.md)の共通検証をDDEVで実行する。PR作成後は最新コミットの `quality-check` を確認してからマージを判断する。失敗時は最初の失敗Stepを特定し、ローカルで再現して修正する。検証の失敗を無視する設定を追加しない。

CIのトークンは必要最小限の権限とし、外部Actionは公式リリースの完全なコミットSHAで固定する。PR入力をシェルに直接展開せず、PRの検査には `pull_request` を使う。検証には架空データだけを使用する。

可能な限り自動テストを伴わせる。レビュー依頼時は[code-review.md](docs/development/code-review.md)のチェック項目を対応づける。

## 8. 完了の定義

対象の受け入れ条件が満たされ、該当する権限テストが通り、変更差分がレビューされ、必要文書が更新されたときにのみ「完了」。**設計済み・実装済み・動作確認済みを区別**する。