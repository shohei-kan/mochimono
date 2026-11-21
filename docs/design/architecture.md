# アーキテクチャ設計 — Mochimono Drupal版

**状態：設計確定／実装・デプロイ・テスト未実施（2026-11-20）**。

関連：[要件定義](../requirements/requirements.md) / [画面設計](screens/screen-design.md) / [UIカラートークン設計](screens/ui/color-tokens.md) / [DB・ER図](database/er-diagram.md) / [ADR 0001](../decisions/0001-drupal-data-model.md) / [ADR 0002（DDEV）](../decisions/0002-ddev-local-development.md)

## 1. 基本設計

| レイヤー | 技術・責務 |
| --- | --- |
| Web/CMS | Drupal 11、PHP 8.4（M-03で予定、互換性・実動作を検証） |
| テンプレート | Twig + カスタムテーマ（子ども向けUI）。色は `--mm-` 付きCSSトークンをテーマのアプリ領域で一元管理（[設計](screens/ui/color-tokens.md)） |
| フォーム | Drupal Form API、Ajax API、Core Nodeフォーム・Userログイン |
| データ | PostgreSQL 16（`pg_trgm`有効化・検証）、Drupal Entity API |
| データモデル | User（Core）／Child・Pattern（Node bundle）／Item（独自Content Entity） |
| ローカル実行 | **DDEV**（`drupal11` / `web` docroot / `nginx-fpm` / PHP 8.4 / `postgres:16`）。DockerはDDEV内部で利用 |
| 開発CLI | Composer、Drush、Xdebug（DDEV経由）、Drupal Config Export |
| 仕様の守備範囲 | P0の再現可能なGitHub成果物を優先。公開デモ・AWSは対象外 |

- **React、DRF、独立したREST APIは採用しない**。サーバーレンダリングを中心とし、チェック操作の部分更新にDrupal Ajaxを使う。
- 1家族=1Drupal UserとしてChildプロフィールを持つ。家族内の人ごとの個別権限はなし。
- 実装コードはDrupalの標準機能に沿う。Node bundleやフィールドの定義はConfig管理し、Item Entityはコードで定義する。
- Childの**シマエナガ4種**（`ribbon`/`scarf`/`beret`/`flower`）と4色背景はDrupal Configの固定キーで管理し、テーマ内の承認済み固定PNG（`assets/brand/avatars/`を原本とする）とCSS色にマッピングする。子ども選択の可変グリッドは[共通UI設計](screens/ui/p0-ui-design-system.md)に従う。

## 2. システム全体

```mermaid
flowchart LR
    U[スマートフォン・PCのブラウザ] -->|HTTP ローカル／HTTPS 公開時| W[Drupal Web/PHP]
    W --> A[Drupal Core User / Session]
    W --> M[独自mochimonoモジュール]
    W --> T[Twig / Drupal Form API + Ajax]
    M --> E[Entity API / Node・Item]
    A --> E
    E --> DB[(PostgreSQL 16+ pg_trgm)]
    C[Composer / Drush / Config Export] -.-> W
```

- ブラウザからはDrupal Route・Twigページ・Form APIフォームへアクセスする。
- 認証・CSRF保護・フォーム検証はDrupalの標準基盤を使う。**所有権の判定は独自に設計し、必ずサーバーで行う**。
- DDEVの開発用URLとローカルルーターを利用する。PostgreSQLの外部ネットワーク公開ポートは追加せず、一般公開サーバーへの配備とは区別する。
- 機密値はコンテナ環境変数・安全なローカル設定へ置き、Gitへ登録しない。

## 3. Drupalの責務分担

