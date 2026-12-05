# HBP Plugin Developer Guide

**HayabusaPress プラグイン開発者向け公式ガイド**

---

## 概要

HBP のプラグインシステムは「マニフェスト駆動・静的フックレジストリ型」を採用する。WordPressの「全プラグインを毎リクエストで動的スキャン」という応答速度を致命的に低下させる構造を完全排除している。

プラグインの追加・有効化・無効化のたびに `PluginManager::rebuildCache()` が実行され、
1枚のソート済みPHP配列キャッシュとして事前焼き付けされる。
実行時は「配列をincludeしてループするだけ」のため、プラグインが1枚だろうが100枚だろうがコストは一定。

---

## ディレクトリ構造

```
plugins/
└── your-plugin-name/
    ├── manifest.json   ← 必須。メタデータとフック宣言
    ├── plugin.php      ← フック実装（クラスベース）
    └── snippets/       ← 任意。公開ページに焼き込む静的HTML断片
```

---

## 拡張ポイント（7つ）

プラグインが手を入れられるのは次の7か所だけ。これ以外にコアへ割り込む口は無い。

| # | 拡張ポイント | 宣言 | できること |
|---|---|---|---|
| 1 | イベントフック | `hooks` | 下の「標準イベント」に割り込む |
| 2 | 独自ルート | `routes` | 任意のURLを自分で描画する |
| 3 | ページテンプレート | `page_template` ＋ `template_route` | 固定ページの本文を差し替える |
| 4 | 専用テーブル | `database/install.{driver}.sql` | 有効化時に自分のテーブルを作る |
| 5 | 言語パック | `lang/{code}.php` | `{plugin-id}.` 接頭辞つきのメッセージを辞書へ足す |
| 6 | 静的ページ断片 | `snippets` | 公開ページの `<head>` 末尾と `</body>` 直前に固定のHTMLを置く（ファイル、または断片を返すメソッド） |
| 7 | 管理画面のページ | `admin_pages` | 管理画面に自分のページとサイドメニューを足す。権限は既存の権限名で指定する |

---

## manifest.json の書き方

```json
{
    "id": "your-plugin-name",
    "name": "プラグインの表示名",
    "version": "1.0.0",
    "author": "あなたの名前",
    "description": "プラグインの説明。",
    "license": "AGPL-3.0-or-later",
    "status": "disabled",
    "requires": { "hbp": "1.10.0" },
    "hooks": {
        "before_comment_create": {
            "file": "plugins/your-plugin-name/plugin.php",
            "class": "YourPluginClass",
            "method": "checkRequest",
            "priority": 10
        }
    }
}
```

### フィールド説明

| フィールド | 必須 | 説明 |
|---|---|---|
| `id` | ◯ | プラグイン一意ID（物理ディレクトリ名と一致させること） |
| `name` | ◯ | 管理画面に表示される名前 |
| `version` | ◯ | セマンティックバージョン |
| `author` | ◯ | 制作者名 |
| `description` | ◯ | 管理画面に表示される説明 |
| `license` | ◯ | SPDX識別子。公式プラグインは `AGPL-3.0-or-later` 固定。サードパーティは例外規定により任意（`MIT` 等） |
| `status` | ◯ | `"enabled"` または `"disabled"` |
| `hooks` | △ | フック宣言（フックが不要なら空オブジェクト `{}` でOK） |
| `hooks.*.file` | ◯ | フック実装ファイルのパス（ROOT_PATHからの相対パス） |
| `hooks.*.class` | ◯ | クラス名 |
| `hooks.*.method` | ◯ | スタティックメソッド名 |
| `hooks.*.priority` | △ | 実行優先度（数値が小さいほど先に実行。デフォルト `10`） |
| `snippets` | △ | 静的ページ断片（下記）。キーは `head` / `body_end` |
| `admin_pages` | △ | 管理画面のページ（下記） |
| `requires` | △ | 動くのに要る最低の版（1.10.0〜）。`{"hbp": "1.10.0", "php": "8.1"}` のように、`hbp`（HayabusaPress）と `php` を書ける。足りないサイトでは有効化も更新の適用も止まり、理由が画面に出る。有効なまま足りなくなった（本体を古い版に戻した等）ときは読み込まれず、版が揃えば戻る。上限は書かない。**使っている機能が入った版を書くこと**（例：`admin_pages` と `content_classes` は 1.9.0、生成する断片と `requires` は 1.10.0）。1.9.x 以前の本体は `requires` を読まないので、そこでは止まらない |
| `content_classes` | △ | 本文に残すクラス名の接頭辞（例 `["acme-"]`）。`content_render` で足した HTML の `class` は、サニタイザがコアの許可リストに無いものを消すので、自分の接頭辞をここで宣言する。小文字の英字で始まり英字・数字が続き `-` で終わる形。`hbp-` と `language-` は不可 |

