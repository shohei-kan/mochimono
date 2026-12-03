# ローカル開発ガイド

MochimonoのDDEVセットアップと検証手順です。プロジェクトの概要は[ルートREADME](../../README.md)を参照してください。

## ローカル起動

### Macでの実測環境

| 項目 | バージョン |
| --- | --- |
| DDEV | v1.25.6 |
| PHP | 8.4 |
| PostgreSQL | 16 |
| Drupal | 11.4.14 |
| Drush | 13.8.1.0（Composer上は `13.8.1`） |

DDEVの共有設定は `drupal11`、docroot は `web`、Webサーバーは `nginx-fpm`、データベースは `postgres:16`。Composerは `composer.lock` の依存バージョンを使う。

### 新規セットアップ

Docker DesktopとDDEVをインストール済みのMacで、Mochimonoのチェックアウトを用意する。コマンドはリポジトリのルートで実行する。

1. Docker Desktopを起動し、Docker Engineの起動を待つ。
2. DDEVを起動する。

   ```sh
   ddev start
   ```

3. Composerの依存パッケージをインストールする。

   ```sh
   ddev composer install
   ```

4. Drupalが使用するPostgreSQLの `db` に `pg_trgm` を有効化し、結果に `pg_trgm` が1行表示されることを確認する。

   ```sh
   ddev psql -d db -v ON_ERROR_STOP=1 -c 'CREATE EXTENSION IF NOT EXISTS pg_trgm;'
   ddev psql -d db -Atc "SELECT extname FROM pg_extension WHERE extname = 'pg_trgm';"
   ```

5. Drupalを初期化する。**`site:install` は新規DB専用。既存サイトのDBで実行すると既存テーブルとデータを削除し得る。** 初期化時の出力には管理者パスワードやログイン用リンクが含まれるため、共有ログや文書に貼り付けない。

   ```sh
   ddev drush site:install standard --site-name=Mochimono
   ```

6. Mochimonoを有効化し、DrupalのブートストラップとDB接続を確認する。

   ```sh
   ddev drush en mochimono -y
   ddev drush status
   ```

7. DDEVのローカルURLをブラウザで開き、Drupalのページが表示されることを確認する。

   ```sh
   ddev launch
   ```

### 検証結果と確認手順

- **DBと再起動** — 稼働中の環境で `ddev drush status` によるDB接続とDrupalのブートストラップが成功し、`ddev psql` で PostgreSQL 16.11 と `pg_trgm` の有効化を確認した。永続化の確認は未実施。確認時は `ddev restart` の前後で `ddev drush status` と手順4の `SELECT` を実行する。
- **Xdebug** — `ddev xdebug status` は `xdebug disabled`。ON/OFFの切り替え、VS Codeでのブレークポイント停止と変数表示は未確認。確認時は `ddev xdebug on` を実行し、VS Codeの PHP Debug で接続を待ち受けてブラウザからリクエストする。終了後は `ddev xdebug off` で戻す。
- **別フォルダでの再現** — 停止中の再現用DDEVプロジェクトの登録、専用のPostgreSQLボリューム、Composerの依存パッケージとDrupalのローカル設定の生成を確認した。初期化・DB接続は確認済み、ブラウザ表示は実際に画面を見た場合のみ確認済み。
- **2026年12月2日の隔離環境での再検証** — HEAD `7fe16ec` の内容を別フォルダに展開し、別名のDDEVプロジェクトを作成した。Composer導入、`pg_trgm`、Drupal 11.4.14の新規初期化、Mochimonoの有効化、PostgreSQLへの接続、DrupalトップページのHTTP 200、Kernelテスト3件・198アサーションを確認した。この検証ではブラウザでの表示と再起動後のDB永続化は未確認。
- MochimonoのConfig Exportの復元、テスト用Userの発行、CRUD・認可の機能テストはアプリ実装段階で確認する。

### 別フォルダでの再現手順

既存サイトと分離してセットアップする場合は、新しいチェックアウトで、初回の `ddev start` より前に `.ddev/config.local.yaml` を作成し、他のプロジェクトで使っていない名前を指定する。

```yaml
name: mochimono-clean-check
```

`ddev list` で名前の重複がないことを確認してから、上の新規セットアップを実行する。この設定ファイルはGitに含めない。