| コンポーネント | 何をするか | 何をしないか |
| --- | --- | --- |
| Drupal Core User | ログイン・ログアウト・Session・管理者によるUser管理 | 公開セルフ登録（無効）、Childプロフィール機能 |
| Child Node (`child`) | 名前・所有者・Drupal標準CRUD、P0で`field_avatar_key`と`field_card_color_key`を管理 | Pattern/Itemの自動CASCADEや任意画像アップロードはしない |
| Pattern Node (`pattern`) | 名前・Owner・`field_child`参照・`field_icon_key` | ほかのUserのChild参照を許さない |
| Item Content Entity (`mochimono_item`) | `name`・`pattern`・`is_checked`・`position`・`icon_key` | 独立したUser`uid`を持たない |
| 独自Controller/Twig | 子ども選択・チェック一覧・管理ハブ・管理一覧 | クライアントのIDだけで閲覧を認可しない |
| Drupal Form API | チェック、ItemのEntityフォーム、確認フォーム | GETやフォーム構築中にチェックを保存しない |
| Domainサービス（独自） | 所有者解決、参照検証、Pattern初期選択、集計、削除連鎖等の共通処理 | Drupal標準Entity CRUDを不必要に置き換えない |
| Drupal Config | Node bundle・フィールド・権限・設定を再現 | 実在するUser/Child/Pattern/Itemを配布しない |

**実装時の配置案（未作成）**：`web/modules/custom/mochimono/`にrouting・services・Controller・Form・Entity・Access・tests、`web/themes/custom/mochimono_theme/`にTwig/CSS/JS。色は `docs/design/screens/ui/color-tokens.md` の設計をテーマの共通CSSへ反映する（アプリ領域にスコープし、Drupal Core管理画面のスタイルを巻き込まない）。具体的なクラス名・Route名はPhase 3〜4で決める。

## 4. 画面とルーティングの責務

| 画面ID | 目的 | 実装方式・注意 |
| --- | --- | --- |
| SCR-001 | ログイン | Drupal標準Userフォーム、一般User登録無効 |
| SCR-002 | 子ども選択 | 自UserのChildだけカード表示、設定ハブ入口 |
| SCR-003 | チェック | Pattern横タブ、Ajaxチェック、進捗・完了。編集・削除・ログアウトは置かない |
| SCR-004 | Child管理 | 専用管理一覧＋標準Node add/edit、専用削除確認 |
| SCR-005 | Pattern管理 | Child選択＋標準Node add/edit、専用削除確認 |
| SCR-006 | Item管理 | Child/Pattern選択＋Item Entity form、削除確認。P1リセット入口 |
| SCR-007 | 削除確認 | Child/Pattern/Item名と連動削除件数、`ConfirmFormBase`等 |
| SCR-008 | 手動リセット確認 | **P1**。選択Patternだけを解除 |
| SCR-009 | コピー | **P2**。別Childへ独立コピー |
| SCR-010 | 設定ハブ | 3管理メニュー、チェック戻り先、ログアウト |

[screen-design.md](screens/screen-design.md)のQ1〜Q16を画面の正本とする。Route名／URL名をここで先に断定しない。

### 4.1 チェックと進捗のシーケンス（P0）

```mermaid
sequenceDiagram
    participant Browser as ブラウザ
    participant Form as Drupal Form API / Ajax
    participant Auth as 独自認可・参照検証
    participant DB as Drupal Entity API / PostgreSQL
    Browser->>Form: Item ID / Pattern文脈 / 希望is_checked / CSRF
    Form->>Auth: User と Item→Pattern→Child を照合
    alt 無効・他User
        Auth-->>Form: アクセス拒否
        Form-->>Browser: エラー、保存成功は表示しない
    else 有効
        Auth-->>Form: 更新可能
        Form->>DB: is_checkedを希望状態で保存
        DB-->>Form: 保存済み状態
        Form->>DB: 対象Patternのchecked_count / total_countを再集計
        DB-->>Form: 保存後の集計値
        Form-->>Browser: Ajaxで対象行と進捗を置換
    end
```

- **ボタン/ラベルで行全体を操作**する。二重反転を防ぐため`toggle`ではなく明示的な最終値を送る。
- フォーム送信と権限検証が成功するまでは保存完了扱いにしない。認可の判定対象は画面パラメータでなく実Entityの参照先。
- Q4では行・進捗だけをAjax更新し、フォーカス・スクロール位置を極力保持する。
- Q10ではソートキーは`position, id`で固定し、`is_checked`で並べ替えない。
- Q11は`total_count > 0 && checked_count == total_count`のみ完了表示。失敗時・0件では完了しない。
- チェック送信の直列化または送信中の操作禁止により、古いAjax応答による進捗巻き戻りを抑える。実ブラウザで検証する。