**この表に無いキー・違う型の値・知らない断片のスロットは、警告になる**（1.10.0〜。管理画面のプラグイン画面と `php core/cli.php plugins:status`）。登録の動きは変わらず、無視されることに気づけるようにするためのもの。新しい版で入ったキーを古い本体で使ったときもこの警告が出る（そのため `requires` を書く）。署名付きの配布物の `files` もこの表の一員として扱う。

---

## 静的ページ断片（`snippets`）

```json
"snippets": {
    "head":     "snippets/head.html",
    "body_end": "snippets/body_end.html"
}
```

- パスは**プラグインディレクトリからの相対**。ディレクトリの外を指すもの・存在しないもの・64 KiB を超えるものは警告を出して読み飛ばす。
- 読むのは `plugins:rebuild`（有効化・無効化・削除を含む）のときだけ。有効なプラグインの断片をスロットごとにプラグイン ID 順で連結し、`storage/cache/plugin_snippets.cache.php` に書き出す。テーマがそれをページに出力し、FPC に焼き込まれるので、**閲覧時のコストはゼロ**。
- 断片の中のインライン `<script>` / `<style>` は、rebuild のときにハッシュが CSP へ自動で足される。改行は LF に揃えて読む。`src` 付きの `<script>` で外部ホストを使うなら、運用者が `.env` の `CSP_SCRIPT_HOSTS` に足す必要がある。
- 連結結果が変わったら、全ページのキャッシュと CSP は自動で作り直される。
- **断片は静的。** PHP は実行されず、リクエストごとにも閲覧者ごとにも変わらない。閲覧者によって振る舞いを変えたいなら、断片の中のクライアント側 JS で行う。JS が動かない環境でもページが壊れないように書くこと。
- `CSP_MODE=enforce` では `style="..."` 属性と `onclick` などのインラインハンドラは効かない。クラスと `addEventListener` を使う。
- 断片はサニタイズされずに出力される。
- テーマが `PluginManager::snippet('head')` / `PluginManager::snippet('body_end')` を出力していないと、断片は出ない（同梱テーマは出力している）。
- 独自ルートやページテンプレートで同梱テーマの `header` を使うページは、`$seoMeta = SeoCompiler::buildListMeta('ページ名', $canonical, $lang)` を渡すと、SEO 設定のタイトル書式・概要・OGP・パンくずの JSON-LD がそろう（渡さなければサイト名だけの `<title>`）。
- 最小の例は `hbp-helloworld/snippets/head.html`（HTML コメントを1行置くだけ）。

### 生成する断片（1.10.0〜）

管理画面の設定によって断片の中身を変えたいときは、ファイルの代わりにメソッドを書く（フックと同じ形）。

```json
"snippets": {
    "head": {
        "file": "/plugins/your-plugin-name/plugin.php",
        "class": "YourPluginClass",
        "method": "headSnippet"
    }
},
"requires": { "hbp": "1.10.0" }
```

```php
public static function headSnippet(string $slot): string
{
    $id = DB::getInstance()->query('SELECT value FROM your_plugin_settings WHERE name = \'tracking_id\'')->fetchColumn();
    return $id === false ? '' : '<meta name="your-plugin" content="' . htmlspecialchars((string)$id, ENT_QUOTES, 'UTF-8') . '">';
}
```

