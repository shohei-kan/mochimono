# Mochimono 🎒 — もちものチェック（Drupal版）

![Mochimono 横長ロゴ（シマエナガとチェックリスト）](assets/brand/logo-horizontal.png)

> **状態：設計確定／実装・起動・テスト未実施（2026-11-20）**  
> この版は設計ドキュメントを中心とした初期状態です。Drupalアプリの実装・動作確認・公開は未完了です。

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
| CMS / サーバー | Drupal 11 / PHP 8.4（M-03で予定、実装時に互換性確認） |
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

実装着手後は`web/modules/custom/mochimono/`、`web/themes/custom/`、Drupal設定エクスポート、`.ddev/config.yaml`等のDDEV共有設定、Composer関連ファイル、テストを追加する。**上記以外のコード構成は現時点で未作成**。

## 6. ローカル起動とテスト（未実装）

**DDEV環境はまだ作成・起動・検証していないため、動作を保証できる起動コマンドはありません。** M-03で`drupal11`、docroot=`web`、PHP 8.4、`nginx-fpm`、`postgres:16`のDDEV環境を構築する。`ddev start`・`ddev launch`・`ddev composer`・`ddev drush`・`ddev psql`およびXdebug操作を実際に確認した後、`git clone`から設定反映・テストUser発行・停止/再起動・テストまでの**再現可能なコマンド**を記載する。独立したアプリ用Docker Compose/DockerfileはMVPの前提としない。

初期環境で満たす必要がある条件：

- Drupal/PHP 8.4・Composer/Drushの互換性をM-03で確認する。PHP・Webサーバー・DB構成はDDEV共有設定で、Drupal依存パッケージは`composer.lock`で再現する。
- **PostgreSQL 16**を初期設定で採用し、Drupal用DBの`pg_trgm`拡張を有効化・確認する。DBがある状態での種類/バージョン変更には移行が必要。
- DDEVの開発用ローカルURL/ルーターを使い、本番公開しない。PostgreSQLの外部ネットワーク公開設定を追加しない。
- DDEVの共有可能な設定だけGit管理し、生成された`settings.php`の秘密値・個別環境設定・実ユーザーデータをコミットしない。除外ルールとコミット前の確認手順は「Git管理・秘密情報」を参照する。
- Drupalの構成定義はConfig Exportで管理し、Content（Child・Pattern・Item・Userの実データ）と分離する。
- ローカル環境でCRUD・チェック・認可・削除・再起動後の状態をテストする。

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

- [ ] ライセンス／README／セットアップ／動作画像（必要なら架空データ）を整える。
- [ ] `.env`、秘密鍵、DBダンプ、ローカル設定、実名・個人情報がGit履歴にも含まれない。
- [ ] Anonymous・他Userの直接URL／フォーム／Ajax／Entity Referenceからデータが漏れない。
- [ ] 依存パッケージの既知の脆弱性を確認し、Drupalの必要な更新を適用する。
- [ ] DDEV起動、Drupalインストール、設定反映、テストをREADMEどおりに再現できる。
- [ ] 実装状況とテスト結果を正直に書く。**「設計済み」を「動作済み」と混同しない**。

## 9. 参考（公式）

- [Drupal: System requirements](https://www.drupal.org/docs/getting-started/system-requirements)
- [Drupal: Database server requirements](https://www.drupal.org/docs/getting-started/system-requirements/database-server-requirements)
- [Drupal: Content Entity](https://www.drupal.org/docs/drupal-apis/entity-api/content-entity)
