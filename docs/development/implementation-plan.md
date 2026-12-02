# Mochimono Drupal版 実装計画（Codex + 人間レビュー）

**状態：M-05・CI-01はmainに反映済み。mainへのpushと手動実行によるCIの成功を確認済み**。

関連：[要件](../requirements/requirements.md) / [画面](../design/screens/screen-design.md) / [構成](../design/architecture.md) / [DB](../design/database/er-diagram.md) / [レビュー](code-review.md) / [Codexルール](../../AGENTS.md)

## 1. 開発方針

- まず**P0の再現性・所有権・チェックの信頼性・テスト**を完成させる。P1/P2の実装は後回し。
- Codexへ小さな単位で実装を依頼し、開発者が**実コードとデータの流れを説明できる**状態にする。
- Issueは変更するFR・SCR、期待する動作、失敗条件、テストを明示する。**1Issue / 1PRは原則1機能**。
- 実装中の仕様変更はdocsへ戻す。コードのために重要なセキュリティ要件を下げない。
- リポジトリ作成・push・PRマージはユーザーの明示指示がある時だけ。設計文書はGitHubに反映済み。DDEV・Drupal開発環境、Child・PatternのNode定義、Itemの保存基盤（M-05）、CI（CI-01）を実装済み。家族間のアクセス制御とアプリケーション画面は今後の実装対象。

## 2. 実装フェーズ

| Phase | 内容 | 対象FR/SCR | 完了ゲート |
| --- | --- | --- | --- |
| **0** | GitHub・ローカル準備、文書・`.gitignore`・ライセンス | 共通 | 文書リンク・秘密情報チェック、リポジトリ管理方針の確認 |
| **1** | **DDEV**、Drupal 11、PHP 8.4、Nginx + PHP-FPM、Composer、Drush、PostgreSQL 16 + `pg_trgm` | NFR-001/007 | クリーンな環境で起動・Drupalインストール・設定反映可能 |
| **2** | カスタムモジュール骨格、Child/Pattern Node bundle・Childプリセット2フィールド・Item Entity、Config Export | FR-002/003/004/013/014/021 | Entity定義が認識され、参照・制約・権限の基礎テストが通る |
| **3** | User認証・権限分離、Child/Pattern/Item CRUDと削除連鎖・確認 | FR-001〜004/011〜016 | 自Userの操作可能、別Userは直接URL/POST/候補からアクセス不可 |
| **4** | 子ども選択（可変グリッド・プリセット表示）・設定ハブ・管理対象引き継ぎ・戻り先・前回Pattern | FR-005/006/009/010/015/021 | Q1/Q2/Q5〜Q9/Q14/Q16の遷移と空状態の検証が通る |
| **5** | 行全体チェック・Drupal Form API Ajax・進捗・完了表示 | FR-007/008 | 保存・通信失敗・連打・並び固定・0件・全件完了の検証が通る |
| **6** | レスポンシブUI・アクセシビリティ・全体結合テスト | NFR-002〜006/008 | スマホとキーボードで利用でき、既知IDの越権操作不可 |
| **7** | README起動手順・コードレビュー・公開前監査 | NFR-007/009/010 | クリーン再現、テスト結果、依存・秘密情報の監査済み |
| **P1** | 手動リセット・確認、Pattern/ItemのプリセットアイコンUI | FR-017/018 | P0への回帰がない |
| **P2** | Patternコピー、Item並び替え | FR-019/020 | コピー先の分離、順序の永続化、所有権テストが通る |

フェーズは順番の目安。**認可とテストはPhase 2から横断して追加**し、Phase 6まで放置しない。

## 3. 各フェーズの具体的な作業

### Phase 0 — リポジトリと文書