### 4.2 パターンの初期表示（Q9）

1. 通常の子ども選択経由では、Drupal `user.data`に保存したUser+Child別の前回Pattern IDを読む。
2. Patternが存在し、当該Childに属し、`Pattern.uid = Child.uid = current_user.uid`を満たすことを確認する。
3. 有効ならそのPatternを表示。履歴なし・不正・削除済みなら当該Childの最初に登録されたPattern（`created`→`nid`昇順）を表示する。
4. ユーザーがタブで明示的にPatternを選んだとき、有効性を確認したうえで`user.data`へ保存。Itemチェックや管理対象変更では履歴を上書きしない。
5. **Q8の設定からの明示的な戻り先を最優先**。元Patternが削除済みならPattern未選択で案内し、Q9による自動フォールバックは行わない。

`user.data`は利便性の記録であり認可情報ではない。別端末でも同一Userであれば選択履歴を共有する。

### 4.3 設定の対象選択と戻り先（Q7/Q8/Q14）

- **管理対象**：設定に入った時点のChild/Patternを管理画面の初期選択として引き継ぐ。管理画面内で別Child/Patternへ切り替えられる。Childを変更するとPattern選択は解除する。
- **チェックへの戻り元**：設定に入る直前のChild/Patternを別値として固定する。管理中の選択変更で上書きしない。安全な自アプリRouteの明示的な画面文脈として持つ方法を優先（別タブが互いに干渉しない）。
- **CRUD成功後の戻り先**：Q14に従って操作した管理一覧へPOST→Redirect→GETする。チェックへの戻り元とは独立。
- 元Child削除なら子ども選択へ、元Patternだけ削除済みなら元ChildのPattern未選択画面へ戻す。直接URL、戻り先パラメータ、`destination`は検証必須。

## 5. 認証・認可・攻撃面

### 5.1 データ境界

```text
Drupal currentUser.uid
   ├─ Child Node.uid （一致必須）
   ├─ Pattern Node.uid （一致必須）
   │      └─ field_child → 上記Child（同じuid）
   └─ Item：独自uidなし
          └─ Item.pattern → Pattern → Child → User
```

**アクセス判定の原則**：

1. ページ表示・一覧クエリ・フォーム初期表示・送信処理・Ajax・Entity Reference候補の各場所で自Userスコープに絞る。
2. `node/123`など標準のNode直接URL、edit/deleteフォーム、公開されたEntityのcanonicalルート、JSON等の経路がないか確認する。**UIからリンクを外すだけでは保護にならない**。
3. ChildとPatternのEntity access（view/update/delete/create）に所有権と親子関係を反映し、ItemにはカスタムAccessControlHandlerを設ける設計とする。DrupalのNode access結果・既定権限との合成挙動をテストする。
4. 管理者によるUser作成・管理を家族用Userに許可しない。家族用Userのcontent権限が全Node閲覧を許す状態で残らないよう管理する。
5. Drupal AccessResultのcacheability、render cache、page cacheのUserごとの分離を確認する。個人向けページは安全を優先して必要に応じてキャッシュを無効化する。
6. `field_child`や`pattern`の参照先は表示時・保存時とも同じUser・正しい親に限定する。名前の重複・所有者不一致をフォームとEntityレベルで検証する。
7. Twigでは通常の自動エスケープを維持し、フォームはForm APIのCSRF処理を使う。外部URLへの無制限リダイレクトを避ける。

### 5.2 削除の設計

- Child削除 → 対象Child配下のPatternを探し、それらのItemを先に削除し、Pattern、Childの順で削除する。
- Pattern削除 → 配下のItemを先に削除し、Patternを削除する。
- **Node参照フィールドは自動Cascadeの保証ではない**。Drupal Entity APIによる削除ライフサイクルを明示的に実装する。
- 可能な範囲でDBトランザクションと例外処理を使い、途中失敗で不整合が残らないことをテストする。Drupalのストレージ・フック・副作用を確認したうえで設計する。
- 削除確認GETで対象名・関連件数を集計し、POST直前にも認可と関連関係を確認する。Q15の専用確認画面で「やめる」なら保存しない。
- P1リセットは**削除ではない**。選択Patternの`is_checked`だけをFALSEにする。