- 呼ばれるのは断片を作るときだけ（`plugins:rebuild`・有効化・`system:init`・下の `recompileSnippets()`）。**公開ページでは呼ばれない**ので、ここで DB を引いても鉄則2に反しない（結果は FPC に焼かれる）。
- 返した文字列がそのスロットの断片。空文字なら断片なし。メソッドが `echo` したものは捨てる。改行は LF に揃え、64 KiB を超えたら使わない。インラインの script/style の CSP ハッシュ・変わったときの全キャッシュの作り直しは、ファイルの断片と同じ。
- **設定を保存したら `PluginManager::recompileSnippets()` を呼ぶ**（断片だけを作り直す。変わったら `true`）。`rebuildCache()` は言語パックも作り直して管理画面のテンプレートを全部消すので、設定の保存からは呼ばない。
- 例外を投げた・文字列以外を返した・大きすぎたときは、**前回の断片をそのまま使い**、プラグイン画面に警告を出す（DB が一時的に落ちただけで、断片の無いページが焼かれないように）。`file` がプラグインの外・クラスやメソッドが無いときは、宣言の誤りとして断片なし。
- 1.9.x 以前の本体はこの書き方を知らず、黙って断片を出さない。`requires` に `1.10.0` を書いて、そこでは有効化させないこと。

---

## 管理画面のページ（`admin_pages`）

```json
"admin_pages": [
    {
        "path": "/",
        "menu": "your-plugin-name.menu",
        "permission": "comment:moderate",
        "file": "/plugins/your-plugin-name/admin.php",
        "class": "YourPluginAdmin",
        "method": "handle"
    }
]
```

- URL は `/{ADMIN_PATH}/ext/{plugin-id}{path}` で、**前方一致**で受ける。残り（`/123` など）は `$context['sub']` で渡るので、一覧・詳細・保存はハンドラの中で振り分ける。`path` は `/` か `/` ＋ 小文字の英字・数字・ハイフン（1段）。
- `menu` はサイドメニューの名前にする言語キー（`{plugin-id}.` で始まる）。無ければメニューに出さない。
- `permission` は **`core/permissions.php` にある権限名**。プラグインは権限を足せない。表に無い名前のページは登録しない（プラグイン画面に警告）。操作ごとに絞るならハンドラで `Gate::can()`。
- コアはハンドラの前に、ログイン・**POST の CSRF トークン**（フォームに `{{{ Security::csrfField() }}}`）・権限を確かめる。
- ハンドラは `$context` の `plugin` · `sub` · `base`（リンクとフォームの action の起点）· `common`（レイアウト用の共通データ）を受け取る。
- テンプレートは `plugins/{plugin-id}/admin_views/{name}.tpl.php` に置き、`View::render('admin_plugin/{plugin-id}/{name}', $context['common'] + [...])` で出す。`{% include 'admin/_layout_head' %}` と `_layout_foot` でコアのレイアウトに入る。辞書は管理画面のもの（`{@ your-plugin-name.key @}`）。
- **CSS は同梱の `admin.css` のクラスだけ**で組む（サードパーティは `admin.css` を作り直せない）。足りなければテンプレート内の `<style>`（管理画面の CSP はインラインの style を許している）。
- ハンドラの例外はプラグイン画面のエラーに記録され、500 ページになる。プラグインを無効にすればページもメニューも 404 になる。
- 参照実装は `hbp-contact`（受信箱）と `hbp-badwords`（NG ワード）。

---

## フック実装の書き方

フックメソッドは**スタティックメソッド**として実装し、`array &$context` を受け取る。

```php
<?php
declare(strict_types=1);

class YourPluginClass
{
    public static function checkRequest(array &$context): void
    {
        $ip       = $context['ip_address'] ?? '0.0.0.0';
        $postData = $context['post_data']  ?? [];

        // スパムを検知した場合: exit() でリクエストを遮断
        if (isSpam($ip)) {
            http_response_code(403);
            exit;
        }

        // フィルター: $context['post_data'] の中身を書き換えて後続処理に引き継ぐ
        // $context['post_data']['content'] = str_replace('NG word', '***', $context['post_data']['content']);
    }
}
```

### 参照渡しプロトコル（`array &$context`）

コアとプラグインは互いの名前を**一切知らない**。統一されたプロトコルとして `&$context` 参照渡しを使う。

- **インターセプター（遮断）**: スパム等を検知したら `exit()` でリクエストを破棄
- **フィルター（置換）**: `$context['post_data']` の中身を書き換えて後続処理に引き継ぐ

---

## 標準イベント（フック地点）