### 公開リポジトリからの再現検証（2026年12月3日）

公開HEAD `db2f916` を、認証設定を隔離してHTTPSからCloneした。共有設定を維持し、Git管理外の `.ddev/config.local.yaml` で別名を指定して、既存プロジェクトと異なるWeb・DBコンテナおよびDBボリュームを使用した。

| 確認項目 | 結果 |
| --- | --- |
| 実測バージョン | DDEV 1.25.6、PHP 8.4.28、Drupal 11.4.14、PostgreSQL 16.11、Drush 13.8.1.0 |
| 通常起動 | `ddev start` が成功し、Web・DBの準備完了とローカルホスト名でのHTTP応答を確認。以前のホスト名解決失敗とWebヘルスチェック失敗は再現しなかった。 |
| 依存関係 | ロックからのComposer導入、validate・auditが成功。脆弱性報告0件。 |
| 初期化・モジュール | 空の隔離DBにDrupal Standardを導入し、Mochimonoを有効化。Drupalのブートストラップ、PostgreSQL接続、Child・Patternの設定と必須参照・アバター関連フィールド、Itemテーブル、`path`・`path_alias` の有効化を確認。 |
| HTTP・ブラウザ | Drupalトップページと `/user/login` はともにHTTP 200。Chromeの新規セッションでトップページとログインフォームを表示できた。 |
| 永続化 | 架空の検証値をDBに保存し、`ddev restart` 後も値が一致。Drupalのブートストラップ・DB接続と `pg_trgm` の維持を確認。 |
| CI相当の検証 | PHP lint 3ファイル、Drupal Coding Standards・DrupalPracticeが成功。PHPUnit 11.5.58は3テスト・198アサーション成功、4.268秒、10.00 MB。 |

認可の機能テスト、実サイトの更新ランナー、バックアップ復元、Xdebugのブレークポイントは今回の検証範囲外。

## M-05の開発用依存関係とKernelテスト

リポジトリのルートで以下を実行する。`ddev composer install` は
`composer.lock` の開発用依存関係も導入する。Drupal Coreと
`drupal/core-dev` は11.4.14、PHPUnitは11.5.58に固定されている。

```sh
ddev start
ddev composer install
ddev composer validate --no-check-publish
ddev composer audit
ddev exec vendor/bin/phpunit --version
ddev exec mkdir -p /tmp/mochimono-phpunit-output
ddev exec env SIMPLETEST_DB=pgsql://db:db@db/db \
  BROWSERTEST_OUTPUT_DIRECTORY=/tmp/mochimono-phpunit-output \
  vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/mochimono/tests/src/Kernel/ItemStorageTest.php
```

- 新規サイトではDrupal初期化後に `ddev drush en mochimono -y` を実行する。Coreが `config/install/` のChild・Pattern設定と現在のItem定義からテーブルを作成する。ChildとPatternのフォーム設定に必要なCoreの `path` と、その依存先の `path_alias` はDrupalが自動導入する。
- M-04のモジュール導入済みサイトでは、復元可能なバックアップを用意し、`ddev drush updatedb:status` で予定を確認してから `ddev drush updatedb` を実行する。未適用の11101はM-05時点の定義でItemテーブルを作成する。
- モジュールが未導入でChild・Patternの同名設定がすでにActive Configurationにある場合は、導入前に設定内容と適用経路を確認する。`config/install/` の同名設定は初回導入時に衝突する。既存設定の変更はConfig ManagementやUpdate Hookで管理する。
- KernelテストはM-04相当の状態から11101を呼ぶ経路を確認する。実サイトでの更新ランナー経由の適用とバックアップの復元テストは未実施。
- 旧11101を適用済みの開発環境はキャッシュ再構築（`ddev drush cr`）で現行定義を反映する。`label` キーは既存の `name` を指すメタデータで、実行時の利用にDB移行は不要。旧11101の保存済み定義はキャッシュ再構築後も旧状態で、SQLストレージのActive Definitionもこれを使う。保存済み定義の `label` キーも揃えるには、後続の更新番号で保存済み定義のキーに `label => name` を追加し、`updateEntityType()` で記録する。

## GitHub Actionsでの品質検証

`CI` はmain向けPRの作成・更新・再オープン、mainへのpush、手動実行で動く。DDEVでロックから依存を導入し、Composer validate・audit、独自モジュールのPHP構文とDrupal Coding Standards・DrupalPractice、PostgreSQL上の全Kernelテストを実行する。

