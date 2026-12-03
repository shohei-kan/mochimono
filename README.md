# Mochimono 🎒 — もちものチェック

![Mochimono](assets/brand/logo-horizontal.png)

**じぶんで じゅんび。じぶんで チェック。**

子どもが自分で持ち物を確認し、準備できるようにするための、Drupalベースのチェックリストアプリケーションです。

[CIの実行結果](https://github.com/shohei-kan/mochimono/actions/workflows/ci.yml)

[![CI](https://github.com/shohei-kan/mochimono/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/shohei-kan/mochimono/actions/workflows/ci.yml)

`Drupal 11` `PHP 8.4` `PostgreSQL 16` `DDEV` `PHPUnit`

> **開発中 — データ保存基盤・CI実装済み**
>
> 要件定義・画面設計を完了し、Drupal開発環境、Child・PatternのNode定義、Item Content Entity、自動テスト基盤を実装しています。
> チェック画面や家族間のアクセス制御などは、今後の実装対象です。

ソースコードはGitHubで公開しています。アプリケーション自体は外部公開していません。

主要コードと開発資料：[Item Content Entity](web/modules/custom/mochimono/src/Entity/Item.php) · [Kernelテスト](web/modules/custom/mochimono/tests/src/Kernel/ItemStorageTest.php) · [Update Hook](web/modules/custom/mochimono/mochimono.install) · [CIワークフロー](.github/workflows/ci.yml) · [ADR](docs/decisions/) · [ローカルセットアップ](#10-ローカルセットアップ)

## 1. 開発背景

学校や学童、長期休みなど、子どもの持ち物は利用シーンによって異なります。

こうした持ち物を子ども自身が確認し、自分で準備できる仕組みを作りたいと考え、Mochimonoの開発を始めました。

子どもが直感的に操作できるシンプルなチェック画面と、保護者が持ち物を管理する画面を分けることで、子どもの自立を支援するアプリを目指しています。

## 2. アプリケーション概要

### 主な機能（設計仕様）

- 子どもごとのプロフィール管理
- 学校・学童などの利用シーン別の持ち物管理
- タップ操作による持ち物チェック
- 準備状況の進捗・完了表示
- 保護者向けの持ち物管理画面
- 家族アカウント単位のデータ分離

### 画面設計

![Mochimono P0画面設計](docs/design/screens/wireframes/p0-eight-screens.png)

※上記は設計段階のワイヤーフレームです。実際に稼働しているアプリケーションのスクリーンショットではありません。表示内容には架空のデータを使用しています。

### レスポンシブデザイン

スマートフォンを中心に、タブレットでも子どもの人数と画面幅に応じてカードの配置が変化する設計としています。

![子ども選択画面の可変グリッド設計](docs/design/screens/wireframes/scr002-variable-grid.png)

子どものアバターには、ブランドマスコットと統一した4種類のシマエナガを採用しています。

画面仕様の詳細は[画面設計書](docs/design/screens/screen-design.md)および[共通UI設計](docs/design/screens/ui/p0-ui-design-system.md)を参照してください。

## 3. 開発方針

### 利用者目線のUI・UX設計

主な利用者である子どもが、直感的に操作できることを重視しています。

ひらがなを中心とした画面表記、視認性を考慮した配色、タップしやすい操作領域を設計し、日常的に使い続けられるシンプルなUIを目指しています。

### 設計を重視した開発

実装に先立ち、要件定義、画面設計、アーキテクチャ設計、データベース設計を行っています。

機能の優先順位や責務、データの参照関係を明確にし、設計上の重要な判断はADR（Architecture Decision Record）として記録しています。

### Drupal・PHPの技術習得

これまでPython・Djangoを中心にWebアプリケーションを開発してきましたが、新たな技術領域を学ぶため、本プロジェクトではDrupal・PHPを採用しました。

Drupalの標準機能と独自実装を適切に使い分けながら、特定の言語やフレームワークに依存しないWebアプリケーション設計・開発の理解を深めることも目的としています。

## 4. 現在の開発状況

| 項目 | 状態 |
| --- | --- |
| 要件定義・画面設計・DB設計 | 策定済み |
| ブランドデザイン・ワイヤーフレーム | 作成済み |
| DDEV・Drupal開発環境 | 構築・検証済み |
| カスタムモジュールの基盤 | 実装済み |
| Child・Pattern Node bundle | 実装済み |
| Item Content Entity | 実装・Kernelテスト済み |
| GitHub ActionsによるCI | 実装・検証済み |
| 公開前セキュリティ監査 | 最終監査・開発者承認済み。ソースコード公開済み |
| 家族間のアクセス制御 | 実装予定 |
| Child・Pattern・Itemの管理機能 | 実装予定 |
| 子ども選択・Pattern切り替え | 実装予定 |
| Ajaxによるチェック保存 | 実装予定 |
| 進捗・完了表示 | 実装予定 |
| カスタムテーマ・レスポンシブUI | 設計済み・実装予定 |

現在はM-05（Item保存基盤）およびCI-01（品質検証基盤）までの実装を完了しています。

### 開発ロードマップ

| 段階 | 内容 | 状態 |
| --- | --- | --- |
| Phase 0 | 要件定義・設計・リポジトリ整備 | 基盤整備済み |
| Phase 1 | DDEV・Drupal環境構築 | 構築済み・一部検証継続 |
| Phase 2 | Entity・データ保存・認可基盤 | 実装中 |
| Phase 3 | 管理機能・CRUD | 未着手 |
| Phase 4 | 子ども選択・画面遷移 | 未着手 |
| Phase 5 | Ajaxチェック・進捗 | 未着手 |
| Phase 6 | UI・アクセシビリティ・結合テスト | 未着手 |
| Phase 7 | 再現性確認・公開準備 | 一部先行実施 |

P0の必須機能を優先し、手動リセットやPatternコピーなどの追加機能は後続段階で対応します。

詳細：[実装計画](docs/development/implementation-plan.md)

## 5. 技術スタック

| 分類 | 技術 |
| --- | --- |
| CMS・フレームワーク | Drupal 11 |
| バックエンド | PHP 8.4 |
| テンプレート | Twig |
| フォーム・画面更新 | Drupal Form API / Ajax API |
| データベース | PostgreSQL 16 / pg_trgm |
| Webサーバー | Nginx / PHP-FPM |
| 開発環境 | DDEV / Docker |
| パッケージ管理 | Composer |
| Drupal CLI | Drush |
| デバッグ環境 | Xdebug |
| 自動テスト | PHPUnit / Drupal Kernel Test |
| 静的な品質検査 | PHP Lint / PHP_CodeSniffer / Drupal Coding Standards |
| CI | GitHub Actions |
| バージョン管理 | Git / GitHub |
| 開発支援 | ChatGPT / Codex |

Twig、Form API、Ajax APIを用いたアプリケーション画面は設計段階です。

### 技術選定の理由

| 設計判断 | 採用理由 |
| --- | --- |
| Drupal中心の構成 | 標準の認証・Entity・フォーム・設定管理を活用する |
| Nodeと独自Content Entityの併用 | Drupal標準機能の再利用と、独自データモデルの実装を両立する |
| React・独立REST APIを採用しない | 開発範囲を限定し、Drupalの仕組みを中心に学習する |
| PostgreSQL | Drupalの対応するRDBMSを利用し、開発・テスト環境を統一する |
| DDEV | Drupal向け開発環境の構築・共有・再現を容易にする |
| PHPUnit・CI | 機能追加に先立って自動検証の基盤を構築する |

代替案と採用理由はADRに記録しています。

- [ADR 0001：Drupal中心の構成とNode／独自Entityの併用](docs/decisions/0001-drupal-data-model.md)
- [ADR 0002：ローカル開発環境をDDEVに統一](docs/decisions/0002-ddev-local-development.md)

## 6. システム構成

以下はP0完成時の論理アーキテクチャです。現在の実装済み範囲とは区別しています。

```mermaid
flowchart LR
    U["スマートフォン・PC"] --> W["Drupal 11 / PHP 8.4"]
    W --> A["Core User / Session"]
    W --> M["独自mochimonoモジュール"]
    W --> T["Twig / Form API / Ajax"]
    M --> E["Entity API"]
    A --> E
    E --> DB[("PostgreSQL 16")]
    C["Composer / Drush / Config"] -.-> W
```

Drupal標準の認証・フォーム・Entity APIを活用し、アプリケーション固有の所有権判定や業務処理は独自モジュールで実装する方針です。

DDEVが開発環境のコンテナを管理し、共有設定とComposerのロックファイルをGitで管理することで、開発環境とCIの再現性を確保します。

詳細：[アーキテクチャ設計](docs/design/architecture.md)

## 7. データモデル

Drupal標準のUser・Nodeと、独自Content Entityを組み合わせた構成を採用しています。

```mermaid
erDiagram
    USER ||--o{ CHILD : owns
    USER ||--o{ PATTERN : owns
    CHILD ||--o{ PATTERN : field_child
    PATTERN ||--o{ ITEM : pattern

    USER {
        int uid PK
        string name
    }

    CHILD {
        int nid PK
        int uid FK
        string title
        string field_avatar_key
        string field_card_color_key
    }

    PATTERN {
        int nid PK
        int uid FK
        int field_child FK
        string title
        string field_icon_key
    }

    ITEM {
        int id PK
        uuid uuid UK
        int pattern FK
        string name
        boolean is_checked
        int position
        string icon_key
        datetime created
        datetime changed
    }
```

※主要フィールドに絞った論理ER図です。ChildとPatternはDrupal Nodeのストレージを共有するため、この図は物理テーブル構成そのものではありません。

### Entityの責務

| Entity | 実装方式 | 責務 |
| --- | --- | --- |
| User | Drupal Core User | 家族アカウント・認証 |
| Child | Node bundle | 子どものプロフィール |
| Pattern | Node bundle | 学校・学童などの持ち物パターン |
| Item | 独自Content Entity | 持ち物名・チェック状態・表示順 |

### 所有権の設計

Itemには独立した所有者IDを持たせず、親Entityの参照関係から所有者を解決する設計としています。

```text
Item.pattern
    ↓
Pattern.field_child
    ↓
Child.uid
    ↓
Drupal User
```

Pattern.uidとChild.uidが一致し、現在ログインしているUserと同じであることを認可条件とします。

これにより、所有者情報の二重管理と参照関係の不整合を避けることを目指しています。

所有権判定・アクセス制御の実装とテストは後続工程です。

### Item保存基盤

独自Content Entityであるmochimono_itemを実装し、DrupalのEntity APIとSQLストレージを利用してPostgreSQLに保存します。

- Entity ID・UUID
- PatternへのEntity Reference
- 持ち物名
- チェック状態
- 表示順
- アイコンキー
- 作成・更新日時

新規モジュール導入と既存設定からの更新経路について、Kernelテストによるスキーマ・既定値・既存データ保持の検証を行っています。

Entity Referenceの定義だけではSQLの外部キーやCASCADE削除は保証されないため、関連Entityの削除処理はDrupal Entity APIを用いて明示的に実装する方針です。

詳細：[DB・ER設計](docs/design/database/er-diagram.md)

## 8. セキュリティ・品質管理

### セキュリティ設計

家庭内の情報を扱うアプリケーションとして、以下を重視しています。

- 家族アカウント単位のデータ分離
- サーバー側での所有権・参照関係の検証
- 匿名・別Userによる不正アクセスの拒否
- 直接URL・フォーム・Ajax・参照候補からの情報漏えい防止
- Drupal標準のCSRF保護とTwigエスケープの活用
- 実在する子どもの情報を使用しない開発・テスト
- 秘密情報・DBダンプ・端末固有設定のGit管理からの除外

アプリケーション固有のアクセス制御は設計済みで、実装・機能テストは後続工程です。

### CI・自動テスト

GitHub Actionsを使用して、main向けのPull Requestやmainへのpush、手動実行時に品質検証を行います。

```mermaid
flowchart TD
    A["Pull Request / Push / 手動実行"]
    A --> B["Checkout / DDEV起動"]
    B --> C["Composer install / validate / audit"]
    C --> D["PHP Lint"]
    D --> E["Drupal Coding Standards"]
    E --> F["PostgreSQL準備"]
    F --> G["PHPUnit Kernel Test"]
    G --> H["quality-check"]
```

### 検証実績

| 検証項目 | 結果 |
| --- | --- |
| DDEV・Drupal・PostgreSQLの起動 | 確認済み |
| PostgreSQLスキーマ・Item保存基盤 | Kernelテスト済み |
| モジュール新規導入・更新経路 | Kernelテスト済み |
| PHPUnit Kernel Test | 3件・198アサーション成功 |
| CIでのクリーン環境起動 | 成功 |
| 意図的なPHP構文エラーの検出 | 確認済み |
| 意図的なテスト失敗の検出 | 確認済み |
| PUB-01のPRに対するCI | 成功 |
| mainのCI（2026年12月3日確認、`5b7e3ab`、Run `46960169354`） | `quality-check` と全12ステップが成功。PHPUnit 3テスト・198アサーション、Composer auditの脆弱性報告0件 |
| PR #49のCI（2026年12月3日、`9742e9c`、Run `46974680382`） | 全12ステップ成功。PHPUnit 3テスト・198アサーション、5.204秒。Composer auditの脆弱性報告0件 |
| PR #49マージ後のmainのCI（2026年12月3日、`db2f916`、Run `46975310988`） | 全12ステップ成功。PHPUnit 3テスト・198アサーション、6.580秒。Composer auditの脆弱性報告0件 |

意図的に失敗するコードを用いて、CIが正常系だけでなく異常系を検出できることも確認しています。検証用コードは削除済みです。

- [CI運用ガイド・ローカル再現手順](docs/development/ci-guide.md)
- [PUB-01のCI実行結果](https://github.com/shohei-kan/mochimono/actions/runs/46584882279)
- [mainのCI実行結果（2026年12月1日、`7fe16ec`）](https://github.com/shohei-kan/mochimono/actions/runs/46592811682)
- [mainのCI実行結果（2026年12月3日確認、`5b7e3ab`）](https://github.com/shohei-kan/mochimono/actions/runs/46960169354)

- [PR #49のCI実行結果](https://github.com/shohei-kan/mochimono/actions/runs/46974680382)
- [PR #49マージ後のmainのCI実行結果](https://github.com/shohei-kan/mochimono/actions/runs/46975310988)

### 公開前セキュリティ監査

2026年12月1日に初回監査、12月3日に最終監査を実施し、開発者の承認後にソースコードを公開しました。公開後、mainへの変更はPR経由で、`quality-check` の成功とmainへの追従が必須であることを確認しました。

| 監査項目 | 監査時点の結果 |
| --- | --- |
| Gitleaksによる秘密情報検査 | 検出0件 |
| Composer audit | 既知の脆弱性報告0件 |
| 個人情報・実データ | 確認範囲で混入なし |
| ライセンス | 適用範囲を明文化済み |
| GitHub Actions | 最小権限・外部ActionのSHA固定 |

これらは監査時点の結果であり、将来の安全性を保証するものではありません。

詳細：[公開前監査概要](docs/development/public-release-summary.md)

## 9. 開発プロセスと生成AIの活用

本プロジェクトでは、ChatGPTとCodexを活用しながら、開発者自身が要件・設計・実装方針の最終判断を行っています。

個人開発でありながら、チーム開発を意識した開発フローを取り入れ、Issueによるタスク管理、ブランチ単位での実装、Pull Requestによる変更管理、CIによる品質検証を行っています。

また、生成されたコードを読み解き、Drupalの標準処理と独自実装の責務、メソッドの実行順序、変数やデータの流れを理解することで、技術習得につなげています。

### 役割分担

| 担当 | 主な役割 |
| --- | --- |
| 開発者 | 要件定義・設計判断・コード理解・動作確認・最終承認 |
| ChatGPT | 要件・設計の整理支援・技術調査・コードレビュー支援・GitHub管理 |
| Codex | コーディング・テスト実装・ローカル環境での検証 |
| GitHub Actions | 自動テスト・コード品質・依存関係の検証 |

### 開発フロー

```mermaid
flowchart TD
    A["要件定義・設計"]
    A --> B["Issueによる作業管理"]
    B --> C["Codexによる実装・テスト"]
    C --> D["コード理解・差分レビュー"]
    D --> E{"開発者の承認"}
    E -->|修正| C
    E -->|承認| F["Commit / Push / Pull Request"]
    F --> G["CI・最終レビュー"]
    G --> H{"開発者の最終承認"}
    H -->|修正| C
    H -->|承認| I["Merge"]
```

AIを単なるコード生成ツールとしてではなく、設計・実装・検証・学習を支援する開発パートナーとして活用しています。

関連：[コードレビューガイド](docs/development/code-review.md) / [実装計画](docs/development/implementation-plan.md) / [AGENTS.md](AGENTS.md)

## 10. ローカルセットアップ

### 前提環境

- Git
- Docker Desktopなどの対応するDocker実行環境
- DDEV

Macでの開発環境では、DDEV v1.25.6、PHP 8.4、Drupal 11.4.14、PostgreSQL 16、Drush 13.8.1.0を確認しています。

### 新規環境の構築

以下は新規のローカル開発環境を対象とした手順です。公開リポジトリはGitHub認証なしでHTTPSからCloneできることを確認済みです。同名のDDEVプロジェクトが既にある場合は、[別フォルダで再現する手順](docs/development/local-development.md#別フォルダでの再現手順)を参照してください。

```bash
git clone https://github.com/shohei-kan/mochimono.git
cd mochimono

ddev start
ddev composer install

ddev psql -d db -v ON_ERROR_STOP=1 \
  -c 'CREATE EXTENSION IF NOT EXISTS pg_trgm;'
```

Drupalを初期化します。

**注意：site:installは新規DB専用です。既存サイトで実行するとデータが削除される可能性があります。**

```bash
ddev drush site:install standard --site-name=Mochimono
ddev drush en mochimono -y
ddev drush status
ddev launch
```

Drupalの初期化時に出力される管理者パスワードやログイン用リンクは公開しないでください。

現在はDrupal標準画面と実装済みのデータ保存基盤を確認する段階です。設計資料に掲載している独自UIは未実装です。

### 品質検証

Composerの整合性と脆弱性を確認します。

```bash
ddev composer validate --no-check-publish
ddev composer audit
```

PHPUnit Kernelテストを実行します。

```bash
ddev exec mkdir -p /tmp/mochimono-phpunit-output

ddev exec env \
  SIMPLETEST_DB=pgsql://db:db@db/db \
  BROWSERTEST_OUTPUT_DIRECTORY=/tmp/mochimono-phpunit-output \
  vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  --display-all-issues --fail-on-all-issues --fail-on-empty-test-suite \
  web/modules/custom/mochimono/tests/src/Kernel
```

接続情報はDDEVのローカルテスト用既定値です。

既存サイトの更新手順、Xdebug、環境構築時の検証記録などは[ローカル開発ガイド](docs/development/local-development.md)を参照してください。

CI全体の再現手順は[CI運用ガイド](docs/development/ci-guide.md)に記載しています。

## 11. ディレクトリ構成

```text
mochimono/
├── .ddev/
├── .github/
│   ├── ISSUE_TEMPLATE/
│   └── workflows/
├── assets/
│   └── brand/
├── docs/
│   ├── requirements/
│   ├── design/
│   ├── decisions/
│   └── development/
├── web/
│   └── modules/
│       └── custom/
│           └── mochimono/
│               ├── config/
│               ├── src/
│               └── tests/
├── composer.json
├── composer.lock
├── AGENTS.md
├── LICENSE
└── README.md
```

主要な管理対象のみを掲載しています。Drupal CoreやComposerによる生成ファイルなどは省略しています。

## 12. 設計・開発ドキュメント

| 分類 | ドキュメント |
| --- | --- |
| 要件定義 | [requirements.md](docs/requirements/requirements.md) |
| アーキテクチャ | [architecture.md](docs/design/architecture.md) |
| DB・ER設計 | [er-diagram.md](docs/design/database/er-diagram.md) |
| 画面設計 | [screen-design.md](docs/design/screens/screen-design.md) |
| UIデザインシステム | [p0-ui-design-system.md](docs/design/screens/ui/p0-ui-design-system.md) |
| 画面実装仕様 | [p0-screen-implementation-spec.md](docs/design/screens/ui/p0-screen-implementation-spec.md) |
| カラートークン | [color-tokens.md](docs/design/screens/ui/color-tokens.md) |
| ワイヤーフレーム | [wireframes](docs/design/screens/wireframes/README.md) |
| 設計判断 | [ADR](docs/decisions/) |
| 実装計画 | [implementation-plan.md](docs/development/implementation-plan.md) |
| ローカル開発 | [local-development.md](docs/development/local-development.md) |
| CI運用 | [ci-guide.md](docs/development/ci-guide.md) |
| コードレビュー | [code-review.md](docs/development/code-review.md) |
| 公開前監査 | [public-release-summary.md](docs/development/public-release-summary.md) |
| AI開発ルール | [AGENTS.md](AGENTS.md) |
| ブランド素材 | [assets/brand](assets/brand/README.md) |

仕様の正本はdocs配下の設計文書とし、設計判断の理由はADR、変更内容と検証結果はIssue・Pull Requestに記録します。

## ライセンス

Mochimono独自のソースコード、Drupal Config、テスト、CIワークフロー、開発設定、Markdownの設計・開発文書は、GNU General Public License version 2 またはそれ以降（GPL-2.0-or-later）で提供します。ルートにはGNU GPL version 2の正式な英文を収録しています。第三者の依存関係や素材には、それぞれのライセンスと著作権表示が適用されます。

[GPL version 2の全文](LICENSE)

ロゴ、ファビコン、アバターなどのブランド画像と、画面設計用のワイヤーフレームPNGは、ChatGPTで生成した画像またはその加工物です。これらの画像には、画像素材の利用条件が適用されます。

[画像素材の利用条件](assets/brand/LICENSE.md) · [ワイヤーフレームの適用範囲](docs/design/screens/wireframes/README.md#画像素材の利用条件)