| イベント名 | 発火地点 | $context のキー |
|---|---|---|
| `before_comment_create` | コメント受付コントローラーのDB接続前 | `post_data`, `ip_address` |
| `before_contact_send` | お問い合わせプラグインのメール送出前 | `post_data`, `ip_address` |
| `post_saved` | 記事・固定ページの保存の最後（DB確定・キャッシュ再生成の後）。遮断できない通知 | `post_id`, `type`, `lang`, `slug`, `status`, `is_new`, `series_id`（1.5.0〜。連載外・固定ページは `null`） |
| `content_render` | 記事・固定ページの本文の描画（保存・編集画面のプレビュー・`posts:recompile`）。Markdown を HTML にした後・サニタイザの前に呼ばれるフィルター | `html`（書き換える）, `markdown`, `post_id`（保存前のプレビューでは `null`）, `type`, `lang`, `raw_html_allowed`, `published_at`（この保存で入る公開日時・UTC。下書きは `null`）, `structured_data`（足してよい） |

- 例外を投げたリスナは読み飛ばされ、管理画面のプラグイン画面にエラーとして出る。処理（コメントの受付・保存など）は続く。
- HayabusaPress が発火しないイベント名にフックすると、`plugins:rebuild` のときに警告になる（打ち間違いに気づくため）。

### `content_render` の規約

- 書き換えるのは `$context['html']` だけ。足した HTML は記事自身の信頼度でサニタイズされるので、生 HTML を許されていない記事にスクリプトは足せない。
- **同じ本文なら同じ HTML を返す。** 時刻・乱数・外部通信・DB への書き込みに出力を依存させない（プレビューと `posts:recompile` が何度も呼ぶ）。DB の読み取りは保存時なので構わない。
- `exit` / `die` を使わない（保存の処理ごと止まる）。
- 結果は `content_html` に保存されて FPC から配信される。プラグインを有効・無効・更新しても、既存の記事に反映されるのは `posts:recompile` の後。
- 例外を投げたり `html` を文字列以外にしたりしたリスナは読み飛ばされ、HTML はそのリスナを呼ぶ前のまま続く。
- **本文の外のデータ**（自分のテーブルなど）を読んで出力を変えるなら、そのデータを変えたときに、それを使う記事を `PostCompiler::refresh($ids)` で作り直す（管理画面の処理の中で呼ぶ）。指定した記事だけ本文を作り直し、その記事のページと関わる一覧・フィードだけを更新する。
- 足した HTML の `class` はコアの許可リスト以外が消える。見た目のクラスは manifest の `content_classes` に接頭辞を宣言する。`style` 属性は使えないので、見た目は断片（`snippets`）の `<style>` かテーマの CSS で。
- 本文の横に置く部品は `<aside>` で囲むと、概要文の自動生成と文字数・読了時間から外れる。
- **構造化データ**: `$context['structured_data'][]` に schema.org のオブジェクト（`@type` を持つ連想配列）を足すと、コアが記事に保存し、そのページの `<head>` に JSON-LD として出す。`@context` はコアが付ける。リストでない・`@type` が無いものはリスナごと読み飛ばす。全リスナ合わせて10件・32KB まで。
- 参照実装は `hbp-helloworld` の `greet()`（`[[hello]]` だけの行を挨拶にする）。

---

## 3つの鉄則（絶対に破らないこと）

### 鉄則 1: 実行時の動的ファイルスキャン（I/O）の厳禁

```php
// NG: ランタイムで glob() を実行する
$files = glob(ROOT_PATH . '/data/*.json');

// OK: コンパイル時（rebuildCache 等）にスキャンし、結果をキャッシュに焼き付ける
```

### 鉄則 2: フロントエンドでの設定取得目的のDBクエリの厳禁

```php
// NG: フロント表示時にDBを叩く
$config = DB::fetchOne("SELECT value FROM plugin_settings WHERE key='my_setting'");

// OK: .env または静的キャッシュファイルから読む
$config = $_ENV['MY_PLUGIN_SETTING'] ?? 'default';
```

公開ページに出す設定（解析タグの ID など）は、**生成する断片**で保存時に焼いておけば DB を引かずに済む（上の「生成する断片」）。

### 鉄則 3: グローバル汚染・コア書き換えの完全禁止

```php
// NG: グローバル関数・クラスをコア空間に定義
function add_action($hook, $callback) { ... }  // WP風モンキーパッチ禁止

// OK: プラグイン固有の名前空間（クラス名プレフィックス）で完結
class HbpMyPlugin { ... }
```

---

## インストール方法