ローカルではCIガイドのコマンドをリポジトリルートから実行する。GitHubではPRの **Checks** または **Actions → CI** を開き、`quality-check` のログを確認する。 [CIガイド](ci-guide.md)

CI-01のマージ前検証では、GitHub-hosted Runnerでのクリーン起動と追加コミットによる再実行を確認した。意図的なPHP構文エラーはLintで、アサーション不一致はPHPUnitで検出した。検証用コードの削除後は全Stepが成功した（Kernelテスト3件・198アサーション）。[全4回の検証結果](ci-guide.md#5-pr-42のマージ前検証と失敗の調査) · [復旧後の実行](https://github.com/shohei-kan/mochimono/actions/runs/46539863240)

2026年12月1日は、mainでの手動実行と、コミット `7fe16ec` のmainへのpushによるCIで `quality-check` と全ステップが成功した。main保護と必須チェックは、[公開後の確認記録](public-release-summary.md#公開後の確認2026年12月3日)を参照。 [手動実行](https://github.com/shohei-kan/mochimono/actions/runs/46577775729) · [mainへのpush](https://github.com/shohei-kan/mochimono/actions/runs/46592811682)

## Git管理・秘密情報

- Gitにはアプリのソース、Composerの **composer.json / composer.lock**、Drupalの再現可能なConfig Export、設計資料、DDEVの共有設定だけを含める。DDEVの共有設定は **.ddev/config.yaml** で管理する。端末固有の **.ddev/config.local.yaml** や **.ddev/config.*.yaml** は含めない。
- DDEVの初期構成では `.env` は不要。プロジェクト独自の環境変数が必要になった時点で、変数名と設定例だけを記載した `.env.example` を追加する。実際の秘密値はローカル環境変数またはGit管理外の設定から渡す。
- .gitignore で秘密値、DDEVの個人設定、生成物、アップロード／実データ、DBダンプを除外する。Drupalのソースや依存関係の再現に必要な composer.lock とConfig Exportは追跡対象にする。
- Git authorにはGitHubのnoreplyメールを設定し、個人メールアドレスの公開を避ける。例：git config --local user.email "<GitHubのID>+<ユーザー名>@users.noreply.github.com"。GitHubで表示されるnoreplyアドレスを確認してから設定する。
- コミット前に、ステージした差分・除外状態・メール設定を確認する。

```sh
git config --local user.email
git status --short
git status --ignored --short
git diff --cached --check
git diff --cached --name-only
git diff --cached
```

最後の差分を目視し、秘密値、実在する子どもの情報、個人メール、DBダンプ、ローカル設定が含まれていないことを確認する。git status --ignored --short では意図したローカルファイルが除外されていること、共有する .ddev/config.yaml が除外されていないことも確認する。除外済みファイルも過去にコミット済みならGit履歴に残るため、.gitignore追加だけで秘密情報の漏えい対応を完了としない。

## GitHub公開前のチェック

- [x] 独自コード等のGPL-2.0-or-laterと画像素材の利用条件を明記した。
- [x] 管理者の制作経緯の申告と公式規約を照合し、画像素材を含むライセンス監査を完了した。
- [x] READMEとセットアップ手順を整備し、設計ワイヤーフレームを動作画面と区別した。
- [ ] `.env`、秘密鍵、DBダンプ、ローカル設定、実名・個人情報がGit履歴にも含まれない。
- [ ] Anonymous・他Userの直接URL／フォーム／Ajax／Entity Referenceからデータが漏れない。
- [ ] 依存パッケージの既知の脆弱性を確認し、Drupalの必要な更新を適用する。
- [x] 公開リポジトリからの未認証Cloneで、DDEV起動、Drupalインストール、モジュール設定の導入、テストを再現した。
- [x] 実装状況とテスト結果を文書化した。**「設計済み」を「動作済み」と混同しない**。

## 公式資料


- [Drupal: System requirements](https://www.drupal.org/docs/getting-started/system-requirements)
- [Drupal: Database server requirements](https://www.drupal.org/docs/getting-started/system-requirements/database-server-requirements)
- [Drupal: Content Entity](https://www.drupal.org/docs/drupal-apis/entity-api/content-entity)
