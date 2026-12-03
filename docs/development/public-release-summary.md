# Mochimonoの公開前監査概要

**監査日：2026年12月1日**

ソースコードの公開に向けて、機密情報・個人情報の混入、開発環境の設定、依存関係、ライセンス、CIの実行権限を確認しました。目的は、開発中のソースコードを共有するための確認です。アプリケーションの外部公開は監査の対象外です。

| 確認項目 | 監査時点の結果 |
| --- | --- |
| 秘密情報とGit履歴 | Gitleaksで現行の追跡ファイル、取得可能なGit履歴、コミットメッセージを検査し、秘密情報の検出は0件でした。 |
| 個人情報 | 追跡された画像と取得可能な旧版を目視し、現行の画面例やテストは架空データを使っていることを確認しました。確認範囲で実在する子どもや家族の個人情報の混入は見つかりませんでした。 |
| Drupal・DDEV | ローカルのDrupal設定と開発用DB設定がGit管理外であること、共有のDDEV設定で開発環境を再現する構成であること、ローカルで公開セルフ登録が無効であることを確認しました。 |
| Composer | `composer validate` が成功し、監査実施時の `composer audit` では既知の脆弱性の報告は0件でした。開発用を含む依存パッケージのライセンス表示も確認しました。 |
| ライセンス | 独自コード・設定・文書にはGPL-2.0-or-laterを適用し、画像素材の利用条件は別途明記しました。第三者の依存ライブラリにはそれぞれの条件が適用されます。 [リポジトリのライセンス](../../README.md#ライセンス) |
| GitHub Actions | CIの既定トークンとワークフロー権限を読み取り専用とし、使用する外部Actionを限定しています。外部Actionは完全なコミットSHAで固定しています。 [CIの構成と再現手順](ci-guide.md) |
| 自動テスト | CIではComposerの検査、PHP構文検査、Drupalのコーディング規約検査、PostgreSQLを使用するPHPUnit Kernelテストを実行します。監査時のmainの手動実行は成功し、3件・198アサーションを確認しました。 |

公開直前に、公開対象のHEADとGit参照、監査後に追加された変更やCIログを再点検します。詳細な監査記録は非公開で管理しています。

## 最終監査（2026年12月3日）

### ローカル監査

| 確認項目 | 結果 |
| --- | --- |
| 公開対象 | HEAD `5b7e3ab`。現行の追跡ファイル74件、取得可能なPR参照19件。取得可能なGit参照から到達できる83コミットを確認。 |
| 秘密情報 | Gitleaksで現行ファイル、取得可能な履歴、コミットメッセージ、初回監査後の差分を検査し、検出0件。 |
| 依存関係・ライセンス | Composer auditの脆弱性報告0件。ロック済み179パッケージのライセンス欄に欠落なし。 |
| コード品質 | PHP lint、Drupal Coding Standards、DrupalPracticeが成功。 |
| 自動テスト | PHPUnit Kernelテスト3件・198アサーション成功。 |
| 文書 | Markdownの相対リンク・アンカー154件、Mermaid 4図の構文検査が成功。 |

### GitHub上の監査

ChatGPTがGitHub APIでIssue 28件、PR 19件を確認しました。取得範囲では通常コメント、インラインコメント、PRレビューは各0件でした。Actionsログ11件を取得し、正常系CI 9件の成功と、意図的な異常系CI 2件の失敗を確認しました。監査時に取得可能なArtifactsとReleasesは各0件で、Wiki・Pages・Discussionsは無効でした。

Actionsログの検査は限定的なパターン検索です。検査対象外の形式も含めた秘密情報の不存在は保証できません。

### 管理設定

2026年12月1日にGitHub ConsoleとAPIで管理設定を確認しました。12月3日に管理者から、前回監査以降、管理設定、Secrets、Variables、外部連携、Collaborator、GitHub Appsの権限に変更がないとの申告を受けました。継続確認の根拠は前回の監査結果と管理者申告です。全管理設定の最新値のAPI再取得は未実施です。

### 公開用情報の整備

公開対象のIssue・PRに含まれていた個別の応募情報は、汎用的なポートフォリオ公開の表現に変更しました。旧版の編集履歴の削除は、管理者の完了申告を記録しています。

### 未確認範囲と残存リスク

- 取得不能なGit参照・履歴、削除済み情報の外部コピー、画像の細部と一部のメタデータは確認範囲外です。
- AI生成素材の権利に関する一般的な不確実性と、GitHub Appsの権限に伴うリスクが残ります。
- 公開後にmainの保護と必須CIチェック、外部ForkのWorkflow承認、利用可能なセキュリティ機能を確認します。
- 家族間のアクセス制御は未実装です。監査対象はソースコードの公開準備で、アプリケーション自体の外部公開は対象外です。

この監査時点では、リポジトリの公開可否は開発者の最終承認待ちでした。

## 公開後の確認（2026年12月3日）

PUB-01（#43）、PUB-02（#46）、PUB-03 Phase Aを完了しました。開発者が最終監査を承認し、ソースコードリポジトリを公開しました。公開対象HEADは `db2f916` です。アプリケーション自体の外部公開は対象外です。

| 確認根拠 | 結果 |
| --- | --- |
| GitHub API | 公開状態、mainのHEAD、About・Topics、Wiki無効化、mainに適用されるRulesetと必須CIを確認しました。PR #49とマージ後mainのCIは全12ステップが成功しました。 [PRのCI](https://github.com/shohei-kan/mochimono/actions/runs/46974680382) · [mainのCI](https://github.com/shohei-kan/mochimono/actions/runs/46975310988) |
| mainの保護 | `protect-main` はActiveで、既定ブランチが対象です。既存の設定確認記録ではBypassなし。PR経由、`quality-check` 成功、mainへの追従、レビューコメントの解決が必須です。Force pushと削除は禁止されています。リポジトリのマージ方式は既存の設定確認記録でSquash Mergeのみ有効です。 |
| スクリーンショット | Dependency graph、Dependabot alerts、Malware alerts、Dependabot security updates、Secret Protection、Push protectionの有効化を確認した記録があります。 |
| 開発者の完了報告 | 公開後のActions保護設定、外部ContributorのWorkflow承認、Private vulnerability reportingの有効化を確認したとの報告を受けています。 |
| 未認証アクセス | 公開README、主要設計資料、LICENSE、ロゴとワイヤーフレームを取得し、公開HEADの内容と一致を確認しました。Actionsの実行結果と、`passing` を示すCIバッジのSVGを取得しました。 |
| 未ログインのブラウザ | Chromeで公開README、ロゴとワイヤーフレーム3点、Mermaid 4図、ライセンスページを表示できました。 |
| 未認証Clone | Gitの認証設定を隔離して公開HTTPSからCloneし、HEAD `db2f916`、追跡ファイル74件、クリーンな作業ツリーを確認しました。 |
| 隔離DDEV | 未認証Cloneから通常起動、Composer導入、Drupal初期化、Mochimonoの有効化、HTTP 200を確認しました。再起動後も検証データと `pg_trgm` を保持し、CI相当の検査とKernelテスト3件・198アサーションに成功しました。 [ローカル開発ガイド](local-development.md#公開リポジトリからの再現検証2026年12月3日) |

PHPはCodeQLの対応言語に含まれないため、CodeQLは未導入です。 [GitHub公式の対応言語](https://docs.github.com/en/enterprise-cloud@latest/get-started/learning-about-github/github-language-support)

Actions管理設定の最新値をAPIで再取得すること、Dependabot auto-triageの有効ルールの内容、Social previewの実表示は未確認です。取得不能なGit履歴・外部コピー・一部画像のメタデータは引き続き監査範囲外です。
