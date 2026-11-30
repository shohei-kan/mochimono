# DB・ER設計 — Mochimono Drupal版

**状態：論理モデル確定／物理テーブルと制約は実装・検証前（2026-11-20）**。

関連：[要件定義](../../requirements/requirements.md) / [アーキテクチャ](../architecture.md) / [画面設計](../screens/screen-design.md) / [ADR 0001](../../decisions/0001-drupal-data-model.md)

## 1. データモデルの基本方針

- **User**：Drupal Core User。認証主体。家族で1つのログインを共有する。
- **Child**：Drupal Nodeのbundle `child`。プロフィール。`Node.uid`を所有者とする。
- **Pattern**：Drupal Nodeのbundle `pattern`。`Node.uid`と`field_child`（Child Node参照）を持つ。
- **Item**：独自Drupal Content Entity `mochimono_item`。`pattern`参照を持ち、**独自の`uid`を持たない**。
- **Item所有権**：`Item.pattern → Pattern.field_child → Child.uid`で判定。**Pattern.uidもChild.uidと一致が必須**。
- Nodeは異なるbundleでも同じDrupal Nodeデータストレージを使う。**ChildやPattern専用の独立SQLテーブルを作る設計ではない**。

## 2. 論理ER図

```mermaid
erDiagram
    USER ||--o{ CHILD : "owns uid"
    USER ||--o{ PATTERN : "owns uid"
    CHILD ||--o{ PATTERN : "field_child"
    PATTERN ||--o{ ITEM : "pattern"
    USER {
        int uid PK
        string name
    }
    CHILD {
        int nid PK
        string type "child"
        string title
        int uid FK
        string field_avatar_key "ribbon|scarf|beret|flower"
        string field_card_color_key "pink|mint|yellow|lavender"
        boolean status
        datetime created
    }
    PATTERN {
        int nid PK
        string type "pattern"
        string title
        int uid FK
        int field_child FK
        string field_icon_key
        boolean status
        datetime created
    }
    ITEM {
        int id PK
        uuid uuid UK
        string name
        int pattern FK
        boolean is_checked
        int position
        string icon_key
        datetime created
        datetime changed
    }
```

論理図は参照と業務上の制約を表す。Drupal Node/Field APIの物理テーブルに同じ4つのテーブルが存在するという意味ではない。

## 3. 各Entityの定義

### 3.1 User（Drupal Core）

| フィールド | 内容 |
| --- | --- |
| `uid` | Drupal User ID。家族用アカウントを識別 |
| `name` | Drupal Userのログイン名 |

- 管理者によるアカウント発行を必須とし、セルフ登録は禁止。
- `uid`が違うUser同士でChild・Pattern・Itemを共有しない。
- User削除時の子データ処理は**サイト管理者運用と整合させてから実装**。Drupal標準のUser削除方式を無条件に拡張・実行しない。

### 3.2 Child（Node bundle `child`）

| フィールド | 型・既定値 | 意味 |
| --- | --- | --- |
| `nid` | Node ID | 識別子 |
| `type` | `child` | Node bundle |
| `title` | 文字列、trim後1〜30文字 | 子どもの表示名 |
| `uid` | 自UserのID、必須 | データ所有者 |
| `field_avatar_key` | `list_string`・単一値・必須。既定`ribbon` | P0の固定キー：`ribbon`、`scarf`、`beret`、`flower` |
| `field_card_color_key` | `list_string`・単一値・必須。既定`pink` | P0の固定キー：`pink`、`mint`、`yellow`、`lavender` |
| `status` | Drupal Nodeの公開状態 | 公開可否とは別に、所有者認可を必須とする |
| `created` | Drupal管理値 | 登録順判定に使用しない（Childの並びはUI仕様による） |

**一意性**：同一`uid`内の`title`。Userが異なれば同名可。

**プリセット値**：選択キーは許可リストからのみ保存。改ざんPOSTや不明なキーを拒否する。フィールド欠損の旧Childは描画時に`ribbon/pink`を安全に表示し、移行・補完は実装時に検証する。キーを自由なファイルパス／CSS値に展開しない。承認済みの`assets/brand/avatars/shimaenaga-{ribbon,scarf,beret,flower}.png`を固定マッピングする。旧`rabbit/bear/apple/strawberry`は**実装前の廃止案**として値を保存しない。

### 3.3 Pattern（Node bundle `pattern`）

| フィールド | 型・既定値 | 意味 |
| --- | --- | --- |
| `nid` | Node ID | 識別子 |
| `type` | `pattern` | Node bundle |
| `title` | 文字列、trim後1〜30文字 | 例：学校／がくどう |
| `uid` | 所有者User ID、必須 | `field_child`のChild.uidと一致が必須 |
| `field_child` | Entity Reference → Child Node、必須 | 属する子ども |
| `field_icon_key` | 文字列、`other` | プリセットアイコン識別子。UI選択はP1 |
| `created` | Drupal管理値 | 初回表示では作成時刻で昇順。並び同点ならnidで安定化 |

