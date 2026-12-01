# Mochimono 🎒 — もちものチェック（Drupal版）

![Mochimono 横長ロゴ（シマエナガとチェックリスト）](assets/brand/logo-horizontal.png)

> **状態：設計確定／MacでDrupal開発環境を構築済み**
>
> Child・Patternの構成とItemの保存基盤を実装済みです。開発環境の確認結果は「ローカル起動」を参照してください。

## 1. 目的

学校・学童・長期休みなどの「もちもの」を、子どもが自分で確認できる、スマートフォン中心のシンプルなチェックリスト。

- 家族は**1つのDrupal User**でログインし、そのアカウントに子ども（Child）プロフィールを複数持つ。
- 子どもをカードで選び、学校・学童などのPatternをタブで切り替える。
- Itemの行全体をタップしてチェックし、保存済み件数と完了表示を確認する。
- 追加・編集・削除・ログアウトは「おうちの人の せってい」にまとめ、チェック画面をシンプルに保つ。

**開発の目的**はDrupal / PHPの実務に近い設計・実装・レビューを学ぶこと。Codexに小さな単位で実装を依頼し、開発者がコードとデータの流れ・権限制御をレビューする。

## 2. 技術とスコープ

| 項目 | 採用方針 |
| --- | --- |
| CMS / サーバー | Drupal 11 / PHP 8.4 |
| HTML | Twig / Drupal Form API / Drupal Ajax API |
| データベース | PostgreSQL 16以上（`pg_trgm`有効化） |
| ローカル開発環境 | **DDEV**（Dockerを内部利用、`drupal11` / `web` / Nginx + PHP-FPM / PostgreSQL 16） |
| 開発CLI | Composer / Drush / Xdebug（DDEV経由） |
| テスト | PHPUnitを用いたDrupal Kernel / Functional等のテスト、必要に応じたブラウザ確認 |
| データモデル | Child・Pattern = Node bundle / Item = 独自Content Entity |
| 認証 | Drupal Core User / Session。管理者がテスト用Userを発行 |
| フロントエンド | DrupalテーマとTwigが中心。React・独立したREST APIは**採用しない** |
| 公開 | まず**再現可能で公開可能なGitHubコード**。公開デモ・AWS配備は必須でない |

**P0（必須）**：ログイン／ログアウト、Child・Pattern・ItemのCRUD、子ども選択、Pattern切り替え・前回Pattern記憶、チェックのAjax保存、進捗、完了表示、削除確認、権限分離、DDEV開発環境、テスト・文書。

**P1（余裕があれば）**：対象Patternの手動一括リセットと確認画面、プリセットアイコン選択UI、装飾・演出。  
**P2（さらに余裕があれば）**：別ChildへのPatternコピー、Itemの手動並べ替え。

## 3. 代表的な利用フロー

1. 管理者が作成したDrupal Userでログインする。
2. 「だれの もちもの？」で子どもを選ぶ。
3. 前回使ったPatternがあれば表示し、なければ最初に登録したPatternを開く。
4. 行全体をタップし、Ajax保存が成功したらチェックと進捗を更新する。
5. 全件チェック済み（Itemが1件以上）のとき、同じ画面に「ぜんぶ できた！」を表示する。
6. データの変更・ログアウトは「おうちの人の せってい」から行う。

> P0確定ワイヤーの**実装可能な文字仕様**は[共通UI設計](docs/design/screens/ui/p0-ui-design-system.md)と[8画面実装仕様](docs/design/screens/ui/p0-screen-implementation-spec.md)を参照。生成画像の誤記やP0対象外機能をそのまま実装しないでください。[参考画像2枚はこちら](docs/design/screens/wireframes/README.md)。

## 4. ドキュメント（情報の正本）