- [ ] GitHub Privateリポジトリの名前・初期化方針をユーザーと確認して作成。
- [ ] [READMEで指定した正本文書](../../README.md#12-設計開発ドキュメント)を登録し、リンクを検証。
- [ ] `.gitignore`、`.env.example`（ダミー値のみ）、ライセンスの採用可否を決める。
- [ ] Issue・PR・ブランチ・コミット・更新履歴の基本ルールを設定。
- [ ] Git authorのメール公開設定とシークレットの履歴混入を確認。

### Phase 1 — DDEV / Drupal

- [ ] Mac M1のDocker・DDEVを確認し、`drupal11`・docroot=`web`・`nginx-fpm`・PHP 8.4・DB`postgres:16`を初期設定として構成・検証する。
- [ ] DDEV経由のComposerでDrupal 11のサポートされた組み合わせを導入し、`composer.lock`を固定する。
- [ ] PostgreSQL 16で`pg_trgm`を有効化し、`ddev psql`で検証する。DBの種類とバージョンは初期作成前に決める。
- [ ] PHP拡張・Web docroot・Drupal `settings.php`の安全な配置を整える。
- [ ] `ddev start`・`ddev launch`でWebに到達し、`ddev composer`・`ddev drush`、XdebugのON/OFF、VS Codeブレークポイントを検証する。
- [ ] `.ddev/config.yaml`等の共有設定だけGit管理し、秘密値・個人設定・DB実データは除外。独立したアプリ用Docker Composeは作らない。
- [ ] 管理者ログイン、Userのセルフ登録禁止、基本権限を設定する。
- [ ] `ddev describe`・`ddev psql`等で構成を実測し、**初期化から設定復元までのコマンドを[ローカル開発ガイド](local-development.md)へ記録**する（未実測を成功扱いしない）。

### Phase 2 — Entityと認可の基礎

- [ ] `mochimono`モジュール骨格、`child`/`pattern` Node bundle、`field_child`/`field_icon_key`、Childの`field_avatar_key`（`ribbon/scarf/beret/flower`、既定`ribbon`）/`field_card_color_key`（4色・既定`pink`）をConfigで定義。
- [ ] **FR-021**：Child登録・編集のアイコン/カード色キーを許可リストで検証し、SCR-002/003と矛盾しない表示・フォールバックをテストする。
- [x] M-05の `mochimono_item` Content Entityを定義。ID・UUIDと持ち物名ラベル、Pattern参照、チェック状態、表示順、アイコンキー、作成・更新日時を持つ。
- [x] Composerの開発用依存関係として `drupal/core-dev` を固定し、PHPUnitのKernelテストを追加した。実行手順は[ローカル開発ガイド](local-development.md#m-05の開発用依存関係とkernelテスト)を参照。
- [x] M-05の新規モジュール導入と、M-04相当の設定・データから11101を呼ぶ経路をDDEVのPostgreSQLでKernel検証した（3件・198 assertions）。新規導入経路では `path` と `path_alias` の自動導入、更新経路では既存Child・Patternの保持を確認した。
- 実サイトでの更新ランナー経由の確認とバックアップ復元テストは未実施。実サイトの更新前にバックアップを用意し、適用予定の更新と既存データを確認する。M-06で所有権、M-10で名前trim・重複防止とItem CRUD、M-15でAjaxチェックを検証する。
- **CI-01（M-05 → CI-01 → M-06）**：既存DDEV設定で品質検証を自動化するワークフローを実装し、同じ検証をローカルで実行済み。PR #42のGitHub-hosted Runnerでクリーン起動と追加コミットによる再実行を確認した。PHP lintとPHPUnitの意図的な失敗を検出し、検証用コード削除後に全Stepが成功した（Kernelテスト3件・198アサーション）。mainへのpushとmainでの手動実行で、`quality-check` と全ステップの成功を確認済み。mainのブランチ保護と必須チェック（`quality-check`）の登録は公開後に実施予定。以降の機能でも品質検証基盤として使う。[マージ前のCI検証結果](ci-guide.md#5-pr-42のマージ前検証と失敗の調査) · [mainでのCI検証結果](ci-guide.md#8-検証状況と今後の拡張)
- [ ] 所有者判定の共通サービスと、Child/Pattern/Itemのview/update/delete/createアクセスを実装。
- [ ] Itemに`uid`を追加しない。Pattern.uidとChild.uid一致を検証する。
- [ ] 名前trim・長さ・スコープ一意性と、Owner/参照先変更の禁止を実装・テスト。
- [ ] 他Userに見えてしまうNode canonical / 編集フォーム・参照候補・キャッシュを確認。

### Phase 3 — 管理機能

- [ ] 自UserのChild・Pattern・ItemのCRUD一覧とDrupal標準/Entityフォーム。ChildフォームでP0の[4羽のシマエナガPNG](../../assets/brand/README.md)＋カード背景4色を選択・プレビューする。旧動物/果物プリセットは使用しない。
- [ ] SCR-010の3つの管理メニュー。
- [ ] Q15の影響件数つき削除確認（Child→Pattern→Item、Pattern→Item）。
- [ ] Q14の管理一覧への保存後リダイレクト（POST→Redirect→GET）。
- [ ] 参照ID・フォーム改ざん・URL直打ち・匿名・他Userで拒否テスト。

### Phase 4 — 選択・履歴・遷移

- [ ] SCR-002 子どもカードの可変グリッドとプリセット表示、SCR-003の選択Childアイコンでの切替／Pattern横並びタブ、空状態。
- [ ] Q7の選択値引き継ぎ、Child変更時にPatternを選択解除。
- [ ] Q8のチェック戻り元（管理対象とは別の文脈）、別タブでの独立性、削除済みの代替画面。
- [ ] Q9の`user.data`（子ども単位）。明示タブ選択時だけ履歴保存、有効性を再確認。
- [ ] 登録順の最初のPatternの判定（`created`→`nid`昇順）をテスト。

### Phase 5 — チェックとAjax

- [ ] Form APIで行全体のチェック操作。希望状態（true/false）を送り、**単純toggleではない**。
- [ ] 成功時だけDBに保存し、Ajaxで対象行・進捗・完了表示を部分更新。
- [ ] Itemは`position`→`id`で固定表示。チェックで並び替えない。
- [ ] 全件完了かつ1件以上だけ「ぜんぶ できた！」。0/0は未完了。
- [ ] 失敗・Session切れ・二重送信・古いAjax応答で誤った成功表示がない。
- [ ] スクリーンリーダー・キーボード・連続タップ・フォーカス・スクロールの実機確認。

### Phase 6〜7 — 仕上げ・GitHub公開準備

- [ ] Twig・CSSに[共通UI設計](../design/screens/ui/p0-ui-design-system.md)と[カラー](../design/screens/ui/color-tokens.md)を適用。ポップ配色・保護者向け漢字表記・可変グリッド・横2カラム・文字可読性・48px目安を確認。
- [ ] PHPUnitのKernel/Functional、必要に応じFunctionalJavascriptとブラウザ手動確認。
- [ ] 複数User・複数Child・複数Pattern・空状態・削除の結合テスト。
- [ ] クリーンなDDEV環境からREADMEどおり再現し、Composer/Drupal/DB起動を確認する。
- [ ] リポジトリ内とGit履歴の`.env`・秘密値・個人情報を確認。
- [ ] 依存の脆弱性、不要な公開ポート、Drupal権限、デモ用架空データを監査。
- [ ] テストの実行日時・コマンド・結果、未確認範囲をREADME/PRへ残す。

## 4. Codexへの依頼テンプレート

```text
対象Issue: [タイトル]
対象要件: FR-xxx / NFR-xxx / SCR-xxx
作業対象: [変更するファイルや機能、P0/P1/P2]
前提: AGENTS.mdと関連docsを読んでから着手すること

期待する入力と出力:
- 正常系: [例]
- 失敗・権限不足: [例]
- 他Userと匿名: [何が拒否されるか]
- 削除・再送・空状態: [必要なら]

完了条件:
- コード・設定・必要なテストを更新する
- 実行コマンドと結果を報告する（未実行なら理由）
- 実際の変数・Entity/DBの値の流れを1つ例示する
- Drupal Core処理と独自処理を区別する
- 関係ないファイル・他リポジトリは変更しない
- GitHubへのpush・mergeは指示があるまで行わない
```

## 5. 受け入れ/レビューのゲート

| ゲート | 条件 |
| --- | --- |
| 設計Ready | 対象FR・Entity・画面・認可の記載が一致している |
| Implemented | コード・Config・移行手順を作成した。動作未検証なら明示 |
| Tested | 実行したテストコマンドと結果を示す。異常系・所有者分離のテストを含む |
| Reviewed | 開発者が差分と処理順・変数・DB値・権限制御を説明できる |
| P0 Done | 一連のシナリオとクリーン再現、GitHub前監査が完了。P1/P2未着手は明記 |

## 6. 進行上のリスク

- DrupalのNode標準アクセス権限がUser間分離を崩さないかを**最優先**で検証する。
- スコープ内同名の競合はアプリ検証だけでは保証しきれない可能性があるため、並行リクエストの試験を課題として残す。
- `ConfirmFormBase`で子データ削除を行う際は途中失敗で孤立データが残らないよう検証する。
- JavaScript無効時のフォールバックは可能なら用意するが、P0正式仕様はDrupal Form API Ajax。
- デプロイを先に進めて認可・再現性・レビューの完成を遅らせない。