**一意性**：同一`field_child`内の`title`。別Childは同名可。P0ではChild間の付け替え禁止。

### 3.4 Item（独自Content Entity `mochimono_item`）

| フィールド | 型・既定値 | 意味 |
| --- | --- | --- |
| `id` | 連番のEntity ID | 識別子 |
| `uuid` | UUID | Drupal Entityの外部識別子 |
| `name` | 必須文字列、設計上はtrim後1〜30文字 | 持ち物名。Entityの `label()` が返す値 |
| `pattern` | Entity Reference → Pattern Node、必須 | 所属Pattern |
| `is_checked` | boolean、`FALSE` | 準備の状態 |
| `position` | integer、0以上、既定 `0` | 表示順 |
| `icon_key` | 文字列、最大40文字、`other` | プリセットアイコン識別子。UI選択はP1 |
| `created` | timestamp | 作成時刻 |
| `changed` | timestamp | 更新時刻 |

**重要**：Itemに`uid`フィールドを置かない。Ownerは参照先PatternとChildから解決する。`pattern`の参照先を任意に書き換えるUIはP0では提供しない。

**一意性**：同一`pattern`内の`name`。別Patternは同名可。名前のtrimとスコープ内重複の拒否はItem CRUDで実装する。

M-05では、ItemをPostgreSQLの `mochimono_item` テーブルに保存する。上表の9フィールドが列に対応し、`id` は主キー、`uuid` は一意キー、`pattern` には参照ID用インデックスがある。`label` は `name` を指すEntityキーで、値は `name` 列に入る。初期値はEntity生成時にField APIが適用する。初期の表示順を割り当てる処理はItem CRUD側に置く。DDEVのKernelテストで新規導入時と11101の適用時の列型・キー・インデックスおよび既定値を確認した。

Entity Validation APIの `validate()` は、必須値、文字数、`position` の下限、参照先の存在とbundleを検証する。`save()` と `validate()` は別の処理で、保存するコードから明示的に検証を呼ぶ。PostgreSQLでは現行テーブルの `name` と `pattern` はNULL許容で、`position` の下限もEntityのバリデーションで扱う。Entity Referenceの定義だけではPostgreSQLの外部キーやSQLのCASCADEは作られない。所有者の一致と削除連鎖は後続段階で実装する。

## 4. 物理ストレージの想定

| Drupal上の実体 | 代表的な保存テーブル等 |
| --- | --- |
| User | `users_field_data`などCore User用テーブル |
| Child/Patternの基本フィールド | `node`、`node_field_data`などCore Nodeテーブル |
| Pattern→Child参照 | `node__field_child`等、Drupal Field APIの生成テーブル |
| Childプリセット | `node__field_avatar_key`、`node__field_card_color_key`等、Drupal Field APIの生成テーブル |
| Patternアイコン | `node__field_icon_key`等、Drupal Field APIの生成テーブル |
| Item | `mochimono_item`（Drupal CoreのSQL Content Entity Storageで生成） |
| 前回選択Pattern | Drupal Core `user.data`サービスに対応する`users_data`等のUser dataストレージ（API経由で扱う） |

正確な物理テーブル名やカラム、Indexは**構成インストール後のSchemaとDrupal Entity APIで検証**する。Content EntityのフィールドはDrupalのEntity定義に従って作り、手書きSQLテーブルを並走させない。

## 5. 業務制約と認可

| 制約ID | 条件 | 実装・テスト要点 |
| --- | --- | --- |
| DBR-001 | Child.uid = currentUser.uid | 自UserのChildのみ表示・編集・削除 |
| DBR-002 | Pattern.uid = Child.uid = currentUser.uid | Parent参照の改ざんやOwner不一致を拒否 |
| DBR-003 | Item.patternは上記Patternに属する | Itemにuidがなくても認可できること |
| DBR-004 | 名前のtrim後長さ1〜30文字 | 空文字、前後空白、超過、Unicodeを検証 |
| DBR-005 | Child名はUser内、Pattern名はChild内、Item名はPattern内で重複不可 | 編集時の自己除外。異なるスコープ同名は許可 |
| DBR-006 | `position >= 0`、`is_checked`はboolean | 初期値・ソートは`position`→ID |
| DBR-007 | P0で所有者・親参照は変更不可 | フォーム表示とPOST両方で検証 |
| DBR-008 | Childアイコン/背景色は4種・4色の固定キーだけ | フォーム・POSTで許可リスト検証。旧データの欠損時も安全に表示 |
| DBR-008 | 削除後に孤立した子Entityが残らない | Entity APIで明示的に子→親順の削除 |
| DBR-009 | 前回Patternの履歴は認可ではない | `user.data`読み出しのたびにNode/所有者/Child関係を検証 |

