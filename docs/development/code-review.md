# コードレビュー手順 — Mochimono Drupal版

**状態：M-05までのレビュー・ローカル検証を実施済み**。

関連：[Codexルール](../../AGENTS.md) / [実装計画](implementation-plan.md) / [要件](../requirements/requirements.md) / [画面設計](../design/screens/screen-design.md) / [アーキテクチャ](../design/architecture.md) / [DB](../design/database/er-diagram.md)

## 1. 目的

Codexが書いたPHP/Drupalコードを、**開発者が仕様・変数・実行順・DBの変更・所有権を説明できる状態**にしてから取り込む。単に画面が動いたことだけでは完了にしない。

## 2. レビューの基本サイクル

1. **要件確認**：PRが対象とするFR・SCR・P0/P1/P2を読む。
2. **差分把握**：変更ファイルを列挙して、フォーム/Entity/Controller/Theme/Config/テストのどれを変えたか区別する。
3. **データフローを追う**：HTTP入力 → Route → Drupal Core → 独自処理 → Entity/DB → Response/HTML/Ajaxの順に読む。
4. **具体的な値を当てはめる**：「さくら → 学校 → すいとう（FALSE→TRUE）」など架空データで各変数・参照を確認する。
5. **正常系・異常系・他Userを検証**：自Userだけ動くことではなく、禁止すべき経路が閉じているか検証する。
6. **テスト結果とPRを確認**：実行したコマンド・結果・既知の未検証項目を記録してレビューする。

## 3. PRのチェックリスト

### 3.1 仕様・変更範囲

- [ ] 対象FR/NFR/SCR、P0/P1/P2が明示されている。
- [ ] 関係ない機能やP1/P2をP0へ無断追加していない。
- [ ] 画面文言、入力長、登録単位、管理画面の戻り先が設計どおり。
- [ ] 関連するdocs・Config・テストが同じPRで整合している。

### 3.2 Drupalの設計

- [ ] NodeとContent Entityの役割が正しい（Child・Pattern=Node、Item=独自Entity）。
- [ ] Entity API・Form API・Twig・Drupal標準認証を適切に使っている。
- [ ] Itemに勝手に`uid`を追加していない。Item→Pattern→Child→Userで判定する。
- [ ] Node bundle/Field configがConfig Exportで再現できる。
- [ ] フォームのGET・`buildForm()`・Ajax描画だけでDBを変更していない。
- [ ] Drupal Coreと自作したController/Form/Service/Accessの境界が説明できる。

### 3.3 セキュリティ（最重要）

- [ ] **匿名**・**別User**・**自User**の3ケースで閲覧／更新／削除権限を確認。
- [ ] 標準Node直接URL、編集・削除Route、Item canonical/独自Routeで越権閲覧できない。
- [ ] 一覧・Entity Reference候補・フォーム初期値が自Userの有効なデータだけを含む。
- [ ] Pattern.uidとChild.uidが一致し、Item.patternが正しい親を参照する。
- [ ] GET・POST・Ajax・リンク・戻り先のURL IDを無条件に信用していない。
- [ ] CSRF保護、Twigエスケープ、ファイル・秘密値・実名情報の保護がある。
- [ ] Entity AccessResultとレンダーキャッシュが他Userの情報を混ぜない。
- [ ] Drupal管理権限が一般家族用Userへ過剰に付与されていない。

### 3.4 フォーム・DB

- [ ] Child名はUser内、Pattern名はChild内、Item名はPattern内で重複不可。
- [ ] 名前をtrimして1〜30文字で検証。編集では自身のIDを同名判定から除く。
- [ ] 参照の親変更・所有者変更をフォーム改ざんでできない。
- [ ] 新規Itemの`is_checked=FALSE`、`icon_key=other`、`position`を正しく設定。
- [ ] チェック保存でItemの`position`や別PatternのItemを変更しない。
- [ ] Child/Pattern削除は関連子Entityを明示的に消し、孤立データを作らない。
- [ ] P1リセットがある場合、対象Patternのみ、確認POSTのみで行う。
- [ ] Update Hookが当時のEntity・Field定義を使い、将来の現行定義変更から独立している。
- [ ] 新規インストールと既存サイトの更新で、定義・テーブル・既定値が一致し、既存データが維持される。
- [ ] Entity Validation APIで正常境界値と異常時の対象フィールド・制約を確認した。
- [ ] DB構造変更前にバックアップを取得し、復元手順と既存データへの影響を確認した。

### 3.5 画面・Ajax

