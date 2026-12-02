# CI-01の運用ガイド

## 1. 目的と構成

CI-01はM-05で整備した品質検証を、PRの統合前とmainへの反映後に自動実行する。対象はNFR-001・NFR-007・NFR-008・NFR-009。[Issue #41](https://github.com/shohei-kan/mochimono/issues/41)

[ワークフロー](../../.github/workflows/ci.yml)の `CI` が起動条件と権限を定める。Job `quality-check` はGitHub-hosted Runner `ubuntu-24.04` 上で、最大30分間、Stepを上から実行する。各Stepの終了コードが結果に反映される。

```mermaid
flowchart TD
    PR["main向けPR"] --> CI["Workflow CI"]
    PUSH["mainへのpush"] --> CI
    MANUAL["手動実行"] --> CI
    CI --> RUN["ubuntu-24.04 · quality-check"]
    RUN --> DDEV["Checkout → DDEV起動"]
    DDEV --> COMPOSER["Composer install → validate → audit"]
    COMPOSER --> PHP["PHP Lint → Drupal Coding Standards"]
    PHP --> PG["PostgreSQLの準備・バージョン出力"]
    PG --> TEST["全Kernelテスト → Checksに結果を表示"]
```

## 2. 実行条件

- main向けPRの作成・更新コミット・再オープン。
- mainへのpush。マージコミットの反映を含む。
- ワークフローがデフォルトブランチに反映された後の手動実行。
- 同じPRの新しい実行は進行中の古い実行をキャンセルする。作業ブランチへのpushは、main向けPRが開いている場合にPRの更新として実行される。パスフィルターの指定はない。

## 3. 検査内容

| 順序 | Step | 確認すること |
| --- | --- | --- |
| 1–2 | Checkout、Setup DDEV | ソースを取得し、共有DDEV設定のPHP 8.4・PostgreSQL 16で起動する。公式Actionの `autostart` を使う。 |
| 3–5 | Composer install、validate、audit | ロックから開発依存を含めて導入し、定義とロックの整合性および既知の脆弱性を検査する。 |
| 6–7 | PHP lint、Drupal Coding Standards | 独自モジュールを再帰的に検査する。`.php`、`.install`、`.module`、`.inc`、`.profile`、`.theme`、`.engine`、`.test` が対象。 |
| 8 | PostgreSQL準備・バージョン出力 | `db` に `pg_trgm` を有効化し、PostgreSQL・DDEV・PHP・Composer・PHPUnitのバージョンを記録する。 |
| 9 | PHPUnit Kernel tests | PostgreSQLで独自モジュールの全Kernelテストを実行する。0件、失敗・エラー、警告、非推奨、スキップなどは非ゼロ終了となる。 |

Kernelテスト自身が隔離したテストテーブルを使うため、Drupalサイト初期化は不要。M-05のPostgreSQL固有のスキーマ検査もこのテストDB接続で実行される。

## 4. ローカルでの再現

リポジトリのルートで実行する。ローカルでは `ddev start` で起動する。以下の `db:db` はDDEVのローカルテスト用既定値。

```bash
ddev start
ddev composer install --no-interaction --prefer-dist

ddev composer validate --no-check-publish

ddev composer audit

ddev exec --raw -- find web/modules/custom/mochimono -type f \
  \( -name '*.php' -o -name '*.install' -o -name '*.module' -o -name '*.inc' \
    -o -name '*.profile' -o -name '*.theme' -o -name '*.engine' -o -name '*.test' \) \
  -exec bash -ec 'for file do php -l "$file"; done' bash {} +

ddev exec vendor/bin/phpcs --standard=Drupal,DrupalPractice -s \
  --extensions=php,install,module,inc,profile,theme,engine,test \
  web/modules/custom/mochimono

ddev version
ddev exec php --version
ddev composer --version
ddev psql -d db -v ON_ERROR_STOP=1 -c 'SHOW server_version;'
ddev psql -d db -v ON_ERROR_STOP=1 -c 'CREATE EXTENSION IF NOT EXISTS pg_trgm;'
ddev psql -d db -v ON_ERROR_STOP=1 -c "SELECT extname FROM pg_extension WHERE extname = 'pg_trgm';"
ddev exec vendor/bin/phpunit --version

ddev exec mkdir -p /tmp/mochimono-phpunit-output
ddev exec env \
  SIMPLETEST_DB=pgsql://db:db@db/db \
  BROWSERTEST_OUTPUT_DIRECTORY=/tmp/mochimono-phpunit-output \
  vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  --display-all-issues --fail-on-all-issues --fail-on-empty-test-suite \
  web/modules/custom/mochimono/tests/src/Kernel
```

ワークフロー構文は、利用できる場合は `actionlint .github/workflows/ci.yml` で確認する。

## 5. PR #42のマージ前検証と失敗の調査

GitHub-hosted Runnerでクリーンな状態からDDEVを起動し、[PR #42](https://github.com/shohei-kan/mochimono/pull/42)の初回実行と、追加コミットごとの再実行を確認した。

| コミット | 検証内容 | 結果 | Jobログの記録区間（約） | PHPUnitログ |
| --- | --- | --- | --- | --- |
| `32915eb` | 初回正常系 | [全Step成功](https://github.com/shohei-kan/mochimono/actions/runs/46535863260) | 1分32秒 | 3件・198アサーション、8.069秒 |
| `f988b1e` | 意図的なPHP構文エラー | [PHP lintで失敗](https://github.com/shohei-kan/mochimono/actions/runs/46538544110) | 1分14秒 | 未実行 |
| `2fbaf3b` | 意図的なアサーション不一致 | [PHPUnitで失敗](https://github.com/shohei-kan/mochimono/actions/runs/46539359755) | 1分41秒 | 4件・199アサーション・失敗1件、7.825秒 |
| `a9aae3d` | 検証用コード削除後 | [全Step成功](https://github.com/shohei-kan/mochimono/actions/runs/46539863240) | 1分22秒 | 3件・198アサーション、4.793秒 |

Jobログの記録区間は最初と最後のタイムスタンプの差を秒単位に丸めた値。PHPUnitの所要時間は各ログの `Time` 表示を記載した。`git diff --exit-code 32915eb a9aae3d` で両コミットのツリーに差分がないことを確認し、検証用コードが最終差分に残っていないことを確認した。

GitHubではPRの **Checks** またはリポジトリの **Actions → CI** から対象実行を開き、`quality-check` で各Stepの結果を確認する。main反映後はpushによる実行を確認し、続けて **Actions → CI → Run workflow** からmainを選んで手動実行を確認する。

失敗時は最初に失敗したStepを開き、メッセージと実行環境を確認する。同じコマンドをDDEVで再現し、構文エラー・規約違反・テスト回帰は原因を修正する。依存監査なら対象パッケージと該当バージョンを調べ、必要な更新を別途レビューする。ネットワークやRunnerの一時障害と判断できる場合は再実行し、理由をPRに記録する。

## 6. mainの必須ステータスチェック

このリポジトリの現在の公開範囲はPrivate。GitHubの公式資料では、PublicリポジトリはGitHub Freeでもブランチ保護を利用できる。PrivateリポジトリではPro・Team・Enterpriseなどが対象で、管理者が利用プランと設定権限を確認する。[保護されたブランチについて](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-protected-branches/about-protected-branches)

CIの成功を確認し、承認を得てから **Settings → Branches** でmainの保護ルールを編集または追加する。**Require status checks to pass before merging** を選び、GitHub Actionsが実際に報告した `quality-check` を登録する。既存のルールを維持し、PRのマージ欄に必須チェックとして表示されることを確認する。現行プランで利用できない場合は公開後に再確認する。

## 7. セキュリティと更新方針

- ワークフロー権限は `contents: read`。Checkoutの `persist-credentials: false` で認証情報を後続Stepに残さない。標準の `pull_request` を使用し、PRタイトルなどの外部入力はシェルに渡さない。
- 個人アクセストークン・実データ・DBバックアップを渡さない。GitHub-hosted Runner内のDDEVと架空データで検査する。
- CheckoutとDDEV Actionを公式のリリースコミットSHAで固定する。DDEV Actionには既定の可変URLに代えて、DDEV 1.25.6のリリースコミット上のインストーラーを指定する。このスクリプトは公式リリースの配布物を同じリリースのSHA-256ファイルと照合する。配布先とRunnerイメージは外部サービスに依存する。
- Action更新時は公式タグとSHAの対応、対象コミットのActionソース、内部ダウンロード先と検証方式を確認し、SHAとバージョンコメントを一緒に更新する。Composer依存の更新はロック差分と監査結果をレビューする。

[Checkout v7.0.1](https://github.com/actions/checkout/releases/tag/v7.0.1) · [DDEV Action v1.12.1](https://github.com/ddev/github-action-setup-ddev/releases/tag/v1.12.1) · [固定したDDEVインストーラー](https://github.com/ddev/ddev/blob/c0dcf7b80def8e3fe11d6643029e6422ecbe700d/scripts/install_ddev.sh) · [GitHub Actionsの安全な利用](https://docs.github.com/en/actions/reference/security/secure-use)

## 8. 検証状況と今後の拡張

- **実装済み** — 単一JobのワークフローとDDEVでの再現手順。
- **ローカル検証済み** — DDEVで品質検証、YAML構文とactionlint。
- **GitHub Actionsで検証済み** — PR #42でクリーン起動、追加コミットによる再実行、PHP lintとPHPUnitの失敗検出、復旧後の全Step成功を確認。
- **mainでの検証済み** — 2026年12月1日の手動実行と、コミット `7fe16ec` のmainへのpushによるCIで `quality-check` と全ステップが成功した。 [手動実行](https://github.com/shohei-kan/mochimono/actions/runs/46577775729) · [mainへのpush](https://github.com/shohei-kan/mochimono/actions/runs/46592811682)
- **未実施** — ブランチ保護と必須チェックの登録、公開範囲の変更。実サイトの更新ランナーとバックアップ復元はM-05の残検証。
- **今後** — M-06以降のKernel回帰テストは既存Stepで実行する。Functional Testの追加やJob分割は、対象機能と実行時間を確認した上で別途レビューする。