### 5.1 名前の重複検証

- 新規・編集フォームの保存前に、**同じスコープの他Entityに一致する名前があるか**を確認する。編集時は自身のIDを除く。
- P0では前後空白を除いた文字列の完全一致を基準とする（アルファベットの大文字／小文字を自動同一視するなどの追加正規化は対象外）。
- Drupal Nodeのデータは基本フィールドとEntity Referenceフィールドが複数テーブルに分かれるため、**単純な1つのSQL UNIQUEだけでParent別のNodeタイトル制約が実現できると想定しない**。
- 並行した二重登録の競合により、アプリレベルの事前検証だけでは完全保証できない可能性がある。**実装時の競合テストと制約担保をP0の課題として扱い、未検証の完全一意性を主張しない**。

### 5.2 参照先の変更

- P0ではPatternのChild付け替え、ItemのPattern付け替え、NodeのAuthor変更をユーザー操作として提供しない。
- Entity Reference選択候補は自User/選択Childに限定する。hidden inputを書き換えられても保存時に拒否する。
- Node標準URLやサイト管理一覧・検索・Field APIからの情報露出もアクセス制御対象にする。

## 6. 削除ルール

```mermaid
flowchart TD
    A[Childを削除] --> B[子Patternを列挙]
    B --> C[各Pattern配下のItemをEntity APIで削除]
    C --> D[PatternをEntity APIで削除]
    D --> E[ChildをEntity APIで削除]
    F[Patternを削除] --> G[配下ItemをEntity APIで削除]
    G --> H[PatternをEntity APIで削除]
```

- 子要素はDB側の想定外の外部キー連鎖に頼らず、Drupal Entityライフサイクルで削除する。
- 削除前の確認画面に対象名・関連件数・不可逆性を示し、POST実行直前に権限を再確認する。
- 失敗した場合、途中まで消えたままにしないためのトランザクション・例外処理を検討し、機能テストで確認する。
- Pattern削除で無効になった前回Pattern履歴は次の参照時に破棄／フォールバックする。**Q8の明示的な戻り元を削除したときは別Patternへ自動切替しない**。

## 7. 表示順・集計・前回利用

- Item表示順：`position ASC, id ASC`。**チェック状態はソートに使用しない**（Q10）。
- 進捗：選択Patternに属するItem数`total_count`と、`is_checked=TRUE`の数`checked_count`。`total_count > 0 && checked_count == total_count`なら完了（Q11）。
- 前回利用Pattern：`user.data`にUser + Child IDに対応するPattern IDを保存。履歴が無効なら登録順先頭Patternにフォールバック（Q9）。
- 「設定からチェックにもどる」（Q8）で明示したPatternが削除済みの場合、例外的にPattern未選択として案内する。

## 8. 初期テストデータと受け入れチェック

架空の2家族のUser（例：`family_a`、`family_b`）で分離確認する。各Userで同名Childを作ることは許容し、同一Userで同名Childの登録は拒否する。Pattern名・Item名も同様。

- [ ] Pattern.uidと参照Child.uidが違う保存を拒否する。
- [ ] Item IDの直接URLやAjax改ざんで別UserのItemを閲覧・更新できない。
- [ ] 同じUser内のChild/Pattern/Itemの重複は拒否、別スコープ同名は許容する。
- [ ] Patternを削除しても、そのPatternのItemが孤立しない。
- [ ] Childを削除しても、配下のPatternとItemが孤立しない。
- [ ] `position`同値の場合、id順で安定して表示する。
- [ ] Itemが0件なら0/0は完了でない。再読込でもチェック状態が保持される。
- [ ] 前回Patternの履歴が他Userや別Childへ漏れない。
- [ ] 設定とContentを切り分けて再現可能である。

## 9. 実装時に確認すること

- Drupal 11の実際の`ContentEntityType`属性／Access Handler／base field定義と、Entityタイプのストレージテーブル名。
- Nodeの標準canonical/Edit/Delete経路を含めた所有権ベースアクセス制御。
- ユーザーアカウント削除時のChild/Pattern/Itemの扱い（初期P0で一般Userからの削除は不可）。
- 名前のアプリレベル一意性と並行リクエスト時の保証策。
- `user.data`のキー設計、削除時の無効化、ユーザーごとのキャッシュ分離。

## 参考（Drupal公式）

- [Entity API / Content Entity](https://www.drupal.org/docs/drupal-apis/entity-api/content-entity)
- [Entity API](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21entity.api.php/group/entity_api/11.x)
- [UserDataInterface](https://api.drupal.org/api/drupal/core%21modules%21user%21src%21UserDataInterface.php/interface/UserDataInterface/11.x)