- [ ] 子ども選択は独立画面。Patternはチェック画面の横並びタブ。
- [ ] チェック行全体を押せ、操作ごとに希望する状態をAjax保存する。
- [ ] 保存成功後だけ対象行と進捗・完了メッセージを更新する。
- [ ] 連打・再送・通信失敗で二重反転や誤った成功表示が起きない。
- [ ] `position`→`id`昇順でチェック後も行が動かない。
- [ ] Itemが0件なら0/0は未完了、1件以上の全件済みのみ「ぜんぶ できた！」。
- [ ] 前回Pattern記憶は子どもごと。通常入場は有効な履歴→最初のPattern。
- [ ] Q8の明示的な戻り先をQ9が上書きしない。削除済みなら安全な案内。
- [ ] CRUD成功後は管理一覧へ、設定からの「チェックにもどる」は元のチェック画面へ。
- [ ] ログアウトは通常アプリUI上、設定ハブにだけ表示する。
- [ ] スマホのタップ領域・コントラスト・キーボード操作・Ajaxのフォーカスを確認。

### 3.6 テスト・実行環境

- [ ] 追加したテストが仕様を検証している（正常系・異常系・他User）。
- [ ] テストを実際に実行し、コマンド・成功数・失敗内容を記載している。
- [ ] PHPUnit/Drupal Browser/Kernel等の利用環境と、未実行理由が明確。
- [ ] PRの最新コミットでCI結果を確認し、変更に対応するPHPUnit回帰テストを検証した。
- [ ] CIとローカルが共有DDEV設定・Composerロック・同じ検証コマンドを使用する。
- [ ] CIが検証の非ゼロ終了コードを失敗として扱う。
- [ ] 外部Actionが公式のリリースコミットSHAで固定され、内部取得物の参照元も確認した。
- [ ] GitHub Actionsの権限が必要最小限で、後続StepにGit認証情報を残さない。
- [ ] 再現手順と依存関係が`.ddev/config.yaml`・`composer.lock`・READMEと一致し、独立したComposeを前提にしない。
- [ ] `.env`実値、DBダンプ、秘密鍵、認証Cookie、実在する子どもの氏名を含まない。

## 4. 特に見るべき処理の追跡例

**架空の入力例**：User A (`uid=21`) にChild「さくら」(`nid=101`) があり、Pattern「学校」(`nid=201`, `uid=21`, `field_child=101`) とItem「すいとう」(`id=301`, `pattern=201`, `is_checked=FALSE`) がある。

| 順序 | 何を確かめるか | 期待される値・結果 |
| --- | --- | --- |
| 1 | ブラウザ | 行全体タップ → `item=301`, 希望`TRUE` |
| 2 | Drupal Form API | Session・CSRF・フォーム検証に成功する |
| 3 | Itemロード | `Item.id=301`, `Item.pattern=201` |
| 4 | Patternロード | `nid=201`, `field_child=101`, `uid=21` |
| 5 | Childロード | `nid=101`, `uid=21` |
| 6 | 現在User | `uid=21`。全て一致するので操作可能 |
| 7 | Entity保存 | `is_checked=TRUE`に更新、`position`は不変 |
| 8 | 集計 | 保存したPatternの`checked_count`と`total_count`を再取得 |
| 9 | Ajax応答 | 該当行・進捗だけ更新。行位置を維持 |
| 10 | 別User試験 | `uid=22`なら既知の`item=301`を指定しても403相当で保存不可 |

**注意**：これは理解用の仮データと期待する流れ。コードの実装・実行結果ではない。実コードではサービスやFormのメソッド名、`AccessResult`、`FormStateInterface`を確認する。

### 実行順の確認ポイント

- `Controller`で取得したEntityが、`Access`チェック前にTwigへ渡されていないか。
- Form APIの`buildForm()`→`validateForm()`→`submitForm()`→Ajaxコールバックで、どの関数が本当にDBを書き換えるのか。
- `$form_state`の値、Entityから読み取った値、DB更新後の値を区別する。
- Drupalの標準処理（`Node`フォーム、Entity Storage、Session/CSRF）と、独自`mochimono`モジュールの実装を説明できるか。
- DBのクエリ回数、Entityの読み込みとキャッシュは、必要に応じてデバッガ・ログで確認する。想像だけで断定しない。

## 5. レビュー判定

| 判定 | 意味 |
| --- | --- |
| **OK** | 仕様・セキュリティ・自動テスト・主要データフローが確認できる |
| **修正依頼** | 認可・データ整合性・重大な未テスト・設計不一致がある |
| **保留** | 実行できないテストや未確認の挙動があり、影響範囲の判断が必要 |

権限漏れ、他Userのデータ閲覧、削除による孤立データ、秘密情報流出、DB未保存の成功誤表示は**原則マージ不可**。

## 6. Codexへ返すレビューコメントの型

```text
対象PR / Issue:
対象FR / SCR:
確認したファイルと行:
入力した具体例:
Drupal標準処理 / 独自処理:
実行順・変数・Entity値:
権限・DB更新の確認:
テストコマンドと結果:
改善したい点（根拠）:
判定: OK / 修正依頼 / 保留
```

一度のレビューで全てを理解できなくても、**不明な変数やメソッドを1つずつ実コードに戻って確認**する。追加調査はIssueへ記録する。