## 6. DB・一意性・並び順

- NodeはNodeテーブル群（`node`、`node_field_data`、`node__field_child`など）へ保存され、Child・Pattern専用の独立SQLテーブルを必須としない。
- Itemは独自Content Entityストレージ。フィールドは[er-diagram.md](database/er-diagram.md)を参照。
- 名前は前後空白除去後1〜30文字。Child/User、Pattern/Child、Item/Patternの各スコープで重複不可。**Node横断テーブルの単純なSQL UNIQUEだけで保証できると想定しない**。
- P0はフォーム/Entity validationで同名を検出。並行作成時の競合はテストして、強制方法・必要な制限を実装段階で確定する。
- Item表示は`position`→`id`昇順。P0では初期位置を作成時に割り当て、P2でのみ並べ替えUIを追加。
- `icon_key`はPattern/ItemにP0から保持（既定`other`、Itemは最大40文字）。UIの選択機能はP1。

## 7. 実行環境・設定・テスト

### 7.1 ローカル開発環境（Phase 1／M-03で実装）

- **DDEVがDockerコンテナを管理する。** M-03で`.ddev/config.yaml`の`drupal11`、docroot=`web`、`nginx-fpm`、PHP 8.4、`postgres:16`を実装・検証する。
- 独立したアプリ用Composeファイルを手書きする前提にはしない。DDEVのWeb/DBに加えルーター等が存在するため、**2コンテナ限定にはしない**。
- PostgreSQL 16で`pg_trgm`を対象DBへ有効化・検証。公式ドキュメント：<https://www.drupal.org/docs/getting-started/system-requirements/database-server-requirements>。
- DDEV共有設定、`composer.lock`、DrupalのConfig Export、モジュールコードをGit管理する。`vendor`、DB実データ、秘密値、個人固有のDDEV設定は管理しない（M-01で除外を整備）。
- `ddev start`・`ddev launch`・`ddev composer`・`ddev drush`・`ddev psql`等を**M-03で実行・確認してからREADMEへ記載**する。現時点では起動・再現テスト未実施。
- CoreのDrupal管理画面と一般User画面を確認できること。テストデータは架空名のみ。

### 7.2 テスト（P0）

| 検証対象 | 観点 |
| --- | --- |
| Unit / Kernel | 名前の制約、所有者解決、集計、前回Pattern選択、連鎖削除 |
| Functional / Browser | ログイン・ログアウト、子ども選択、CRUDと確認、チェックと進捗、Ajax保存 |
| 権限 | 匿名/別User/親子参照不整合で一覧・直接URL・POST/Ajax・キャッシュにアクセスできない |
| エラー | 送信失敗、連打、重複、削除済み戻り元、Item 0件、Cookie/Session切れ |
| セットアップ | 新しいボリュームからインストールし、設定再現後にテストを実行できる |

実装時にはDrupalのFunctionalJavascriptテストなど、実際に利用できるテスト基盤とブラウザ環境を確認する。**自動化できないチェックを「テスト済み」と書かない**。

## 8. リスクと代替案

| リスク | 対策 |
| --- | --- |
| DrupalのNode標準表示が家族間で見えてしまう | Node access・権限・直接URL・Render Cacheをテスト。必要なら標準canonical表示を閉じる |
| Nodeに跨る一意性・同時更新 | Entity制約と実DBの競合テストを用意、保証方法を別Issueで確認 |
| Ajaxのフォーム再構築や二重更新 | 明示した最終値を保存し、状態表示をサーバー正本で統一。フォーカス・並びを検証 |
| Entity削除で一部だけ残る | 親子を明示削除し、例外処理・トランザクション・テスト |
| P1/P2の作り込みで納期超過 | P0の再現性、認可、テスト、コードレビューを優先 |
| Drupalのマイナーバージョン差分 | Composer lockと設定同期を正本とし、互換性を確認して更新 |

DrupalとEntityの判断は[ADR 0001](../decisions/0001-drupal-data-model.md)、DDEV採用は[ADR 0002](../decisions/0002-ddev-local-development.md)を参照。