| 内容 | 正本 |
| --- | --- |
| 機能・非機能要件、P0/P1/P2 | [requirements.md](docs/requirements/requirements.md) |
| 画面・Q1〜Q16・戻り先 | [screen-design.md](docs/design/screens/screen-design.md) |
| UI配色・カラートークン・コントラスト | [color-tokens.md](docs/design/screens/ui/color-tokens.md) |
| P0確定ワイヤー・共通UI部品 | [p0-ui-design-system.md](docs/design/screens/ui/p0-ui-design-system.md) |
| P0全8画面・SCR-002可変グリッドの参考画像 | [wireframes/README.md](docs/design/screens/wireframes/README.md) |
| P0全8画面のCodex向け実装仕様 | [p0-screen-implementation-spec.md](docs/design/screens/ui/p0-screen-implementation-spec.md) |
| Drupal構成・責務・セキュリティ | [architecture.md](docs/design/architecture.md) |
| Entity関連・DB・制約 | [er-diagram.md](docs/design/database/er-diagram.md) |
| Drupalを選んだ理由 | [ADR 0001](docs/decisions/0001-drupal-data-model.md) |
| DDEV採用・開発環境の決定 | [ADR 0002](docs/decisions/0002-ddev-local-development.md) |
| アバターを4羽のシマエナガに統一した変更 | [ADR 0003](docs/decisions/0003-shimaenaga-avatar-brand-refresh.md) |
| 実装順・各段階の完了条件 | [implementation-plan.md](docs/development/implementation-plan.md) |
| CIの再現・運用手順 | [ci-guide.md](docs/development/ci-guide.md) |
| 公開前監査の概要 | [public-release-summary.md](docs/development/public-release-summary.md) |
| 人間が行うレビュー観点 | [code-review.md](docs/development/code-review.md) |
| Codexの作業上の約束 | [AGENTS.md](AGENTS.md) |
| ブランドロゴ・ファビコン・子ども用4アイコン原本 | [assets/brand/README.md](assets/brand/README.md) |

- **仕様本文はdocsを正本**とし、Issueに全文複製しない。変更理由はPRとADRへ記録する。
- 画面の細部はscreen-design.md、データの正規化・参照はer-diagram.mdに記載する。
- `FR-001`、`NFR-001`形式、ADRは4桁連番。通常ファイル名は英小文字kebab-case。
- Issue・PRの進め方は、本リポジトリの[実装計画](docs/development/implementation-plan.md)と[コードレビューガイド](docs/development/code-review.md)を基準とする。

## 5. 想定ディレクトリ

```text
mochimono/
├── README.md
├── AGENTS.md
├── assets/
│   └── brand/
│       ├── README.md
│       ├── logo-main.png
│       ├── logo-horizontal.png
│       ├── icons/     # favicon.ico / PNG各サイズ
│       └── avatars/   # shimaenaga-{ribbon,scarf,beret,flower}.png
└── docs/
    ├── requirements/
    │   └── requirements.md
    ├── design/
    │   ├── architecture.md
    │   ├── database/
    │   │   └── er-diagram.md
    │   └── screens/
    │       └── screen-design.md
    ├── decisions/
    │   ├── 0001-drupal-data-model.md
    │   ├── 0002-ddev-local-development.md
    │   └── 0003-shimaenaga-avatar-brand-refresh.md
    └── development/
        ├── implementation-plan.md
        └── code-review.md
```

開発環境は `.ddev/config.yaml`、`composer.json`、`composer.lock` で管理し、Drupalのドキュメントルートは `web/` とする。アプリ実装では `web/modules/custom/mochimono/`、`web/themes/custom/`、Drupal設定エクスポート、テストを追加する。

## 6. ローカル起動

### Macでの実測環境

| 項目 | バージョン |
| --- | --- |
| DDEV | v1.25.6 |
| PHP | 8.4 |
| PostgreSQL | 16 |
| Drupal | 11.4.14 |
| Drush | 13.8.1.0 |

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