インストールと更新は、どちらも「取り込み → 確認 → 適用」を通る。取り込みでは何も動かず、確認で版・作者・署名・フックとルートの増減・ファイルの差分・PHP の構文エラー・コードがしていること（スキャナ）を見せ、適用でインストール済みの版を `storage/plugins/backup/` に退避してから差し替える。

### SSH / FTP（推奨）

1. プラグインのフォルダを `plugins/_incoming/your-plugin-name/` に置く（`plugins/` に直接ではなく）
2. `php core/cli.php plugins:apply your-plugin-name` で確認して適用する（SSH が無ければ、管理画面の「プラグイン管理」の「plugins/_incoming/ で待っているもの」から確認・適用）
3. 戻すときは `php core/cli.php plugins:rollback your-plugin-name`

### ZIPインストール

管理画面の「プラグイン管理」からZIPファイルをアップロードすると、確認画面が開く。`.env` の `ALLOW_PLUGIN_INSTALL` に期限の日時を書いて開いておく必要があり、適用の前にパスワードをもう一度確認する。
ZIPの構造は `your-plugin-name/manifest.json` が存在すること（パストラバーサル防御のため）。**フォルダ名と `manifest.json` の `id` は同じにすること**（違えば拒否）。`hbp-` で始まる ID は同梱の公式プラグイン用で使えない。
中に置けるファイルの拡張子は `php` `json` `md` `txt` `html` `css` `js` `svg` `png` `jpg` `webp` のみ。拡張子のないファイルは `LICENSE` `LICENCE` `COPYING` `NOTICE` `README` `CHANGELOG` `AUTHORS` の名前に限って置ける。ほかに、署名 `manifest.json.sig` と、データベースの SQL `database/{install,uninstall}.{mysql,pgsql}.sql` を、その名前と場所に限って置ける。

### 配布する作者へ

- **更新では `version` を上げ、`author` と署名の鍵を変えない。** 版が新しくない・作者が違う・前の版を署名した鍵で署名されていない更新は、確認画面で利用者の明示の同意が要る。
- 公開する前に `php core/cli.php plugins:scan your-plugin-name` で、スキャナが利用者に何を見せるかを確かめる（コマンドの実行・実行時に決まる読み込み・通信・ファイルの書き込みなど）。マルウェアの検査ではなく、利用者がプラグインを確かめるための手がかり。思い当たる理由のある所見は README に書いておくとよい。
- 署名付きで配布するなら、最後に `php core/cli.php plugins:checksums your-plugin-name` で全ファイルの SHA-256 を `manifest.json` の `"files"` に書き、`manifest.json` に Ed25519 で署名して `manifest.json.sig` に置く（手順は https://hayabusapress.org/ja/docs/extend/writing-a-plugin ）。
- PHP の構文エラーがある版は適用できない。

---

## 管理画面での有効化・無効化

管理画面 → プラグイン管理 → 「有効化」または「無効化」ボタンをクリック。有効化は、その時点のファイルを承認済みとして記録する（以後、管理画面の外でファイルが変わると改ざん検知が知らせる）。

ファイルを直接編集した後のレジストリの作り直しは CLI でも行える:
```bash
php core/cli.php plugins:rebuild
```

---

## 同梱サンプルプラグイン

| プラグイン | 説明 |
|---|---|
| `hbp-helloworld` | 最小構成のチュートリアルプラグイン（独自ルート・静的ページ断片・`content_render` フィルターの例。雛形として自由に流用可） |
| `hbp-antispam` | 3層ハイブリッドスパム防御（ハニーポット / DNS-BL / 外部API） |
| `hbp-contact` | お問い合わせフォームと受信箱（管理画面のページ `admin_pages` の参照実装） |
| `hbp-badwords` | NGワードフィルタ（事前コンパイル語彙・外部通信ゼロ） |
| `sample-related-posts` | FPC生成に介入する関連記事の実装サンプル |

> すべての同梱プラグインは HBP 本体と同じ **AGPL-3.0-or-later**（＋プラグイン/テーマ例外規定）で提供されます。全ソースファイルが SPDX 識別子 `AGPL-3.0-or-later` を持ちます。
>
> **サードパーティ製プラグインは例外規定によりライセンス自由**です（MIT / Apache 2.0 / GPLv3 / 独自商用など）。ただし公式接頭辞 `hbp-` と「HayabusaPress Official」の名称は使用できません。詳細は `LICENSE` および https://hayabusapress.org/ja/docs/legal/license 。
