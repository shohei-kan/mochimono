# ADR 0001：Drupal中心の構成とNode／独自Entityの併用

- **状態**：採用（設計上の決定。実装・動作検証は未実施）
- **日付**：2026-11-20
- **関連**：[要件定義](../requirements/requirements.md) / [構成](../design/architecture.md) / [DB](../design/database/er-diagram.md) / [画面](../design/screens/screen-design.md)

## 背景

Mochimonoは子ども向け持ち物チェックアプリ。開発期間を限定し、Drupal/PHPのUser、Node、Entity Reference、Form API、Twig、カスタムContent Entity、アクセス制御を**実際のコードとして理解する**ことを目的とする。

既存のDjango/DRF/React案を踏襲するよりも、今回の学習目的に合うDrupal中心のMVPへ再設計する必要がある。家族は共通のログインUserを使い、別Userのデータは分離する。子どもプロフィール自体にログインさせる必要はない。

## 決定事項

1. **Drupal 11を中心に使用**し、Twig・Drupal Form API・Ajax APIで画面を実装する。Reactと独立REST APIはP0で使わない。
2. **Child = Node bundle `child`、Pattern = Node bundle `pattern`**。Drupal標準Nodeフォームとフィールド設定を活用する。
3. **Item = 独自Content Entity `mochimono_item`**。名前、Pattern参照、チェック状態、表示順、アイコンキーをField APIで保持する。
4. **Itemに独立した`uid`を設けない**。`Item.pattern → Pattern.field_child → Child.uid`を所有者判定に使い、`Pattern.uid == Child.uid == currentUser.uid`も必須とする。
5. UserはDrupal Core User。管理者が発行し、公開セルフ登録を無効化する。家族内の個別ロール区別はしない。
6. 保存先はPostgreSQL 16以上（`pg_trgm`）、Docker Composeでローカル開発する。**※ローカル開発環境の選択のみ、[ADR 0002](0002-ddev-local-development.md)でDDEVに変更。PostgreSQL 16の方針は維持。**
7. **GitHubで再現できるP0を最優先**し、公開サーバー・P1/P2の機能追加は必須にしない。

## 理由

| 判断 | 利点 | 受け入れる制約 |
| --- | --- | --- |
| Drupal中心 | PHP/CMSの標準的なフォーム・Entity・認可・設定管理を集中的に学べる | Drupal固有API・設定の学習が必要 |
| Child/PatternをNode | 標準CRUD、バンドル、フィールドを再利用できる | Nodeの既定URL・公開権限・フィールド保存の理解が必要 |
| Itemを独自Entity | チェック状態・並び順の振る舞いをコードとして学べ、構造もシンプル | EntityType属性・base fields・フォーム・Access Handlerの独自実装が必要 |
| Itemにuidなし | 所有者の二重保持を避け、親Pattern/Childとの整合性を正本にできる | 参照先を毎回検証する必要がある |
| Reactなし | 開発範囲を縮小し、Drupalを中心に読み解ける | 将来独立SPAが必要なら追加検討が必要 |
| P0 GitHub優先 | 納期内に設計・品質・レビューへ注力できる | 公開デモは約束しない |

## 検討した代替案

- **Django + DRF + React**：既存の学習経験を活用できるが、今回はDrupal/PHPの課題に対応するため不採用。
- **全データをNodeにする**：CRUDは簡単だが、Itemの独自Entity開発・制約・アクセス制御の学習機会が減るため不採用。
- **Child/Pattern/Itemをすべて独自Content Entityにする**：構造を自由に設計できるが、短期MVPではフォームと管理機能の自作量が増えるため不採用。
- **Itemにもuidを持たせる**：一覧の所有者検索は単純になる可能性があるが、PatternのOwner変更等で値が不一致になるリスクが増えるため不採用。
- **子どもごとにDrupal Userを作る**：個別の認証・権限制御が可能だが、年少児の利用に不要なログイン操作が増えるため不採用。
- **公開セルフ登録を許可する**：デモの利用しやすさは上がるが、公開運用や悪用対策の負担が増えるため不採用。

## 影響と実装上の注意

- Child/Patternの`uid`、`field_child`参照とItemの`pattern`を整合させる。UIの選択候補制限だけでなく、Entityアクセス・フォーム送信・Node直接URL・Ajaxで検証する。
- Nodeが同一SQLストレージを共有するため、Child別Pattern名の一意性を単一のSQL UNIQUEだけで保証できるとは想定しない。アプリ側の検証と競合対策・テストが必要。
- Node参照は削除のSQL CASCADEを意味しない。Child/Pattern削除時は関連EntityをDrupal Entity APIで明示的に削除する。
- パターン初期選択（Q9）はUser dataを使い、認可の根拠にしない。設定からの明示的な戻り先（Q8）を優先する。
- 権限やキャッシュは小規模アプリでもP0。漏洩・越権を防ぐテストを追加する。
- Config ExportにNode bundleやフィールド等を含め、UserやContentの実データと区別する。

## 見直し条件

- 実装検証でNode/Entityの併用がP0の主要機能・認可・再現性に深刻な障害となる場合。
- 家族内の保護者と子どもに別権限・個別ログインが必要になった場合。
- 大規模公開、外部API、別フロントエンドなど、現在の要件外の用途が確定した場合。

見直す場合は**新しいADR**で変更理由を記録し、この判断を無言で上書きしない。