# ADR 0002：ローカル開発環境をDDEVに統一する

- **状態**：採用（設計上の決定。環境構築・動作検証は未実施）
- **日付**：2026-11-21
- **関連**：[ADR 0001](0001-drupal-data-model.md) / [アーキテクチャ](../design/architecture.md) / [実装計画](../development/implementation-plan.md) / [M-03](https://github.com/shohei-kan/mochimono/issues/6)

## 背景

[ADR 0001](0001-drupal-data-model.md)の決定6では「PostgreSQL 16以上（`pg_trgm`）を保存先にし、Docker Composeでローカル開発する」とした。その後、Mac M1でDrupal 11・PHP・PostgreSQL環境を短期間で整え、Composer/Drush/XdebugとVS Codeデバッグを学ぶため、M-03で**DDEV採用**を決定。旧Compose前提の文書を統一する。

## 決定

1. **ローカル開発の標準はDDEV**。DDEV内部ではDockerを利用するが、独立したアプリ用`docker-compose.yml`/`Dockerfile`の手作りをMVPの必須条件にしない。
2. M-03の初期構成は **DDEV project type `drupal11`、docroot `web`、PHP 8.4、Webサーバー `nginx-fpm`、DB `postgres:16`** とする。対応する設定とバージョン互換性はM-03で検証し、共有用`.ddev/config.yaml`で再現する。
3. PostgreSQL 16のDrupal対象DBで**`pg_trgm`を有効化・検証**する。既存データがある環境でDB種別・バージョンを安易に切り替えない。
4. **Composer・Drush・XdebugはDDEV経由**で使用し、MacへのPHPやPostgreSQL直接導入を前提としない。VS CodeのXdebug接続はM-03の受け入れ条件。
5. DDEV共有設定・`composer.lock`・Drupal Config Export・アプリソースをGitで管理。秘密値・DB実データ・端末固有設定は含めない。具体的な`.gitignore`はM-01で整備する。
6. DDEVはWeb/DB以外にルーター等も管理するため、**「コンテナは2個だけ」の制約は設けない**。P0で本番デプロイ・外部公開構成を決めない。
7. Gitでは共有設定 **.ddev/config.yaml**、**composer.lock**、Config Export、アプリソースを追跡し、**.ddev/config.local.yaml**・端末固有設定・生成物・実データ・DBダンプ・秘密値を除外する。**.env**を必須にせず、プロジェクト独自の環境変数が必要になった時点で秘密値を含まない `.env.example` を追加する。実際の秘密値はGit管理外のローカル環境変数／設定から渡す。コミット前にステージ差分と **git status --ignored** を確認し、Git authorはGitHub noreplyメールを使う。
8. M-03で起動・設定復元・DB・Xdebugを**実測してREADMEへ記録**する。想定コマンドをテスト済みとして扱わない。

## 採用理由と代替案

| 選択肢 | 判断 |
| --- | --- |
| **DDEV** | 採用。Drupal向けのWeb、PHP、DB、開発CLIをまとまった設定で扱い、Mac M1でのセットアップとレビューを単純化できる |
| 独立したDocker Compose（当初案） | 今回は不採用。柔軟だがWeb/DB/ルーター/Drupalの設定と保守が増える |
| MacホストへPHP・DBを直接インストール | 不採用。ホスト環境差が出やすく、再現性を下げる |

DDEV自体とDocker実行環境の導入が必要であり、設定バージョンの実適合はM-03で確認する。

## 影響・検証

- [README](../../README.md)、[requirements.md](../requirements/requirements.md)、[architecture.md](../design/architecture.md)、[implementation-plan.md](../development/implementation-plan.md)、[AGENTS.md](../../AGENTS.md)、[code-review.md](../development/code-review.md)をDDEV前提に整合させる。
- M-01：共有DDEV設定と端末固有設定・秘密値の`.gitignore`境界。
- M-02：VS Code拡張、PHP/Twig/YAMLの編集・Xdebug準備。
- M-03：Drupal 11インストール、`ddev start`/`ddev launch`、`ddev composer`、`ddev drush`、`ddev psql`、`pg_trgm`、Xdebug、再起動、クリーン再現。
- **このADRは設計上の決定であり、DDEV/Drupalの起動・検証完了を意味しない。**

## M-01との関係

[ローカル開発ガイドのGit管理ポリシー](../development/local-development.md#git管理秘密情報)とルートの .gitignore を参照。DDEV共有設定自体はM-03で追加し、秘密を含まない .ddev/config.yaml を追跡する。

## 参考（公式）

- [DDEV Config Options](https://docs.ddev.com/en/stable/users/configuration/config/)
- [DDEV Database Server Types](https://docs.ddev.com/en/stable/users/extend/database-types/)
- [DDEV How DDEV Works](https://docs.ddev.com/en/stable/users/usage/architecture/)