6. DrupalのブートストラップとDB接続を確認する。

   ```sh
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
- MochimonoのConfig Exportの復元、テスト用Userの発行、CRUD・認可の機能テストはアプリ実装段階で確認する。

### M-05の開発用依存関係とKernelテスト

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
- 旧11101を適用済みの開発環境はキャッシュ再構築（`ddev drush cr`）で現行定義を反映する。`label` キーは既存の `name` を指すメタデータで、実行時の利用にDB移行は不要。旧11101の保存済み定義はキャッシュ再構築後も旧状態で、SQLストレージのActive Definitionもこれを使う。保存済み定義の `label` キーも揃えるには、後続の更新番号で保存済み定義のキーに `label => name` を追加し、`updateEntityType()` で記録する。

### GitHub Actionsでの品質検証

`CI` はmain向けPRの作成・更新・再オープン、mainへのpush、手動実行で動く。DDEVでロックから依存を導入し、Composer validate・audit、独自モジュールのPHP構文とDrupal Coding Standards・DrupalPractice、PostgreSQL上の全Kernelテストを実行する。

ローカルではCIガイドのコマンドをリポジトリルートから実行する。GitHubではPRの **Checks** または **Actions → CI** を開き、`quality-check` のログを確認する。 [CIガイド](docs/development/ci-guide.md)

CI-01のマージ前検証では、GitHub-hosted Runnerでのクリーン起動と追加コミットによる再実行を確認した。意図的なPHP構文エラーはLintで、アサーション不一致はPHPUnitで検出した。検証用コードの削除後は全Stepが成功した（Kernelテスト3件・198アサーション）。main反映後のCI、手動実行、ブランチ保護、ステータスバッジの確認は未実施。[全4回の検証結果](docs/development/ci-guide.md#5-pr-42のマージ前検証と失敗の調査) · [復旧後の実行](https://github.com/shohei-kan/mochimono/actions/runs/46539863240)

## 7. Git管理・秘密情報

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

## 8. GitHub公開前のチェック

- [x] 独自コード等のGPL-2.0-or-laterと画像素材の利用条件を明記した。
- [x] 管理者の制作経緯の申告と公式規約を照合し、画像素材を含むライセンス監査を完了した。
- [ ] README／セットアップ／動作画像（必要なら架空データ）を整える。
- [ ] `.env`、秘密鍵、DBダンプ、ローカル設定、実名・個人情報がGit履歴にも含まれない。
- [ ] Anonymous・他Userの直接URL／フォーム／Ajax／Entity Referenceからデータが漏れない。
- [ ] 依存パッケージの既知の脆弱性を確認し、Drupalの必要な更新を適用する。
- [ ] DDEV起動、Drupalインストール、設定反映、テストをREADMEどおりに再現できる。
- [ ] 実装状況とテスト結果を正直に書く。**「設計済み」を「動作済み」と混同しない**。

## ライセンス

Mochimono独自のソースコード、Drupal Config、テスト、CIワークフロー、開発設定、Markdownの設計・開発文書は、GNU General Public License version 2 またはそれ以降（`GPL-2.0-or-later`）で提供します。ルートにはGNU GPL version 2の正式な英文を収録しています。第三者の依存関係や素材には、それぞれのライセンスと著作権表示が適用されます。 [GPL version 2の全文](LICENSE)

ロゴ、ファビコン、アバターなどのブランド画像と、画面設計用のワイヤーフレームPNGは、ChatGPTで生成した画像またはその加工物です。これらの画像には、画像素材の利用条件が適用されます。 [画像素材の利用条件](assets/brand/LICENSE.md) · [ワイヤーフレームの適用範囲](docs/design/screens/wireframes/README.md#画像素材の利用条件)

## 9. 参考（公式）

- [Drupal: System requirements](https://www.drupal.org/docs/getting-started/system-requirements)
- [Drupal: Database server requirements](https://www.drupal.org/docs/getting-started/system-requirements/database-server-requirements)
- [Drupal: Content Entity](https://www.drupal.org/docs/drupal-apis/entity-api/content-entity)
