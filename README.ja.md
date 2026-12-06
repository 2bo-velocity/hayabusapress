[![English](https://img.shields.io/badge/lang-English-blue)](README.md)
[![License: AGPL v3](https://img.shields.io/badge/License-AGPL_v3_with_Plugin_Exception-blue.svg)](LICENSE)
[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4)](https://www.php.net/)

# HayabusaPress

**生SQLと事前コンパイルアーキテクチャによって駆動する、爆速・超軽量・マルチロケール対応・プラグイン拡張可能な高セキュリティブログエンジン。**

> · PHP 8.0+ · MySQL 8 / PostgreSQL 13–16 · Composer依存ゼロ · AGPL-3.0-or-later WITH Plugin Exception

---

## コンセプト

HayabusaPress（HBP）は、WordPress への徹底したアンチテーゼです。
WordPress の「重さ・セキュリティの緩さ・積み上がった技術的負債」を、モダンな PHP 8.0 以降の上でゼロから再構築することで解体します。

> **引き算の美学。** 不要なものを徹底的に削ぎ落とす。「決して作らないもの」を明確に定義する。

すべての設計判断は、たった一つの問いに答えます — *これは事前計算して、フロントエンドのコストをゼロにできないか？*

---

## 機能ハイライト

| 機能 | 詳細 |
|---|---|
| **Composer依存ゼロ** | バックエンドは PHP ネイティブ機能のみで構築。ベンダーロックインなし。 |
| **生SQL至上主義** | ORM を完全排除。プレーン PDO ＋ 生SQL のみ。 |
| **事前コンパイルアーキテクチャ** | ルート・メニュー・サイドバー・カテゴリ・タグ・著者プロフィールを保存時に全コンパイル。実行時計算ゼロ。 |
| **オンデマンド・フルページキャッシュ（FPC）** | 初回アクセスで HTML をディスクに保存。2回目以降は `readfile()` のみ — DBクエリゼロ。 |
| **スタンピード防止ロック** | `flock + LOCK_NB` ＋ ダブルチェックで、同時キャッシュミス時のサンダリングハードを防止。 |
| **精密なFPC無効化** | 1記事の編集で、その記事本体＋トップ＋カテゴリ＋タグ＋アーカイブページ（とそのページネーション派生）だけをパージ。全再構築なし。TTLなし。 |
| **CSS/JS インラインパッキング** | テーマの CSS/JS をコンパイル時にミニファイして HTML へインライン化 — 1回のHTTPラウンドトリップで配信。 |
| **オートヒーリング** | キャッシュファイルが消えても、次回アクセス時に自動再生成。 |
| **マルチロケール（2軸）** | コンテンツ言語（`lang`）と管理画面UI言語（`locale`）は完全独立。既定言語は `/` を占有、他は `/{lang}/` プレフィックス。 |
| **翻訳グループ + hreflang** | 記事の翻訳同士を連結。`hreflang` タグと言語スイッチャーを単一の真実 `posts.hreflang_cache` から生成。 |
| **著者シングルトン** | 全著者プロフィールを `authors.cache.php` にコンパイル。記事は `user_id` で参照するのみ — JOINなし、N+1なし。 |
| **事前コンパイルCSP** | ハッシュベースの CSP（nonce不要・FPC互換）。`report-only` → `enforce` の段階的ロールアウト。 |
| **認証スロットリング** | `auth_throttle` テーブル：IP単位＋アカウント単位の指数バックオフとロックアウト。 |
| **HTMLサニタイザ** | DOM 許可リストサニタイザ（`ext-dom`） — 蓄積型XSSに対する第二の防衛線。 |
| **フリガナ・傍点** | 小説向け記法 — `｜漢字《かんじ》` のルビと `《《文字》》` の傍点（圏点） — を保存時に `<ruby>` / `<em class="hbp-bouten">` へコンパイル。記事・固定ページ両対応。 |
| **分割ペインMarkdownエディタ** | タイトル/本文を分離入力。本文はプレーンテキスト（その場リッチ変換なし）＋サーバー側 `MarkdownCompiler` を共有する横並びライブプレビュー。画像のドラッグ&ドロップ、オートセーブ、ルビ/傍点ツールバー。 |
| **添付画像の一覧・削除** | 本文入力欄の直下に、編集中コンテンツの添付画像（`attachments`）をサムネ一覧。各画像をカーソル位置へ本文挿入、または**物理削除**（確認必須・本文で使用中なら警告を強化）。本文の `![]()` 自動書き換えは行わない（リンク切れ除去はユーザー手動）。削除APIは `media:manage` ＋ CSRF、`post:edit_other` 無しなら自分のコンテンツのみ。 |
| **文字数カウント** | タイトル・本文入力欄の左上に文字数をリアルタイム表示。**コードポイント単位**（`[...str].length`＝和文も半角も1文字）。タイトルは 255 ハード上限警告（230超で注意）、本文は推奨レンジのソフトガイド（薄い／標準／網羅）。クライアント側のみ＝サーバー・FPC への影響ゼロ。 |
| **ウィジェットと配置エリア** | 12種類のウィジェット（検索・最近のコメント・アーカイブ・カテゴリ・タグ・最新記事・記事の手動ピックアップ・Markdown テキスト・画像バナー・生 HTML・メニュー・連載一覧）を、6つのエリア（右/左サイドバー・ヘッダー下・本文の前/後・フッター）に置けます。ウィジェットごとに見出しを付けられます。保存時にエリア別・言語別の HTML へコンパイルし、空のエリアは何も出力しません。 |
| **記事ごとのレイアウト** | テーマが `theme.json` でレイアウト（どのエリアを出すか ＋ `<body>` のクラス）を宣言し、編集画面で選べます。同梱テーマは「標準」「1カラム」「シンプル」の3つです。 |
| **目次** | 記事ごとにオン/オフ。保存時に H2/H3 から作り、最初の H2 の直前に入れます（H2 が2つ以上あるときだけ）。見出しの id は重複しないよう採番します。 |
| **再利用ブロック** | **管理画面 → ブロック**で一度書いたものを、記事に `{{ block:slug }}` と1行書くだけで差し込めます。記事には目印だけを残し、ページキャッシュを書くときに展開するので、ブロックを直すと使っている全記事へ即座に反映されます（記事の再保存は不要）。 |
| **ボタン** | `[[button:ラベル\|URL\|補足]]` の1行で、補足文つきの誘導ボタンを出します。危険な URL スキームは出力しません。 |
| **リンク管理（`/go/`）** | **管理画面 → リンク**で `別名 → https://…` を登録し、記事からは `/go/別名` にリンクします。コンパイル済み配列から 302 で転送し、DB もページキャッシュも通りません。転送先は登録済みの `https://` だけで、応答には `X-Robots-Tag: noindex, nofollow` を付け、生成される `robots.txt` も `/go/` を除外します。クリック数も数えられます（`LINK_CLICK_COUNT=true`）。転送の後に日ごとのファイルへ1バイト足すだけで、DB は使わず、訪問者の情報も残しません。管理画面に今月・先月と、月ごとの日別の数を出します。 |
| **広告・PR 表記** | 記事ごとの「広告・プロモーションを含む」設定で、本文の冒頭に表記を入れ（文言は `SPONSORED_NOTICE_TEXT` で変更可）、外部リンクに `rel="sponsored"` を付けます。`/go/` へのリンクには常に `rel="sponsored nofollow"` が付きます。 |
| **公開枠と予約画面** | SEO 設定に毎日の公開時刻（例：`07:00, 12:00, 21:00`）を登録すると、編集画面に枠のボタンと「次の空き枠」が出ます。**管理画面 → 予約**は予約・公開済みの記事を「日付 × 公開枠」のマス目に並べ、空き枠を強調します。管理画面だけで完結し、公開ページには何も足しません。 |
| **タイトル・概要文・スラッグ** | ページタイトルの書式（`{title} \| {site}`）。概要文が空なら、保存時に本文から約120字の抜粋を作ります（`meta_description_auto`。目次と広告表記は除く）。スラッグが空なら、タイトル・日付と時刻（`20261024-0700`）・記事 ID（`p123`）から作ります。英数字の残らないタイトルは日付と時刻になります。 |
| **連載** | 小説の連載や章立てのチュートリアルのように、順番のある普通の記事のまとまり。各記事の本文の上に連載名と章、下に「前へ・目次・次へ」が出て、連載ごとに目次ページ `/post/series/{slug}` ができます（章見出し・各話の文字数・連載中／完結／休載中・任意の表紙と専用フィード。既定で `SERIES_PAGE_SIZE` × `SERIES_FPC_DEPTH` ＝ 1万本まで載る）。記事は自分の URL も他の機能もそのまま持ちます。前後の記事はページキャッシュを書くときに引き（それぞれ索引の1行引き）、変更時は本人・前後（変更前と変更後）・目次だけを消します。**管理画面 → 連載**（順序と章）と、各記事の編集画面で扱います。 |
| **コレクション** | 連載を順に並べて束ねる1段上のまとまり（大きな物語の各部、講座の各コース、地域の各エリア）。コレクションごとにページ `/post/collection/{slug}` ができ、公開済みの記事を持つ連載を表紙・状態・分量つきで並べます。各連載の目次にはコレクションへのリンクとコレクション内の前後の連載が、各記事には連載名の前にコレクション名が出ます。連載が属せるのは自分と同じ言語のコレクション1つだけです。公開側はすべて `series.cache.php` から読み、変更時はコレクションのページ・所属する連載の目次と、コレクション名の変更や連載の出し入れのときだけその連載の記事を、1ファイルずつ消します。**管理画面 → コレクション**と、各連載の画面で扱います。 |
| **文字数と読了時間** | 保存時に、描画後の本文から数えて記事に記録します（`char_count` / `reading_minutes`）。ルビの読み・コード・目次・広告表記は数えません。CJK の文字は1分あたりの文字数、それ以外は1分あたりの語数で時間を出して足し合わせるので、日英が混ざった記事でも妥当な値になります（`READING_SPEED_CJK` / `READING_SPEED_WORDS`）。同梱テーマは「約N分」を表示します（`SHOW_READING_TIME`）。 |
| **構造化データ（JSON-LD）** | 記事に `BlogPosting` と `BreadcrumbList`（連載の記事は `isPartOf` を持ち、パンくずが連載を通る）、連載の目次に `CreativeWorkSeries`（コレクションに属していれば `isPartOf` を持ち、パンくずがコレクションを通る）、コレクションのページに `CollectionPage`、固定ページに `WebPage`、トップに `WebSite`。ページキャッシュを書くときに組み立てます。`application/ld+json` はデータブロックなので、CSP にハッシュは要りません。プラグインも記事の保存時に schema.org のデータを足せます（`content_render`）。記事と一緒に保存し、同じように出力します。 |
| **配信用フィード** | Atom/RSS に加えて JSON Feed 1.1（`/feed.json`）、さらに「フィードを出す」をオンにしたカテゴリ別・連載別のフィード（`/feeds/{lang}/category/{slug}.*`・`/feeds/{lang}/series/{slug}.*`）。JSON の各記事は `_hbp.share_text` を持ちます。手入力の SNS 用文面か、保存時にタイトル・概要・カテゴリのハッシュタグから作った文面で、**X の重み付き文字数**（日本語 2・URL 23）でリンク分を残して収めます。 |
| **スラッグ変更時の 301** | 公開済みの記事のスラッグを変えると旧スラッグを残し、`/post/{旧}` をコンパイル済みの配列から現在の URL へ 301 で返します（DB を引かず、キャッシュにも載せない）。連鎖は畳み、別の記事が同じスラッグを使えばそちらが優先です。 |
| **記事テンプレート** | 新しい記事のひな形（タイトル・本文・カテゴリ・タグ・レイアウト・目次・広告表記。`{date}` は今日の日付）。使うと**写す**だけなので、あとでテンプレートを直しても既存の記事は変わりません。 |
| **囲み・吹き出し・記事カード** | `:::quote 出典\|URL`・`:::box summary 見出し`・`:::say 話者` 〜 `:::` で、通常の Markdown を出典付き引用・囲み枠・吹き出し（話者は管理画面で登録）に包みます。`{{ card:slug }}` は別の公開記事へのカードを焼き込みます。外側はサニタイザの後に検証済みの引数から組み立て、中身は通常どおりサニタイズします。 |
| **WebP と画像の寸法** | アップロードした JPEG/PNG には WebP 版（`{file}.webp`、小さくなる場合だけ）も作り、`<picture>` で出します。本文の画像には実寸の `width` / `height` を付け、読み込み中にレイアウトがずれません。WebP 版も `attachments` の1行なので、移動・削除・GC は元の画像と一緒です。`IMAGE_WEBP=off` で無効。 |
| **条件付き GET** | キャッシュから返すページに `ETag` / `Last-Modified`（キャッシュファイルから作る。`stat` 1回）と `Cache-Control: no-cache` を付け、`If-None-Match` / `If-Modified-Since` が一致すれば **304** を返します。 |
| **生 HTML の許可を記事ごとに記録** | 埋め込みがサニタイザを通るかどうかを記事ごとに記録します。基準は「最後に**本文**を保存した人が `post:raw_html` を持っていたか」です。メタ情報だけの保存は記録を引き継ぎ、`posts:recompile` もこれに従うので、権限の低い人がカテゴリを直しても管理者の埋め込みは消えません。意図して取り消すときは `posts:recompile --reassess` か、ロールを下げるときの「埋め込みも無効にする」を使います。 |
| **アイキャッチ画像 / OGP** | `posts.featured_image` ＋ `featured_image_alt`。右ドロワーで設定。フォールバック連鎖（本文先頭画像 → サイトロゴ）を**保存時に解決**して焼き付け — 実行時の本文走査ゼロ。`og:image` を駆動。 |
| **レスポンシブ・流動的タイポグラフィ** | テーマ指針：読者側は本文カラム ~720px・`clamp()` 16→18px、管理側はリキッド全幅・ラベル14px・**入力欄≥16px**（iOSズーム防止）。 |
| **メディアの物理隔離** | 下書きメディアは `storage/upload/`（Web到達不可）に格納。公開時に `public/assets/articles/` へ atomic 移動、**非公開化で逆移動**。 |
| **メディアライフサイクル** | 公開/非公開で移動するファイルの正は `attachments` テーブル（本文正規表現は補助検証）。孤児の下書きファイルは `media:gc` で回収。 |
| **ディレクトリ階層化（sharding）** | メディアはファイル名先頭の `{ab}/{cd}/` 2階層（65,536分岐）に分散保存し、単一ディレクトリへのファイル集中（数百万規模での走査劣化・inode 上限）を防止。`attachments.filename` はファイル名のみ保持し、保存/配信パスは単一の `shardPath()` で導出（スキーマ変更なし）。既存フラット配置は `media:reshard` で移行。 |
| **保存先ディレクトリの自動確保** | 書き込み前に単一ヘルパ `ensureDir()` が保存先（親＋シャード中間 `{ab}/{cd}/`）を再帰作成（既定 0755・`.env` `MEDIA_DIR_MODE` で変更可）。インストール/環境診断で3メディア親の作成・書き込み可否を事前検証。失敗時は明確なエラーを返し **`attachments` 行を作らない**（順序＝ディレクトリ確保→保存成功→DB記録）。 |
| **アバターアップロードの統一** | 通常ユーザー・Super User とも専用 API でアバターをアップロード。本文画像と同じ **EXIF除去・`finfo`・`shardPath()`・`ensureDir()`** を共有し、`public/assets/site/avatars/{ab}/{cd}/` へ保存。手動直上げ＝EXIF素通りの穴を解消。Super User は DB 非依存のため参照のみ `.env` `SUPER_USER_AVATAR` に手動記載。 |
| **コメントのメール任意化** | コメントは名前＋本文のみ必須、**メール・ウェブサイトは任意**（`comments.author_email` は NULL 許容）。HBP は返信通知メールも外部 Gravatar も持たず、使えないメールを収集しない。コメント者アバターは**同梱の SVG シルエット**（`public/assets/site/avatar-default.svg`・`fill="currentColor"` でテーマ追従）＝外部リクエストゼロ。コンテンツ単位の受付可否はエディタ右ドロワーの `posts.allow_comment` トグル。 |
| **コメント管理のフィルタ** | コメント管理画面をコンテンツ一覧と統一デザインに（PC=フィルタバー＋テーブル、スマホ=カード、ページネーション）。ステータス区分（件数バッジ付き）＋**投稿日時の期間**＋名前/メール/ウェブサイト（`LIKE`）＋紐づくコンテンツ（`post_id`・コンテンツ一覧から導線）で絞り込み。**本文は意図的に検索対象外**（長文＝索引非効率）。索引追加なし — `status`/期間は `idx_status_created`、`post_id` は `idx_comments_post`。一括操作なし・削除は確認必須。要 `comment:moderate`。 |
| **スーパーユーザー** | 最高権限の管理者を `.env` のみで認証 — DBには一切保存しない。DB全消去でも締め出されない。 |
| **ロールベースアクセス制御** | 静的RBACマトリクス（`permissions.php`・DBクエリゼロ）。4つのスタッフロール（Administrator / Editor / Author / Contributor）＋ Super User を、18の細粒度権限（記事・コメント・メディア・分類・ナビ・ブロック・テンプレート・リンク・メンテ・IP・プラグイン・テーマ・ユーザー・設定）にマッピング。 |
| **ネイティブTOTP 2FA** | RFC 6238 準拠。リプレイ防止（`tfa_last_step`）、5回失敗でセッション破棄、time-step再利用検知。 |
| **マニフェスト型プラグイン** | `manifest.json` でフックを宣言。フックレジストリは事前コンパイル＋優先度ソート済み。リクエストごとの全プラグインロードなし。`<head>` と `<body>` 末尾へ出す静的な HTML 断片はページキャッシュに焼き込まれ、実行時コストはゼロ。管理画面にも自分のページとメニューを足せます（`admin_pages`。既存の権限で守る）。断片はプラグインの設定から作ることもでき（断片を作るときに生成）、マニフェストには要る HayabusaPress と PHP の版を書けます（`requires`）。 |
| **zip-slip安全インストーラ** | `PluginInstaller` が全ZIPエントリを検証し、シンボリックリンク＋zip爆弾を拒否、任意で Ed25519 署名を強制（`manifest.json` の `"files"` で全ファイルを保証）。 |
| **確認してから適用するプラグイン・テーマの更新** | 新しい版はいったん取り込み、確認（ファイルの差分・PHP の構文エラー・コードがしていること）を経てから適用する。インストール済みの版は退避して1回の操作で戻せ、途中で中断された更新は修復できる。 |
| **改ざん検知** | プラグインのファイルを最後に承認したときの状態と、本体のファイルをリリースに付いてくる一覧（`core/release.files.php`）と、管理画面へのログイン時と再構築のたびに比べる（リクエストごとには行わない）。 |
| **デュアルIPブロックリスト** | `blocked_ips` テーブルが POST型スパムをブロック。`SITE_IP_DENYLIST` はコンパイル済み配列でページ閲覧をブロック — DBヒットゼロ。コメント・お問い合わせ・検索結果のページは IP ごとに回数を制限（`COMMENT_RATE_LIMIT` / `CONTACT_RATE_LIMIT` / `SEARCH_RATE_LIMIT`）。検索の回数はファイルで数えるので、大量の検索が DB への書き込みに変わることはありません。 |
| **Atom 1.0 + RSS 2.0 + JSON Feed** | 言語別の事前コンパイルフィード（`feed.atom.xml`・`feed.rss.xml`・`feed.json`。`FEED_FORMAT` で選ぶ）。記事公開時に生成 — 配信時DBゼロ。全 `<head>` に autodiscovery `<link>`。 |
| **予約公開** | `status='scheduled'` ＋ `published_at`（UTC）。擬似cron（既定・**FPC高速パスへの影響ゼロ**＝整数1回比較）、OS cron、手動 `/cron` エンドポイントで発火。`published_at` が投稿日時の単一の真実。 |
| **サイトマップインデックス** | サイト規模が大きくなると `sitemaps/posts-N.xml`（5万URLチャンク）へ自動分割。 |
| **ブラウザメンテナンス** | 管理画面 → メンテナンスページから sitemap / feeds / plugins / 全キャッシュをブラウザで再生成 — SSH不要（`system:init` 相当）。 |
| **設定可能な管理URL** | `ADMIN_PATH` を任意の値に（フロントコントローラルーティング・`.htaccess` 編集不要）。予約済み公開ルートは `admin` にフォールバック。 |
| **共有レンタルサーバー対応** | 方式B（本体を公開ルート外＋`HBP_BASE_PATH`）または方式A（`.htaccess` リライト）。`.env` 露出はインストール時に自己診断。 |
| **MySQL 8 + PostgreSQL 13–16** | 完全なデュアルドライバ対応。FK挙動・部分インデックス・UPSERT構文をすべて適切に分岐。 |
| **XML-RPCなし** | 一行も書かない。攻撃面を排除。 |

---

## 動作要件

| コンポーネント | 要件 |
|---|---|
| **PHP** | 8.0 以降（`declare(strict_types=1)` を厳格に強制） |
| **データベース** | MySQL 8.x **または** PostgreSQL 13–16 |
| **Webサーバー** | Nginx（推奨）· Apache（`mod_rewrite`） |
| **PHP拡張** | `pdo_mysql` または `pdo_pgsql`、`mbstring`、`hash`、`ZipArchive`、`dom` |
| **任意** | `sodium`（Ed25519 プラグイン署名 ＋ 2FAシークレット暗号化） |

---

## クイックスタート

### 方法A — ブラウザインストーラ

Webサーバーのドキュメントルートを `public/` に設定してサイトを開きます。
`.env` が無ければ、組み込みインストーラが自動起動し、次を収集します：

1. サイト名・URL・既定コンテンツ言語
2. データベースドライバと接続情報
3. スーパーユーザーのメール・パスワード・管理画面UI言語
4. 管理画面パス（`admin` から変更してログインURLを秘匿）

インストーラは `.env` を生成し、スキーマを適用、Hello World 記事を投入、全キャッシュをコンパイルし、ログインページへリダイレクトします。

> **共有レンタルサーバー利用者**：先に [共有レンタルサーバーへのデプロイ](#共有レンタルサーバーへのデプロイ) を読んでください。

### 方法B — CLI（ヘッドレス / Docker）

```bash
# 1. クローン
git clone https://github.com/2bo-velocity/hayabusapress.git && cd hayabusapress

# 2. 設定
cp .env.example .env
# .env を編集: DB接続情報、SITE_URL、SUPER_USER_EMAIL など

# 3. シークレット生成
php core/cli.php tool:key              # → APP_KEY を .env に貼る
php core/cli.php tool:hash "password"  # → ハッシュを SUPER_USER_PASSWORD_HASH に貼る

# 4. スキーマ適用 + サンプル記事投入 + マイグレーション baseline 記録
php core/cli.php db:install

# 5. 全キャッシュをコンパイル
php core/cli.php system:init
php core/cli.php plugins:rebuild
php core/cli.php authors:rebuild
```

**Docker / コンテナのエントリポイント：**

```bash
php core/cli.php db:install && php core/cli.php system:init && php core/cli.php plugins:rebuild
```

### 方法C — 既存インストールのアップグレード

スキーマ変更を伴うリリースには、`core/database/migrations/` に前進専用のマイグレーションが付きます（[差分マイグレーション](#diff-migrations)を参照）。手順はどのリリースでも同じです。

```bash
# 1. まず DB とファイルをバックアップ
mysqldump ...

# 2. 新コードをデプロイ — スキーマ変更の前に新クラスが存在している必要あり

# 3. 未適用のマイグレーションを適用（冪等・前進専用）
php core/cli.php db:status    # DB版とコード版、未適用の一覧を表示
php core/cli.php db:migrate

# 4. 派生データを作り直し、全キャッシュを再生成
php core/cli.php system:init && php core/cli.php plugins:rebuild
```

**1.4.0**（`V001004000`）へ上げるときは、3 と 4 のあいだで `php core/cli.php posts:recompile --reassess` を
1回実行します。各記事の本文で生 HTML を通すかどうかを（著者の現在のロールから）記録し、自動の概要文と SNS 用文面を作ります。

**1.5.0**（`V001005000`）へ上げるときも、3 と 4 のあいだで `php core/cli.php posts:recompile` を1回実行します。
既存の記事の文字数と読了時間を埋めます（連載は空の状態から始まるので、ほかに埋め直すものはありません）。

**1.6.0** へ上げるときはスキーマの変更がありません（`SCHEMA_VERSION` は `V001005000` のまま）。`db:migrate` は何もしないので、
手順4（`system:init`）だけを実行してください。アップグレード後の最初の `system:init`（または最初の管理画面へのログイン）が、
改ざん検知のために、その時点のプラグインのファイルを承認済みとして記録します。

**1.7.0**（`V001007000`）へ上げるときは、手順3と4だけです。`db:migrate` が `collections` テーブルと `series` の2列を足します
（連載は、コレクションに入れるまでどこにも属しません）。埋め直すものはありません。

**1.7.1** はスキーマを変えません（`V001007000` のまま）。手順4（`system:init`）だけで、`robots.txt` が無いサイトには既定のものが書かれます（あるものは置き換えません）。

**1.8.0** はスキーマを変えません（`V001007000` のまま）。手順4（`system:init`）だけです。`system:init` がページキャッシュも空にするので、直後のアクセスで作り直されます。

**1.9.0**（`V001009000`）は手順3と4だけです。`db:migrate` が `posts` に1列（`structured_data`。プラグインが使うまでは空）を足し、`system:init` が、テーブルが増えた同梱プラグイン（`hbp-contact` の受信箱）を有効にしていればそのテーブルを作ります。

**1.9.1** はスキーマを変えません（`V001009000` のまま）。手順4（`system:init`）だけです。nginx では、`deploy/nginx.sample.conf` の `add_header X-Content-Type-Options nosniff always;` の行を自分の設定に写してください（Apache は同梱の `public/.htaccess` から読みます）。Cloudflare などのプロキシの後ろでは `TRUSTED_PROXIES` が設定されているか確かめてください。検索に IP ごとの回数制限（`SEARCH_RATE_LIMIT`）が入りました。

**1.9.2** はスキーマを変えません（`V001009000` のまま）。手順4（`system:init`）だけです。

**1.10.0** はスキーマを変えません（`V001009000` のまま）。手順4（`system:init`）だけです。プラグイン画面に、この版が読まない `manifest.json` のキーについての警告が出ることがあります。それ以外のプラグインの動きは変わりません。

#### SSH が無い場合

新しいファイルを FTP でアップロードしてから、**管理画面 → メンテナンス → アップグレード**を開きます。同じ手順をブラウザで順に進めます。

1. **事前確認** — PHP の版と拡張、書き込めるべきフォルダ、`storage/upload/` と `plugins/_incoming/` が HTTP で取得できないこと、
   データベースへの接続。失敗があれば、データベースの手順へ進めません。
2. **opcache のリセット** — PHP がメモリに持つコンパイル済みのコードを消します（Web サーバーの PHP で `opcache_reset()`）。
   `opcache.validate_timestamps=0` のサーバーでは、これをしないとアップロード後も古いコードが動き続けます。CLI からは Web サーバーの
   キャッシュに届きません。
3. **データベース** — 未適用のマイグレーションを適用します。`.env` で `WEB_UPGRADE_UNTIL` を開いておくこと（後述）、パスワードの
   再確認、データベースのバックアップを取ったことのチェックが必要です。
4. **記事** — すべての記事を 200 件ずつ再生成します（リリースノートの `posts:recompile`）。PHP の実行時間の上限に収まり、
   中断しても続きから再開できます。
5. **キャッシュ** — **全キャッシュ再生成**（`system:init`）と同じです。

推奨は SSH と CLI です。スキーマを変える画面の手順は、`.env` で期限付きで開かない限り使えません。

> **手順4の中身はリリースごとに異なります。** スキーマ変更によっては、非正規化データを埋め直すまでサイトが正しく表示されません（よく使うのは `tags:reindex`＝`post_tags` の一覧キー、`counters:rebuild`＝`categories.post_count` / `tags.post_count`）。どれが必要かは各リリースのリリースノートに明記します。
>
> `core/database/schema.{mysql,pgsql}.sql` を手で取り込んだ場合（phpMyAdmin など）は、そのファイル自身が版を記録しているので**すでに最新版**であり、`db:migrate` は何もしません。

---

## 初期キーの生成（`APP_KEY` と `SUPER_USER_PASSWORD_HASH`）

インストール時、`.env` にはこの2つの値が必要です。**どちらも生のパスワードではなく、整形済みの文字列です。**

```dotenv
# 🔑 アプリケーションキー（暗号化・署名キー）
APP_KEY="base64:CHANGE_ME"

# 🛡️ スーパーユーザー（最上位管理者）パスワードハッシュ
SUPER_USER_PASSWORD_HASH='$2y$10$...'
```

同梱CLI（`tool:key` / `tool:hash`）が SSH 環境では最速ですが、**SSH なしでも両方生成できます**。

> ⚠️ **重要**
> - **パスワードハッシュを「オンライン生成サイト」で作らないこと** — パスワードが第三者サーバーへ送信される恐れがあります。**必ず自分のマシンでローカル生成してください。**
> - **`APP_KEY` は一度設定したら変更しないこと。** 変更すると暗号化済みデータ（例：2FAシークレット）が復号不能になります。
> - 生成した値や生パスワードを、チャット・メール・スクショで誰かに送らないこと。

### 1. `APP_KEY` の生成

これは **32バイトのランダム値を base64 エンコード**し、`base64:` を前置したものです。いずれかの方法で：

| 方法 | コマンド | 環境 |
|---|---|---|
| A. 同梱CLI（最速） | `php core/cli.php tool:key` | SSH |
| B. PC上のPHP | `php -r "echo 'base64:' . base64_encode(random_bytes(32)) . PHP_EOL;"` | SSHなし |
| C. OpenSSL | `echo "base64:$(openssl rand -base64 32)"` | Mac/Linux・SSHなし |
| D. ブラウザコンソール | `"base64:" + btoa(String.fromCharCode(...crypto.getRandomValues(new Uint8Array(32))))` | PHP/OpenSSLなし |

> 方法Dは、DevTools（`F12`）→ **Console** で上記行を貼り付け、表示された `"base64:…"` の**ダブルクォート内**の中身を使います。`crypto.getRandomValues` は完全にブラウザ内で動き、外部送信はありません。

`.env` への記入（`base64:` 値は `$` を含まないのでダブルクォートで可）：

```dotenv
APP_KEY="base64:k7Xp2v9Qw…（生成した値）…="
```

### 2. `SUPER_USER_PASSWORD_HASH` の生成

これは **ログインパスワードそのものではなく、その bcrypt ハッシュ**（`$2y$10$...`・約60文字）です。ログイン時に入力したパスワードがこのハッシュと照合され、生パスワードは `.env` に保存されません。

| 方法 | コマンド / 手順 | 環境 |
|---|---|---|
| A. 同梱CLI（最速） | `php core/cli.php tool:hash "your-password"` | SSH |
| B. PC上のPHP（推奨） | `php -r "echo password_hash('your-password', PASSWORD_BCRYPT) . PHP_EOL;"` | SSHなし |
| C. 一時PHPファイル | 下記参照（PHPは動くが SSH が無いホスト向け） | SSHなし |

> 💡 **シェル履歴に残さない（Mac/Linux・任意）** — コマンドラインにパスワードを打つと履歴に残ります。気になる場合：
> ```bash
> php -r 'fwrite(STDOUT, "Password: "); system("stty -echo"); $p = trim(fgets(STDIN)); system("stty echo"); echo PHP_EOL . password_hash($p, PASSWORD_BCRYPT) . PHP_EOL;'
> ```

**方法C（一時PHPファイル）** — PHP は動くが SSH が使えない場合：

1. この `makehash.php` を Web 領域（`public_html` など）にアップロード：
   ```php
   <?php
   // makehash.php — ハッシュ生成後ただちに削除すること
   if (!empty($_GET['p'])) {
       echo '<pre>' . htmlspecialchars(password_hash($_GET['p'], PASSWORD_BCRYPT)) . '</pre>';
   } else {
       echo '<form>Password: <input name="p" autocomplete="off"><button>Generate</button></form>';
   }
   ```
2. `https://your-site/makehash.php` を（**HTTPS** で）開き、パスワードを入力 → **Generate**。
3. 表示された `$2y$10$...` をコピー。
4. **`makehash.php` を削除** — 残すと誰でもハッシュ生成できてしまいます。

#### `.env` への記入（シングルクォート必須）

bcrypt ハッシュは `$` を含みます。HBP の `.env` では **シングルクォート `'...'` は値をそのまま読み込み**ますが、ダブルクォート `"..."` は `$` を特殊扱いして壊す恐れがあります。**ハッシュは必ずシングルクォートで囲んでください。**

```dotenv
SUPER_USER_PASSWORD_HASH='$2y$10$abcdefghijklmnopqrstuv0123456789ABCDEFGHIJKLMNOPQRSTU'
```

- ✅ 正：シングルクォート `'$2y$10$...'`
- ❌ 誤：ダブルクォート `"$2y$10$..."`（`$2y` で壊れる恐れ）／ クォートなし

### 3. 設定したあと

- `APP_KEY` が `base64:CHANGE_ME` のままでないことを確認。
- スーパーユーザーのメール（`.env` の `SUPER_USER_EMAIL`）と、ハッシュ化した生パスワードで管理画面にログイン。
- 失敗する場合：(1) ハッシュがシングルクォート、(2) ハッシュ元のパスワードが入力と一致、(3) コピー時に欠けていない（bcrypt は約60文字）— を確認。
- **（任意）スーパーユーザーのアバター。** `SUPER_USER_AVATAR` には**ファイル名のみ**（パス不要）を設定します。**専用のアバターAPIからアップロード**して EXIF 除去・`shardPath()` 配置を行い、表示されたファイル名を `.env` に手動記載します（手動直上げは非推奨＝EXIF が残るため）。配信は `public/assets/site/avatars/{ab}/{cd}/{file}`。未設定（空）ならアバターなし。変更後は `php core/cli.php authors:rebuild` を実行。

### 4. FAQ

- **`APP_KEY` を後で変更できる？** 原則不可 — 暗号化データが読めなくなります。やむを得ない場合は移行手順書の再暗号化手順に従ってください。
- **パスワードを変えたい？** 新パスワードを再ハッシュして `SUPER_USER_PASSWORD_HASH` を置き換え。
- **なぜ生パスワードを `.env` に保存しない？** `.env` が漏れても、一方向ハッシュは元のパスワードに戻しにくいためです。
- **オンライン bcrypt 生成器は？** 非推奨 — パスワードが外部送信される恐れ。必ずローカル（または自サーバーの一時ファイル）で生成を。

---

## 共有レンタルサーバーへのデプロイ

多くの共有レンタルサーバーは公開ディレクトリ（`public_html`・`htdocs`・`www`）が固定で変更できません。HBP リポジトリ全体をそこに置くと、`core/`・`.env`・`storage/` が Web に露出し、`https://example.com/.env` から DB 認証情報やスーパーユーザーのパスワードハッシュが漏れます。

HBP は2つのデプロイ方式を提供します。**方式B を推奨します。**

### 方式B — 本体を公開ルート外に配置（推奨）

`public/` の中身だけを公開ルートに置き、それ以外はすべて外に置きます。

```
/home/user/
├── hbp-app/                ← core/, storage/, plugins/, themes/, .env（Web到達不可）
└── public_html/            ← public/ の中身のみ
    ├── index.php           ← HBP_BASE_PATH で hbp-app を参照
    ├── .htaccess
    └── admin/
        └── index.php
```

`public/index.php`（および `public/admin/index.php`）の冒頭付近にこの行を追加：

```php
define('HBP_BASE_PATH', '/home/user/hbp-app');
```

または、サーバー環境変数 `HBP_BASE_PATH=/home/user/hbp-app` を設定。

### 方式A — `.htaccess` リライト（Apache / LiteSpeed のみ）

同梱の `deploy/htaccess.root` を公開ルート直下に `.htaccess` として配置します。全リクエストを `public/` へリライトし、`core/`・`storage/`・`.env` への直アクセスを拒否します。

> **重要**：サーバーで `AllowOverride` が有効な場合のみ動作します。無効なら方式B を使ってください。

> **503「Dangerous placement detected」？** 方式A では本体が公開ルート内に入るため、bootstrap の自己防衛が既定で停止します。`https://your-site/.env` が 403/404 を返すことを確認（下記）したうえで、`.env` に `HBP_ALLOW_NESTED_ROOT=true` を設定して停止を解除してください。`.env` がまだ到達可能（200）なら絶対に true にせず、方式B に切り替えてください。

### デプロイ後の確認

いずれの方式でも、次のURLが **403 または 404**（200 ではない）を返すことを確認：

```bash
curl -o /dev/null -s -w "%{http_code}\n" https://example.com/.env
curl -o /dev/null -s -w "%{http_code}\n" https://example.com/core/
curl -o /dev/null -s -w "%{http_code}\n" https://example.com/storage/
```

いずれかが 200 を返したら、ただちに停止してデプロイ方式を見直してください。

手順の詳細は `deploy/README-shared-hosting.md` を参照。

Nginx では `deploy/nginx.sample.conf` がフィードのファイルを直接配信し、無ければ `index.php` に回します（Auto-Healing）。
対象は `/feed.atom.xml`・`/feed.rss.xml`・`/feed.json`、それぞれの `/{lang}/…`、そして `/feeds/{lang}/category/` 以下のカテゴリ別フィードです。

---

## CLIリファレンス

### セットアップ & マイグレーション

| コマンド | 説明 |
|---|---|
| `tool:key` | HMAC・暗号化用の `base64:` エンコード `APP_KEY` を生成 |
| `tool:hash "pw"` | `SUPER_USER_PASSWORD_HASH` 用の bcrypt/argon2id ハッシュを生成 |
| `db:install` | **新規インストール。** `schema.{driver}.sql`（フルスキーマ＋シード）を適用。末尾の baseline INSERT が `V001000000` を記録し、DBは即「最新」状態になる |
| `db:migrate` | **アップグレード。** `schema_migrations` に未記録の `V…` のみを昇順・前進専用で適用し、各々を実 SHA-256 で記録。同時に実行できるのは1つだけ（管理画面のアップグレードとロックを共有）。文が失敗すると終了コード 1 で止まり、そのマイグレーションは記録しない（PostgreSQL はまるごと元に戻り、MySQL はそれより前の文が残る）。原因を直してもう一度実行する |
| `db:status` | レポート：**DBの版 vs `SCHEMA_VERSION`（コード）vs ドライバ**、未適用マイグレーション一覧＋実行コマンド、checksum 検証（`BASELINE` はスキップ） |

### キャッシュ & ビルド

| コマンド | 説明 |
|---|---|
| `system:init` | 全キャッシュをコンパイル：ルート・メニュー・カテゴリ・タグ・サイドバー・SEO・プラグイン・著者シングルトン・セキュリティヘッダ |
| `plugins:rebuild` | プラグインレジストリ＋優先度ソート済みフックマップを再コンパイル、ルート同期 |
| `plugins:checksums {dir\|id}` | 全ファイルの SHA-256 を `manifest.json` の `"files"` に書く。署名するパッケージ用（`REQUIRE_SIGNED_PLUGINS`） |
| `plugins:apply {id} [--yes] [--accept=author,signer,version]` | `plugins/_incoming/{id}/` を端末で確認して適用する。インストール済みの版は退避される。`--accept` で確認が求める同意を与える |
| `plugins:rollback {id} [--yes]` | プラグインを退避してある前の版に戻す（データベースは戻らない） |
| `plugins:repair [id]` | 中断されたプラグインの操作を完了させるか取り消す（id なしで一覧） |
| `plugins:status` | 全プラグインと、直前の再構築で読み飛ばしたもの・管理画面の外で変わったファイル・起こしたエラー |
| `plugins:ack {id}` | 管理画面の外で変わったプラグインの今のファイルを確認済みにする（PHP の構文エラーがある間は拒否） |
| `plugins:scan {dir\|id}` | プラグインのコードがしていること — 確かめるための手がかりで、マルウェアの検査ではない |
| `themes:rollback {name} [--yes]` | テーマを退避してある前の版に戻す |
| `themes:repair [name]` | 中断されたテーマの操作を完了させるか取り消す（名前なしで一覧） |
| `system:verify [--ack]` | 管理画面の外で変わったプラグインと本体のファイルを確認する。違いがあれば終了コード 1（cron から使える）。`--ack` は今の違いをすべて確認済みにする |
| `release:files --list=FILE` | `core/release.files.php`（配布する全ファイルの SHA-256）を書く。リリースの作業で使うもので、サイトでは不要 |
| `lang:rebuild [locale]` | 指定ロケール（または全ロケール）のMUIビューキャッシュを削除し再焼き付けを強制 |
| `assets:rebuild` | テーマCSS/JS編集後、全FPC＋ビューキャッシュをパージし CSP ハッシュを再計算 |
| `authors:rebuild` | `authors.cache.php` を再生成し、影響を受ける記事FPCをパージ |
| `posts:recompile [--reassess [--user=ID]]` | 全記事で Markdown → HTML ＋ サニタイザを、各記事に記録された生 HTML の許可で再実行（サニタイザ規則・`SPONSORED_NOTICE_TEXT`・話者・カードの参照先を変えた後に使用）。自動の概要文と SNS 用文面、文字数と読了時間も作り直す。`--reassess` は先に、各本文を最後に保存した人の現在のロールから許可を付け直す（`--user=ID` で保存者を1人に絞る。`0` は Super User）。描画に失敗した記事は一覧に出して飛ばす（終了コード 1）。実行中に編集で保存された記事は、編集者が保存したままにする |
| `blocks:rebuild` | `blocks.cache.php`（再利用ブロック）を再コンパイルし、全FPCをパージ |
| `links:rebuild` | `links.cache.php`（`/go/` の別名表）を再コンパイル |
| `media:gc [--days=N]` | `attachments` のどの行も参照しておらず N 日以上古い `storage/upload/` の孤児ドラフトメディアを回収（既定7日）。`{ab}/{cd}/` シャードを再帰走査 |
| `media:reshard [--dry-run]` | 既存のフラット配置を `{ab}/{cd}/` 2階層へ移行：ファイル移動＋本文/アイキャッチの公開URLをフラット→シャードへ書換し、検索インデックス・一覧FPC・サイトマップ・フィードを再生成。冪等 |
| `cache:purge-category {id}` | あるカテゴリの全記事FPCをパージ（精密クリーンアップ） |
| `config:rebuild` | `env.cache.php` を明示的に再生成 |
| `feed:rebuild` | 全言語と、フィードを有効にした全カテゴリ・全連載のフィードを再生成（`FEED_ENABLED=true`） |
| `posts:publish-due` | `published_at` が到来した `scheduled` 記事を昇格（cron / 手動トリガー） |
| `schedule:recompile` | `next_schedule.php`（次の擬似cron発火時刻）を再計算 |

> **SSHなし？** **管理画面 → メンテナンス**ページが同じ再生成をブラウザから実行します — sitemap・feeds・plugins・**全キャッシュ**（`system:init` 相当）を再構築。`db:migrate` と `posts:recompile` は**メンテナンス → アップグレード**で行えます（[方法C](#方法c--既存インストールのアップグレード)）。`maintenance:run` 権限（Administrator または Super User、後述）が必要。CLI が使えない共有レンタルに最適。

### セキュリティ操作

| コマンド | 説明 |
|---|---|
| `tfa:reencrypt` | 既存の平文TOTPシークレットを `Crypto::encrypt()` で暗号化 |
| `admin:ip-show` | 現在の管理画面IP許可リスト設定を表示 |
| `admin:ip-disable` | 許可リストを即時クリア（締め出し時の SSH 脱出口） |
| `comment:block-ip {ip}` | IP/CIDR を手動で POST ブロックリストに追加 |
| `comment:unblock-ip {ip}` | IP をブロックリストから削除 |
| `comment:blocklist` | ブロック済みIPを理由・期限・ヒット数つきで一覧 |
| `site:deny-ip {ip}` | IP/CIDR をページ閲覧拒否リストに追加 |
| `site:allow-ip {ip}` | ページ閲覧拒否リストから削除 |
| `site:denylist` | `site_denylist.cache.php` を再コンパイルして表示 |

---

## アーキテクチャ

### 事前コンパイルアーキテクチャ

高コストな計算はすべて**保存時**に行います。フロントエンドのリクエストは何も払いません。

| 対象 | コンパイル契機 | 保存先 |
|---|---|---|
| Markdown → HTML | 記事保存 | `posts.content_html` |
| ルートマップ | プラグイン / 言語 / 設定変更 *（記事保存では発火しない）* | `cache/routes.cache.php` |
| メニュー | メニュー保存 | `cache/menus.cache.php` |
| サイドバー | ウィジェット保存またはトリガー | `cache/sidebar_{loc}_{lang}.cache.php` |
| 著者プロフィール | プロフィール編集または `authors:rebuild` | `cache/authors.cache.php` |
| hreflang リンク | 記事保存（翻訳グループ変更） | `posts.hreflang_cache` |
| CSP ハッシュ | `assets:rebuild` | `cache/security_headers.cache.php` |
| テーマ CSS/JS | ビューコンパイル | ビューキャッシュ HTML にインライン化 |
| サイトマップ | 記事公開 / 非公開 | `public/sitemap.xml`（＋`sitemaps/`） |
| フィード（Atom/RSS/JSON） | 記事公開 / 非公開、カテゴリ保存 | `public/feed.{atom.xml,rss.xml,json}`、`public/{lang}/…`、`public/feeds/{lang}/category/{slug}.*` |
| 概要文の抜粋 ＋ SNS 用文面 | 記事保存 | `posts.meta_description_auto`、`posts.share_text_auto` |
| スラッグの転送表 | 記事保存 / ゴミ箱 / 復元 / 削除 | `cache/redirects.cache.php` |
| 次回スケジュール発火時刻 | 記事保存 / publish-due | `cache/next_schedule.php`（整数1個） |

### オンデマンドFPC

```
GET /post/hello-world
  ↓ キャッシュヒット?
  YES → セキュリティヘッダ送出 → readfile() → exit        ← DBゼロ
  NO  → flock 取得 → DB取得 → レンダ → atomic rename → 送出 → readfile
```

FPC ファイル命名：`{lang}_{type}_{slug}.html` · ページネーション：`{lang}_home_p2.html`

キャッシュヒット時はキャッシュファイルから作った `ETag` / `Last-Modified` と `Cache-Control: no-cache` も送るので、
ブラウザやクローラーは問い合わせ直し、ページが変わっていなければ本文なしの **304** を受け取ります。パージ（編集）で
ファイルが作り直されると、値も変わります。

### ルーター：O(1) パターンマッチング

ルートキャッシュは**最小マップ**だけを保持します — プラグイン・特殊エンドポイント・利用可能言語・既定言語。個々の記事やカテゴリは列挙しません。記事保存は `RouterCompiler::compile()` を**発火しません**。

```
URL → 言語プレフィックス除去 → プラグインマップ照合 → パターン照合（post|page|category|tag|archive|home）
                                                       ↓
                                            FPCキー構築 → ヒット? → readfile
                                                                  → ミス: DB + レンダ + 保存
```

### 精密なFPC無効化

`CacheManager::purgePost()` は、変更された記事に依存するものだけを無効化します：

| パージ対象 | 条件 |
|---|---|
| `{lang}_post_{slug}.html` | 常に |
| `{lang}_home.html` + `_p{n}.html` | post タイプ |
| `{lang}_list_category_{cat}.html` + ページ | カテゴリあり |
| `{lang}_list_tag_{tag}.html` + ページ | タグあり |
| `{lang}_list_archive_{YYYY-MM}.html` + ページ | 日付あり |

全再構築なし。TTLなし。古い読み出しは構造的に発生不能。

### 著者シングルトン

```php
// コンパイル時（プロフィール保存 / CLI）
// authors.cache.php → [0 => SuperUser, 3 => YamadaTaro, ...]

// レンダ時（JOINゼロ）
$author = AuthorCompiler::get($post['user_id'] ?? 0);
```

bio を変更すると、次のリクエストが来た瞬間に全記事ページへ反映 — 1記事ずつキャッシュを無効化する必要はありません。

### マルチロケール（2軸）

```
コンテンツ言語 (lang)    → URL構造        → FPCキー
管理画面UI言語 (locale)  → .env / users.locale → ViewCompiler キャッシュディレクトリ
```

既定言語は `/` を占有、他はすべて `/{lang}/`。
言語追加：`core/lang/` に `admin_{code}.php` ＋ `frontend_{code}.php` を置いて `system:init`。コード変更不要。

### 予約公開

記事は3状態のいずれか — `published`（今）・`draft`・`scheduled`（未来の `published_at`）。`published_at`（UTC）が投稿日時の**単一の真実**で、一覧・関連記事・フィード・sitemap・アーカイブはすべてこれでソート・表示します。初公開時に確定し、再編集では変わりません（`updated_at` が編集を追跡）。

発火方式は `.env` の `SCHEDULE_MODE` で選び、**FPC高速パスには一切触れません**：

```
SCHEDULE_MODE=pseudo  (既定) — index.php が cache/next_schedule.php（整数1個）を読み、
                                time() と1回だけ比較。未来/なし → no-op・DBゼロ。
                                到来 → Scheduler::runDue() が記事を昇格し、
                                通常の公開パイプライン（FPCパージ・フィード・sitemap）へ合流。
SCHEDULE_MODE=cron             — OS cron が `php core/cli.php posts:publish-due` を実行。
SCHEDULE_MODE=manual           — 外部モニタが GET /cron を叩く（例：cron-job.org）。
```

予約記事が保存または発火すると、`Scheduler::recompileNext()` が次の発火タイムスタンプを `cache/next_schedule.php` に焼き付け — ホットパスは整数1回比較のままです。

公開枠どおり（毎時ちょうどなど）に公開したいなら、`SCHEDULE_MODE=cron` にして OS の cron で毎分実行してください。疑似 cron は次のページ閲覧で動くので、アクセスの少ない朝は遅れることがあります。

### フィード

```ini
FEED_ENABLED=true
FEED_FORMAT=both     # both (= atom,rss) | all (= atom,rss,json) | atom | rss | json、またはカンマ区切り
```

`json` は JSON Feed 1.1（`/feed.json`）です。各記事は `_hbp` 拡張（`share_text`・`category`・`hashtags`）を持つので、
新着を他所へ投稿する自動化がそのまま文面を使えます。**管理画面 → カテゴリ**で「このカテゴリのフィードを出す」をオンにすると
`/feeds/{lang}/category/{slug}.{atom.xml,rss.xml,json}` も出ます。カテゴリのハッシュタグは、その記事の自動の SNS 用文面に付きます。

---

## ロールと権限

HBP は `core/permissions.php` に定義し `core/Gate.php` で強制する**静的・事前コンパイル RBAC** を備えます — チェック時の**DBクエリはゼロ**（事前コンパイルアーキテクチャと一貫）。**管理画面 → ユーザー**で作成したスタッフアカウントには、ちょうど1つのロールを割り当てます。

### ロール

| ロール | 想定 | 概要 |
|---|---|---|
| **Super User** | サイト所有者 | `.env` のみ。`Gate::can()` は常に `true` を返す — 全権限・無条件。DBには保存しない。 |
| **Administrator** | 信頼された運用者 | サイト全運用：ユーザー・設定・プラグイン・IP制御・メンテ・全コンテンツ。 |
| **Editor** | 編集責任者 | 全コンテンツ（任意の著者）・コメントモデレーション・メディア・カテゴリ/タグ。サイト/ユーザー/プラグイン管理は不可。 |
| **Author** | 通常の執筆者 | **自分の**記事を作成・公開・予約・削除。**自分の**メディアを管理。 |
| **Contributor** | ゲスト / 見習い執筆者 | **自分の下書きのみ**作成・編集。公開は不可 — 投稿は Editor/Admin の承認待ち。 |

### 権限マトリクス

各能力は `Gate::can('post:publish')` で確認する権限キーです。`✅ (own)` は、ユーザーが所有するレコード（`posts.user_id`）に限定されることを示します。

| 権限キー | 意味 | Administrator | Editor | Author | Contributor |
|---|---|:--:|:--:|:--:|:--:|
| `post:create` | 記事/ページの新規作成 | ✅ | ✅ | ✅ | ✅ |
| `post:publish` | 公開または予約（`scheduled` + `published_at` 含む） | ✅ | ✅ | ✅ (own) | ❌ |
| `post:edit_other` | 他人所有の記事を編集 | ✅ | ✅ | ❌ | ❌ |
| `post:delete` | 記事の削除 | ✅ | ✅ | ✅ (own) | ✅ (own drafts) |
| `post:raw_html` | 生HTMLをサニタイザに通す（埋め込み） | ✅ | ❌ | ❌ | ❌ |
| `comment:moderate` | コメントの承認 / スパム化 / 削除 | ✅ | ✅ | ❌ | ❌ |
| `media:manage` | メディアのアップロード / 削除 | ✅ | ✅ | ✅ (own) | ❌ |
| `taxonomy:manage` | カテゴリ＆タグの作成 / 編集 / 削除 | ✅ | ✅ | ❌ | ❌ |
| `nav:manage` | ナビメニュー＆ウィジェットの編集（生 HTML ウィジェットは `post:raw_html` も必要） | ✅ | ❌ | ❌ | ❌ |
| `blocks:manage` | 再利用ブロックと吹き出しの話者の作成・編集・削除 | ✅ | ❌ | ❌ | ❌ |
| `templates:manage` | 記事テンプレートの作成・編集・削除 | ✅ | ✅ | ❌ | ❌ |
| `links:manage` | `/go/` リンクの管理 | ✅ | ❌ | ❌ | ❌ |
| `maintenance:run` | キャッシュ/sitemap/feeds の再構築（管理画面 → メンテナンス） | ✅ | ❌ | ❌ | ❌ |
| `ip:manage` | 管理許可リスト＆公開ブロックリスト（A/B系）の管理 | ✅ | ❌ | ❌ | ❌ |
| `plugin:manage` | プラグインのインストール / 有効化 / 無効化 / 削除 | ✅ | ❌ | ❌ | ❌ |
| `theme:manage` | 公開テーマの切替 / ZIP導入 / 削除 / 再ビルド | ✅ | ❌ | ❌ | ❌ |
| `user:manage` | スタッフアカウントの作成 / 編集 / 削除 | ✅ | ❌ | ❌ | ❌ |
| `site:setting` | グローバルサイト設定の編集 | ✅ | ❌ | ❌ | ❌ |

### 注記

- **単一の真実。** マトリクスが存在する場所は `core/permissions.php` のみ。`Gate::can()` がそれを読みます。DBに対して権限を照会することはありません。
- **所有権。** `✅ (own)` 権限は `posts.user_id`（およびメディアは attachments の所有権）で所有を解決します。Super User のコンテンツは `user_id = NULL`（id `0`）。
- **予約は公開。** 未来の `published_at` の予約（`status='scheduled'`）には `post:publish` が必要で、専用権限はありません。したがって Contributor は予約できません。
- **Contributor のワークフロー。** `post:publish` が無いため Contributor の記事は `draft` のまま。Editor/Administrator がレビューして公開します。
- **生 HTML の許可は記事ごとに記録する。** `post:raw_html` は記事の本文を保存したときに判定し、結果を記事に保存します（`raw_html_allowed`・`content_saved_by`）。本文を変えない保存は記録を引き継ぎ、`posts:recompile` も記録を使います。権限を失っても既存の記事はそのままで、取り消すときは **管理画面 → ユーザー**でロールを変える際に「このユーザーが保存した記事の埋め込みも無効にする」を選ぶか、`posts:recompile --reassess --user=ID` を実行します。
- **予約画面は全員の記事を並べる**ので、**管理画面 → 予約**には `post:edit_other` が必要。
- **ブラウザからのメンテナンス。** **管理画面 → メンテナンス**ページ（SSH不要のキャッシュ再構築）には `maintenance:run` が必要。
- **Super User はロール行ではない。** `.env` で認証され、マトリクスを完全にバイパスします。`users` テーブルには絶対に作成しないこと。

---

## ディレクトリ構成

```
hayabusapress/
├── .env                        # 実行時設定（git管理外）
├── .env.example                # 設定テンプレート
├── tailwind.config.js          # 管理画面CSSビルド用 Tailwind 設定
│
├── deploy/                     # デプロイ補助
│   ├── htaccess.root           # 共有レンタル用ルート .htaccess（方式A）
│   ├── nginx.sample.conf       # Nginx リファレンス設定
│   └── README-shared-hosting.md  # 共有レンタル配置ガイド（方式A/B）
│
├── core/                       # システムカーネル — Web到達不可
│   ├── bootstrap.php           # 環境初期化・危険配置の自己防衛・セッション起動
│   ├── Env.php                 # 独自 .env パーサ（bcrypt安全・parse_ini_file不使用）
│   ├── DB.php                  # PDO シングルトン（MySQL + PostgreSQL）
│   ├── Hash.php                # bcrypt / argon2id 可変コストハッシュ
│   ├── Crypto.php              # APP_KEY ベースの対称暗号（sodium / OpenSSL）
│   ├── Auth.php                # Super User 優先認証 + スロットル + 2FA リプレイガード
│   ├── TwoFactorAuth.php       # ネイティブ TOTP — hash_hmac + pack() のみ
│   ├── Throttle.php            # auth_throttle: 指数バックオフ + ロックアウト
│   ├── Session.php             # マルチバックエンドセッションハンドラ（file/DB/Redis/Memcached）
│   ├── Gate.php                # 静的 RBAC — DBクエリゼロ（Gate::can(); Super User は常に true）
│   ├── Security.php            # CSRF トークン生成 + 検証
│   ├── HtmlSanitizer.php       # DOM 許可リストサニタイザ（ext-dom; ruby/rt/rp + em.class=hbp-bouten 許可）
│   ├── Locale.php              # 言語パックスキャナ + フロント辞書ローダ
│   ├── RouterCompiler.php      # 最小マップルートコンパイラ（O(1)・記事保存では発火しない）
│   ├── ViewCompiler.php        # テンプレート → PHP コンパイラ（MUI焼き込み + アセットインライン）
│   ├── View.php                # オートヒーリング内蔵テンプレートレンダラ
│   ├── AssetCompiler.php       # CSS/JS ミニファイア＆インラインパッカ
│   ├── MarkdownCompiler.php    # Markdown → HTML（保存時・ロール別 raw HTML・ruby/bouten）
│   ├── CacheManager.php        # 精密FPC無効化（記事 + ページネーション派生）
│   ├── AuthorCompiler.php      # 著者シングルトン（authors.cache.php）
│   ├── TranslationCompiler.php # 翻訳グループの hreflang_cache 同期
│   ├── SecurityHeaderCompiler.php  # CSP + HSTS + 補助ヘッダ（事前コンパイル）
│   ├── MenuCompiler.php        # 6ロケーションナビHTMLコンパイラ
│   ├── SidebarCompiler.php     # ウィジェットHTMLコンパイラ（6エリア・言語別）
│   ├── BlockCompiler.php       # 再利用ブロック → blocks.cache.php（FPC 書き込み時に展開）
│   ├── LinkCompiler.php        # /go/{alias} → links.cache.php（DBを引かずに 302）
│   ├── RedirectCompiler.php    # 旧スラッグ → redirects.cache.php（DBを引かずに 301）
│   ├── SpeakerCompiler.php     # :::say の話者 → speakers.cache.php
│   ├── Series.php              # 連載：順序・前後の記事・変更が及ぶページの精密パージ
│   ├── SeriesCompiler.php      # 連載とコレクション → series.cache.php（タイトル・状態・カウンタ）
│   ├── Collection.php          # コレクション：一覧・前後の連載・記事に出すコレクション
│   ├── PostCompiler.php        # 記事ごとに記録した生 HTML の許可での再生成・SNS 用文面
│   ├── ShareText.php           # X の重み付き文字数に収める SNS 用文面
│   ├── PublishSlots.php        # 毎日の公開枠・次の空き枠・週間の予約マス目
│   ├── CommentCompiler.php     # 承認済みコメントキャッシュ + FPC + サイドバー同期
│   ├── SeoCompiler.php         # SEO/解析タグコンパイラ
│   ├── SiteFileCompiler.php    # sitemap.xml（インデックス + 分割）/ robots.txt 生成
│   ├── FeedCompiler.php        # Atom 1.0 / RSS 2.0 / JSON Feed 1.1 を言語別・カテゴリ別に生成
│   ├── Scheduler.php           # 予約公開：runDue + next_schedule.php
│   ├── CategoryCompiler.php    # カテゴリメタデータキャッシュ
│   ├── TagCompiler.php         # タグメタデータキャッシュ
│   ├── PluginManager.php       # プラグインレジストリ + 優先度ソート済みフックマップコンパイラ
│   ├── PluginInstaller.php     # zip-slip 安全 ZIP 展開（+ Ed25519 署名検証）
│   ├── AccessControl.php       # クライアントIP解決（信頼プロキシ対応） + IP許可リスト
│   ├── IpBlocklist.php         # blocked_ips テーブル：POST型スパムIP管理
│   ├── SiteDenylistCompiler.php  # コンパイル済みページ閲覧拒否リスト（チェック時DBゼロ）
│   ├── Schema.php              # M系: SCHEMA_VERSION（コードが期待するスキーマ版）
│   ├── Migrator.php            # スキーマ移行ランナー（db:install / db:migrate / db:status; baseline V001000000）
│   ├── Installer.php           # 組み込みインストーラ（隠蔽型・.env 不在時のみ起動）
│   ├── AdminPostController.php # 記事保存オーケストレータ
│   ├── AdminUserController.php # スタッフ + 2FA 管理
│   ├── permissions.php         # 静的 RBAC マトリクス（18権限 × 4ロール）
│   ├── cli.php                 # CLI エントリポイント
│   │
│   ├── controllers/
│   │   └── CommentController.php   # コメント受付：IpBlocklist → フックパイプライン → 二重ロック → DB
│   ├── commands/
│   │   ├── AssetsRebuild.php
│   │   ├── LangRebuild.php
│   │   └── PluginsRebuild.php
│   ├── database/
│   │   ├── schema.mysql.sql        # フルスキーマ（末尾に baseline V001000000 INSERT）
│   │   ├── schema.pgsql.sql
│   │   └── migrations/             # 公開後の差分のみ（V<major><minor><patch>__*.{driver}.sql）
│   ├── lang/
│   │   ├── admin_ja.php            # 管理画面UI — 日本語
│   │   ├── admin_en.php            # 管理画面UI — 英語
│   │   ├── frontend_ja.php         # 公開テーマUI — 日本語
│   │   └── frontend_en.php         # 公開テーマUI — 英語
│   ├── admin_views/                # 管理画面テンプレート（Tailwind + Lucide インラインSVG）
│   │   ├── admin.src.css           # Tailwind ソース（ビルド → public/admin/assets/admin.css）
│   │   ├── login.tpl.php
│   │   ├── two_factor.tpl.php
│   │   ├── index.tpl.php           # 記事一覧
│   │   ├── edit.tpl.php            # 記事/固定ページエディタ
│   │   ├── profile.tpl.php         # プロフィール + 2FAセットアップ + ロケール選択
│   │   ├── users.tpl.php
│   │   ├── comments.tpl.php
│   │   ├── menu.tpl.php
│   │   ├── sidebar.tpl.php
│   │   ├── blocks.tpl.php
│   │   ├── links.tpl.php
│   │   ├── schedule.tpl.php        # 日付 × 公開枠
│   │   ├── templates.tpl.php       # 記事テンプレート
│   │   ├── speakers.tpl.php        # 吹き出しの話者
│   │   ├── series.tpl.php          # 連載：設定・順序と章・コレクション
│   │   ├── collections.tpl.php     # コレクション：設定・連載の順序
│   │   ├── categories.tpl.php
│   │   ├── tags.tpl.php
│   │   ├── plugins.tpl.php
│   │   ├── seo.tpl.php
│   │   └── badwords.tpl.php
│
├── themes/
│   └── default/                    # 公開テーマ（手書きCSS・フレームワークなし）
│       ├── header.tpl.php          # hreflangタグ出力 + 言語スイッチャー
│       ├── footer.tpl.php
│       ├── index.tpl.php           # トップ / 一覧ページ
│       ├── post.tpl.php            # 記事詳細（著者サイドバー・関連記事）
│       ├── page.tpl.php            # 固定ページ
│       ├── category.tpl.php
│       ├── tag.tpl.php
│       ├── archive.tpl.php
│       ├── search.tpl.php
│       ├── series.tpl.php          # 連載の目次（任意。無いテーマは同梱テーマのものを使う）
│       ├── series_nav.tpl.php      # 連載名／前へ・目次・次へ。post.tpl.php から読み込む
│       ├── collection.tpl.php      # コレクションのページ（任意。無いテーマは同梱テーマのものを使う）
│       ├── collection_nav.tpl.php  # コレクション／前の連載・次の連載。series.tpl.php から読み込む
│       ├── 404.tpl.php
│       └── assets/
│           ├── style.css           # {# inline_css 'style.css' #} → FPCに焼き込み
│           ├── app.js              # {# inline_js 'app.js' #}  → FPCに焼き込み
│           └── theme-init.js       # {# inline_js 'theme-init.js' #}（<head>・配色の復元）
│
├── plugins/                        # プラグインディレクトリ（Web到達不可）
│   ├── hbp-helloworld/             # 同梱：最小ルートプラグインのチュートリアル
│   ├── hbp-contact/                # 同梱：問い合わせフォーム（管理画面の受信箱・メールは任意）
│   ├── hbp-antispam/               # 同梱：ハニーポット + DNS-BL + 外部API（3層）
│   ├── hbp-badwords/               # 同梱：コメント禁止語フィルタ
│   ├── sample-related-posts/       # 同梱：関連記事の実装サンプル
│   └── DEVELOPER.md                # プラグインAPIガイド：3つの鉄則・フックプロトコル・マニフェスト仕様
│
├── storage/                        # 非公開領域 — Webサーバー設定で全拒否
│   ├── upload/                     # 下書きメディア（Web到達不可）
│   ├── logs/                       # spam.log, csp.log, plugin-audit.log
│   ├── comments/                   # {post_id}.cache.php — コンパイル済み承認コメント
│   └── cache/
│       ├── routes.cache.php
│       ├── plugins.cache.php
│       ├── hooks.cache.php
│       ├── menus.cache.php
│       ├── categories.cache.php
│       ├── tags.cache.php
│       ├── authors.cache.php       # 著者シングルトン
│       ├── security_headers.cache.php
│       ├── site_denylist.cache.php
│       ├── seo_head.cache.php
│       ├── seo_global.cache.php
│       ├── two_factor_global.cache.php
│       ├── next_schedule.php       # 次回予約発火時刻（整数1個）
│       ├── sidebar_{location}_{lang}.cache.php
│       ├── widget_archive_{lang}.cache.php
│       ├── widget_comments_{lang}.cache.php
│       ├── blocks.cache.php        # 再利用ブロック
│       ├── links.cache.php         # /go/ の別名表
│       ├── redirects.cache.php     # 旧スラッグ → 現在の URL（301）
│       ├── speakers.cache.php      # :::say の話者
│       ├── plugin_snippets.cache.php
│       ├── pages/                  # FPC: {lang}_{type}_{slug}.html（+ _p{n} 派生）
│       │   └── .locks/             # スタンピードロックファイル
│       └── views/                  # MUI焼き込み済みビューキャッシュ
│           ├── admin/{locale}/{md5}.cache.php
│           └── frontend/{locale}/{md5}.cache.php
│
└── public/                         # Webサーバーのドキュメントルート
    ├── index.php                   # フロントエンドエントリポイント（HBP_BASE_PATH 対応）
    ├── sitemap.xml                 # サイトマップインデックス（小規模なら単一ファイル）
    ├── sitemaps/                   # 分割サブサイトマップ（posts-1.xml, pages.xml, …）
    ├── robots.txt
    ├── feed.atom.xml · feed.rss.xml · feed.json   # 既定言語のフィード（他言語は {lang}/ 以下）
    ├── feeds/{lang}/category/      # フィードを有効にしたカテゴリのフィード
    ├── .htaccess                   # Apache リライト規則（クリーンURL）
    ├── comment_post.php
    ├── assets/
    │   ├── site/avatars/           # 著者アバター（常時公開）。統一アップロードAPIで {ab}/{cd}/ シャード化＋EXIF除去。スーパーユーザーのアバターもここ — SUPER_USER_AVATAR はファイル名のみ指定
    │   ├── site/avatar-default.svg # 同梱コメント者アバターのシルエット（fill="currentColor"）。外部Gravatar不使用
    │   ├── articles/               # 公開済み記事メディア（公開時に storage から移動）
    │   └── theme/                  # 外部CSS（CSS_DELIVERY=external モード）
    └── admin/
        ├── index.php               # 管理画面エントリポイント（HBP_BASE_PATH 対応）
        └── assets/                 # 管理画面静的アセット（Tailwind ローカルビルド）
            └── admin.css           # ビルド: ./tailwindcss -i core/admin_views/admin.src.css -o ...
```

---

## データベーススキーマ

### スキーマバージョニング & マイグレーション（M系）

HBP はスキーマ状態を `schema_migrations` テーブルで追跡し、システムが常に**あるDBが正確にどのスキーマ版にいるか** — したがって（あれば）何をまだ適用すべきか — を把握できるようにします。単一の真実は、3つの仕組みで確立されます。

#### バージョン識別子の形式

バージョンは `V` ＋ ゼロ詰めの **major(3)·minor(3)·patch(3)** = 固定幅10文字の文字列で、辞書順がそのまま意味的バージョン順になります：

| セマンティックバージョン | 移行ID |
|---|---|
| 1.0.0 | `V001000000` |
| 1.2.5 | `V001002005` |
| 2.0.0 | `V002000000` |

#### baseline：フルスキーマ・下限は 1.0.0 固定

フルスキーマファイル（`schema.mysql.sql` / `schema.pgsql.sql`）は常に**最新の**スキーマを表します。差分マイグレーションの内容もすべて畳み込んであります。下限は最初のリリースである **`V001000000`（version 1.0.0）固定**です。各フルスキーマファイルの末尾には、下限と**そのファイルが既に含む差分すべて**を記録する **baseline INSERT** が入っています：

```sql
-- schema.{driver}.sql の末尾
INSERT ... INTO schema_migrations (version, name, checksum, applied_at)
  VALUES ('V001000000', 'baseline: full schema (HBP 1.0.0)', 'BASELINE', <now>),
         ('V001003000', 'widgets_layouts_links',             'BASELINE', <now>),
         ('V001004000', 'seo_feeds_templates',               'BASELINE', <now>),
         ('V001005000', 'series',                            'BASELINE', <now>),
         ('V001007000', 'collections',                       'BASELINE', <now>);
```

- `checksum = 'BASELINE'` は「この行は差分マイグレーションではなくフルスキーマ由来」を示す番兵値 — checksum 検証は `BASELINE` 行をスキップします。
- `db:install` はこの INSERT を**含めて**フルスキーマを適用するため、新規DBは即座に現行版（`V001007000`）= 完全に最新と報告します。`db:migrate` は正しく**未適用なし**を返します（既存カラムを再 `ADD` しようとして事故ることがない）。

#### 3つの保証

| 仕組み | 役割 |
|---|---|
| 各フルスキーマの **baseline INSERT** | 新規DBが自身の版（下限 `V001000000` と畳み込み済みの差分すべて）をスキーマと原子的に記録 — 「不明な版」の隙間が生じない。 |
| **`SCHEMA_VERSION` 定数**（`core/Schema.php`） | *コード*が期待する版。起動時/CLI で最新適用行と比較し、不一致（コード vs DB ドリフト）を警告。 |
| **`db:status` レポート** | DBの版・コードが期待する版・ドライバ・未適用マイグレーション（実行すべきコマンド付き）を表示 — 「どこまで移行すればよいか」が一目で分かる。 |

<a id="diff-migrations"></a>
#### 差分マイグレーション

スキーマ変更を伴うリリースでは、差分ファイルを `migrations/` 配下に **`V<major><minor><patch>__description.<driver>.sql`**（例：`V001003000__widgets_layouts_links.mysql.sql`）の名前で追加し、`V…` の昇順・前進専用で適用します。`db:migrate` は `schema_migrations` に無い `V…` を適用し、各々をファイルの実 SHA-256 で記録します（後の改竄を検知可能）。固定 `V001000000` baseline は下限として据え置かれます。

フルスキーマは常に最新版を表し、各差分を `BASELINE` 行として記録するので、新規インストールで差分が再適用されることはありません。

| 版 | マイグレーション | 内容 |
|---|---|---|
| 1.3.0 | `V001003000__widgets_layouts_links` | `sidebar_widgets.title` / `settings`、`posts.layout` / `show_toc` / `is_sponsored`、新テーブル `blocks` と `links` |
| 1.4.0 | `V001004000__seo_feeds_templates` | `posts.meta_description_auto` / `share_text` / `share_text_auto` / `raw_html_allowed` / `content_saved_by`、`categories.hashtags` / `feed_enabled`、新テーブル `post_templates` · `slug_redirects` · `speakers`。適用後に `posts:recompile --reassess` を1回 |
| 1.5.0 | `V001005000__series` | 新テーブル `series`、`posts.series_id` / `series_order` / `series_part`（`idx_posts_series`）/ `char_count` / `reading_minutes`。適用後に `posts:recompile` を1回 |
| 1.7.0 | `V001007000__collections` | 新テーブル `collections`、`series.collection_id` / `collection_order` |

> これは HBP の憲法の範囲内に収まります：純PHP + PDO、生SQL、外部ツールゼロ（Flyway/Liquibase なし）。新規インストールの正規経路は常にフルスキーマファイルです。

### テーブル一覧

| # | テーブル | 用途 |
|---|---|---|
| 1 | `users` | スタッフアカウント（Super User は `.env` のみ） |
| 2 | `categories` | カテゴリ（`type` = post \| page、`lang` カラム、SNS 用文面の `hashtags`、カテゴリ別フィードの `feed_enabled`） |
| 3 | `tags` | タグ（`type` = post \| page、`lang` カラム） |
| 4 | `posts` | 全コンテンツ — 記事と固定ページを `type` で統合 |
| 5 | `post_tags` | タグ↔記事 中間テーブル |
| 6 | `attachments` | メディアファイル（ハッシュ化ファイル名）。**公開/非公開の移動と `media:gc` の正** |
| 7 | `sessions` | DBセッション保存 |
| 8 | `comments` | 承認ワークフロー付きコメント（`author_email` は NULL 許容＝メールは任意） |
| 9 | `navigation_menus` | 6ロケーションのナビゲーション項目 |
| 10 | `sidebar_widgets` | ウィジェット構成：エリア・並び順・任意の `title`・種類ごとの `settings`（JSON） |
| 11 | `auth_throttle` | ログイン / 2FA レート制限 |
| 12 | `blocked_ips` | POST型スパムIPブロックリスト |
| 13 | `schema_migrations` | checksum 検証付きマイグレーション追跡 |
| 14 | `blocks` | 再利用ブロック（`slug` ＋ `lang` で一意・本文は Markdown） |
| 15 | `links` | リンク管理（`alias` で一意 → `target_url`） |
| 16 | `post_templates` | 新しい記事のひな形（記事へ写すだけで、つながりは持たない） |
| 17 | `slug_redirects` | 公開済み記事の旧スラッグ → `post_id`。301 で返す |
| 18 | `speakers` | `:::say` 吹き出しの話者（`slug` で一意・名前・画像・左右） |
| 19 | `series` | 連載（`lang` + `slug` で一意・説明・状態・表紙・`feed_enabled`・`post_count` / `char_count` のカウンタ・`collection_id` / `collection_order`） |
| 20 | `collections` | 連載のコレクション（`lang` + `slug` で一意・説明・表紙。状態とカウンタは持たない） |

### `posts` テーブルの主要カラム

| カラム | 用途 |
|---|---|
| `type` | `post` または `page` |
| `lang` | コンテンツ言語コード（`ja`、`en`、…） |
| `status` | `published` / `draft` / `scheduled` |
| `published_at` | 投稿日時 — 単一の真実（UTC）。公開時 `NOW()`、予約時は未来時刻、下書きは `NULL`。全ソート/表示を駆動 |
| `content_html` | 保存時に Markdown からコンパイルされたサニタイズ済み HTML |
| `tags_cache` | JSON — レンダ時の `post_tags` JOIN を不要にする |
| `trans_group` | 翻訳兄弟を連結する UUID |
| `hreflang_cache` | 兄弟URLの JSON、保存時に焼き付け |
| `featured_image` | アイキャッチ相対パス。`NULL` ならフォールバック（本文先頭画像 → サイトロゴ）を**保存時に解決**。`og:image` を駆動 |
| `featured_image_alt` | アイキャッチ代替テキスト（a11y/SEO） |
| `layout` | テーマのレイアウトID（`NULL` ＝テーマの既定。未知のIDも既定に戻る） |
| `show_toc` | 保存時に目次を入れる |
| `is_sponsored` | 広告・PR 表記を出し、外部リンクを `rel="sponsored"` にする |
| `meta_description_auto` | 保存時に本文から作る抜粋。`meta_description` が空のときに使う |
| `share_text` / `share_text_auto` | 手入力の SNS 用文面 / 保存時に作る SNS 用文面（JSON Feed の `_hbp.share_text`） |
| `raw_html_allowed` / `content_saved_by` | 最後に本文を保存した人が `post:raw_html` を持っていたか、それが誰か（`0` は Super User）。再生成はロールではなくこれを使う |
| `series_id` / `series_order` / `series_part` | 所属する連載・連載内の位置（10 刻み）・章見出し。連載を削除すると `series_id` は `NULL` に戻る |
| `char_count` / `reading_minutes` | 描画後の本文の文字数と読了時間。保存時に計算する |
| `user_id` | `NULL` = Super User。`ON DELETE RESTRICT` — スタッフ削除前に再割り当てが必要 |

> インデックス `idx_posts_schedule (status, published_at)` が `WHERE status='scheduled' AND published_at <= NOW()` の検索を駆動。全一覧インデックスは `published_at DESC` でソート。

---

## セキュリティ

| 脅威 | 防御 |
|---|---|
| SQLインジェクション | パラメータ化 PDO クエリ（ORMなし・文字列補間なし） |
| 蓄積型XSS | 保存時の DOM 許可リストサニタイザ（`ext-dom`）＋ テンプレートの `{{ }}` 自動エスケープ。ルビ/傍点記法は属性値を許可リスト化したうえで `<ruby>`/`<em class=hbp-bouten>` にコンパイル |
| CSRF | **すべて**の管理 POST フォームに `Security::csrfField()` — ログイン・2FA 画面も含む（ソフト検証：トークン不一致はハード403ではなくフォーム再描画）＋ `SameSite=Lax` Cookie |
| 入力バリデーション | 全管理保存パスにスキーマ制約由来のサーバー側検証：列挙値の許可リスト（`type`・`status`・`role`・メニュー/サイドバーのロケーション・ウィジェットキー）、`VARCHAR(n)` の長さ上限、`NOT NULL` 必須項目、`UNIQUE` 衝突を 500 にせず捕捉。メニュー/SNS の URL は `http(s)`/相対のみ許可（`javascript:` 排除）、メールは形式検証 |
| ログイン総当たり | `auth_throttle`：15分以内にアカウントで5回、IP で30回失敗するとロックし、指数バックオフ（最長1時間）。UIにロックアウトのカウントダウンを表示。パスワードの再確認も同じ回数に数える |
| 管理画面のセッションの奪取 | プラグイン・テーマのインストール・更新・前の版に戻すと、画面からのデータベースのアップグレードには、`.env` で期限付きで開く鍵（既定は閉じている。後述）**と**パスワード（2FA を使っていれば認証コードも）の再確認が要る。プラグイン・テーマの削除にはパスワードの再確認が要る。確認は10分間有効 |
| ファイルの改ざん | 改ざん検知：プラグインのファイルを最後に承認したときの状態と、本体のファイルを `core/release.files.php` と比べ、`core/`・`public/`・`themes/default/` にあるリリースに無い `.php` も拾う。管理画面へのログイン時と再構築のたびに確認し、全ページに表示して Super User に1回メールする。気づくための仕組みで、ファイルを書き換えられる人は記録も書き換えられる |
| 2FA リプレイ | `users.tfa_last_step` が同一 time-step の再利用を防止（RFC 6238） |
| 2FA 総当たり | 5回失敗で仮認証セッションを破棄 |
| セッション固定化 | ログイン成功ごとに `session_regenerate_id(true)` |
| タイミング攻撃 | ユーザー不在時はダミーハッシュ検証で応答時間を一定化 |
| パストラバーサル（メディア） | 全アップロードに `basename()` ＋ 拡張子許可リスト |
| パストラバーサル（プラグインZIP） | `PluginInstaller` が全エントリを検証 — `../`・絶対パス・シンボリックリンク・zip爆弾を拒否。プラグインとテーマのフォルダの複写・移動・削除は、シンボリックリンクを決してたどらない |
| コメントスパム | ハニーポット項目 ＋ `before_comment_create` フックパイプライン ＋ IPブロックリスト |
| CSPバイパス | 事前コンパイルのハッシュベース CSP；`report-only` → `enforce` の段階的ロールアウト |
| 管理画面の発見 | `.env` の `ADMIN_PATH` でログインURLを秘匿 — 任意の値が有効（フロントコントローラルーティング）。物理ディレクトリ名は裏口として露出しない |
| 管理アクセス（任意） | `ADMIN_IP_ALLOWLIST` ＋ `REQUIRE_ADMIN_2FA` |
| 下書きメディア漏洩 | `storage/upload/` — Webサーバーが全拒否、PHP仲介配信のみ。アップロードも同じ隔離 ＋ `media:manage` ゲートに従う。**非公開化でメディアを `storage/upload/` へ逆移動**し、非公開記事のメディアが Web到達不可になる |
| `.env` 漏洩（共有レンタル） | 方式B（本体を公開ルート外）/ 方式A（`.htaccess`）＋ bootstrap 自己防衛 ＋ インストーラ自己診断 |
| XML-RPC 攻撃 | ファイルが存在しない — 一行も書いていない |
| 権限昇格 | 静的 RBAC（`Gate::can()`・`permissions.php`） — 18権限 × 4ロール；所有権スコープのチェック；Super User は `.env` のみ |
| Super User の DB 露出 | Super User は `.env` のみ；DB侵害でルート認証情報は得られない |

### コードを変える管理画面の操作

プラグインとテーマのインストール・更新・削除と、データベースのアップグレードは、SSH と CLI で行うのが推奨です。管理画面からのこれらの操作は**既定で無効**です。
許可するには、`.env` に「その日時まで許可する」日時を `APP_TIMEZONE` で書きます。

```ini
ALLOW_PLUGIN_INSTALL="2026-11-01 12:00"   # プラグインの ZIP アップロード・適用・前の版に戻す
ALLOW_THEME_INSTALL="2026-11-01 12:00"    # テーマの ZIP アップロード・適用・前の版に戻す
WEB_UPGRADE_UNTIL="2026-11-01 12:00"      # データベースのアップグレード（メンテナンス → アップグレード）
```

その時刻になると自動で閉じます。24時間より先の日時や読めない値は無視します（理由を管理画面に表示）。`ALLOW_PLUGIN_INSTALL=true` / `ALLOW_THEME_INSTALL=true`
もインストールの2つの鍵を開けますが、閉じることがないので管理画面が警告します。`WEB_UPGRADE_UNTIL` は日時だけを受け付けます。
鍵を開けられるのは `.env` を書き換えられる人（FTP か SSH）だけなので、管理画面のセッションを奪っただけでは開けられません。開いている鍵は管理画面の全ページに表示します。

管理画面の外で変わったファイルは、管理画面の全ページのバナーと、そこからリンクする**変更されたファイル**の画面、`system:verify` に出ます。

```ini
PLUGIN_MODIFIED_ACTION=warn   # warn（既定）: 知らせるだけ / disable: 確認済みにするまでそのプラグインを止める
INTEGRITY_MAIL=true           # 新しい所見ごとに Super User へ1回メールする
```

変わったプラグインのファイルが PHP として読めない場合は、設定にかかわらずそのプラグインを止めます。確認済みにすると、その時点のファイルを記録します。

### コンテンツセキュリティポリシー（CSP）

HBP は FPC 互換の**事前コンパイル・ハッシュベース CSP**（リクエストごとの nonce 生成なし）を使います。

```ini
# .env — 段階的ロールアウトを推奨
CSP_MODE=report-only   # ステップ1: /csp-report → storage/logs/csp.log で違反を監視
CSP_MODE=enforce       # ステップ2: ログがクリーンになってから
```

テーマ CSS/JS 変更後：

```bash
php core/cli.php assets:rebuild   # SHA-256 ハッシュを再計算 ＋ FPC をパージ
```

外部ホストの許可は明示的に追加する方式で、カンマ区切りで並べます（書式の誤った項目はエラーログに警告を出して無視します）。

```ini
CSP_IMG_HOSTS="pics.example.com,*.cdn.example.net"   # img-src（提携先のバナーなど）
CSP_SCRIPT_HOSTS=""                                  # <script src> 用の script-src。必要なときだけ
EMBED_HOSTS="www.youtube-nocookie.com,player.vimeo.com"  # frame-src
```

プラグインの静的断片と生 HTML ウィジェットに含まれるインラインの `<script>` / `<style>` は、コンパイル時に自動でハッシュへ加わります。手で列挙する必要はありません。**`style="…"` 属性はハッシュの対象にならず、`enforce` ではブロックされる**ので、テーマや断片ではクラスを使ってください。

### 管理画面CSS（本番）

本番では、厳格な `style-src 'self'` CSP のために Tailwind をローカルビルドします：

```bash
./tailwindcss -i core/admin_views/admin.src.css -o public/admin/assets/admin.css --minify
```

このファイルが無い場合、管理画面は Tailwind Play CDN（開発用のみ）にフォールバックします。

---

## プラグイン開発

### マニフェスト（`manifest.json`）

```json
{
  "id": "my-plugin",
  "name": "My Plugin",
  "version": "1.0.0",
  "author": "Your Name",
  "description": "Does something useful.",
  "license": "AGPL-3.0-or-later",
  "status": "enabled",
  "hooks": {
    "before_comment_create": {
      "file": "plugins/my-plugin/plugin.php",
      "class": "MyPlugin",
      "method": "checkComment",
      "priority": 10
    }
  }
}
```

フック・ルート・`template_route` の `file` は、そのプラグインのディレクトリ内にある `.php` ファイルに限ります。それ以外のパスは `plugins:rebuild` のときに読み飛ばします（PHP のエラーログに警告を出します）。

### インストールと更新

プラグインのインストールと更新は3段階です。入口は ZIP のアップロード（**管理画面 → プラグイン管理**）と、FTP か SSH で `plugins/_incoming/{id}/` に置いたフォルダの2つです。

1. **取り込み** — パッケージを検査し（エントリ・拡張子・サイズ・署名）、`storage/` に複写します。この時点では何も動きません。
2. **確認** — 何が変わるかを出します。版・作者・署名・フックとルートの増減・ファイルの差分・PHP の構文エラー、それにコードがしていること
   （コマンドの実行・実行時に決まる読み込み・通信・ファイルの書き込みなど）で、インストール済みの版から増えたものを先頭に出します。
   スキャナは確認のための手がかりで、マルウェアの検査ではなく、何も止めません。
3. **適用** — インストール済みの版を `storage/plugins/backup/` へ移し、新しい版を置きます。有効なプラグインなら、インストール用の SQL を
   もう一度実行します。それか再構築が失敗したら、前の版に戻します。**戻す: vN** で退避した版と入れ替えられ、途中で打ち切られた操作
   （タイムアウト・ブラウザを閉じた）は**修復する**（`plugins:repair`）で完了させるか取り消します。

フォルダ名と `id` が違う、`id` が `hbp-` で始まる（本体と一緒に更新する同梱プラグインの予約）、ファイルが PHP として読めない、のいずれかなら拒否します。
作者が違う・署名鍵が違う・版が新しくない、のいずれかは確認画面での明示の同意が要ります。CLI では `php core/cli.php plugins:apply {id}`。
ファイルを `plugins/{id}/` に直接複写することもできますが、確認を通りません。有効なプラグインなら、次の確認で「管理画面の外で変わった」と出ます。

ZIP でアップロードしたテーマも、同じ取り込み → 確認 → 適用を通り、前の版を**戻す: vN**（`themes:rollback`）のために残し、修復（`themes:repair`）できます。
`default` は予約です。

### 静的な HTML 断片（snippets）

プラグインは、全公開ページの `<head>` 内と `<body>` 末尾に固定の HTML を足せます。

```json
"snippets": {
  "head": "snippets/head.html",
  "body_end": "snippets/body_end.html"
}
```

ファイルは `plugins:rebuild` のときに1回だけ読み（1ファイル 64 KiB まで・プラグインのディレクトリ内に限る）、ページキャッシュへ焼き込みます。リクエストごとに PHP は走りません。断片内のインラインの `<script>` / `<style>` は CSP のハッシュに自動で加わります。

テーマは、断片の出力位置とウィジェットエリアを自分で出力する必要があります。

```php
<?php echo PluginManager::snippet('head'); ?>        <!-- </head> の直前 -->
<?php echo PluginManager::snippet('body_end'); ?>    <!-- </body> の直前 -->
{{{ SidebarCompiler::areaFor('content_before', $lang ?? '', $layout ?? null) }}}
```

連載も同じです。`series.tpl.php` を持たないテーマには同梱テーマの目次が使われます（外枠はそのテーマの header / footer、CSS もそのテーマのもの。`hbp-series-*` の class にスタイルを当ててください）。一方、記事ページの前後リンクは、テーマの `post.tpl.php` が出力したときだけ表示されます。`{% include 'series_nav' %}` を書くか、`$post['series']`（`title`・`url`・`status`・`part`・`prev` / `next` ＝ `{title, url}` または null）から自前で組んでください。

コレクションも同じ形です。`collection.tpl.php` は任意で（class は `hbp-collection-*`）、自前の `series.tpl.php` を持つテーマは `{% include 'collection_nav' %}` か `$collectionNav`（`title`・`url`・`prev` / `next`）でコレクションと前後の連載を出力します。記事では `$post['series']['collection']` が `{title, url}` または null です。

### 3つの鉄則

1. **実行時I/Oスキャン禁止** — `glob()` / `scandir()` をリクエストごとに走らせない。発見はすべてコンパイル時（`plugins:rebuild`）。
2. **設定のためのDBクエリ禁止** — `.env` または静的キャッシュのみから読む。
3. **グローバル状態・コアパッチ禁止** — 自分のプラグインディレクトリと宣言したURI空間の中だけで動作する。

### フックプロトコル（`&$context` 参照渡し）

```php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);

class MyPlugin
{
    // コアは参照を渡す — プラグインは横取り（interceptor）もフィルタもできる
    public static function checkComment(array &$context): void
    {
        $ip = $context['ip_address'];
        if (isSpam($ip)) {
            http_response_code(403);
            exit;  // Interceptor: DB に触れる前に中断
        }
        // Filter: コンテキストを書き換えて次のフックへ渡す
        $context['post_data']['content'] = censor($context['post_data']['content']);
    }
}
```

### 利用可能なフック

| フック | 発火タイミング |
|---|---|
| `before_comment_create` | コメントコントローラ、DB INSERT 前 |
| `before_contact_send` | 問い合わせフォームプラグイン、`mb_send_mail()` 前 |
| `post_saved` | 記事・固定ページの保存の最後、全キャッシュの再生成後（通知のみ。保存は取り消せない） |
| `content_render` | 記事・固定ページの本文を描画するとき — 保存・編集画面のプレビュー・`posts:recompile` — Markdown を HTML にした後・サニタイザの前（フィルター） |

例外を投げたリスナは読み飛ばして記録し（**管理画面 → プラグイン管理**に出る）、処理は続きます。HayabusaPress が発火しないイベントへのフックは、`plugins:rebuild` のときに警告になります。

`content_render` は `html`（書き換える）・`markdown`・`post_id`（保存前のプレビューでは null）・`type`・`lang`・`raw_html_allowed` を受け取ります。
足したものは記事自身の信頼度でサニタイズされるので、スクリプトを許されていない記事にスクリプトを足すことはできません。同じ本文なら同じ HTML を
返すこと（時刻・乱数・通信・データベースへの書き込みなし、`exit` なし）。プレビューと `posts:recompile` が何度も呼ぶためです。結果は記事と一緒に
保存されるので、このプラグインを有効・無効にしても、既存の記事に反映されるのは `posts:recompile`（または**メンテナンス → アップグレード → 記事の再生成**）の後です。

### 同梱プラグイン

| プラグイン | ライセンス | 説明 |
|---|---|---|
| `hbp-helloworld` | AGPL-3.0-or-later | 最小ルートプラグイン — 3分チュートリアル兼スキャフォールド。`content_render` フィルターの参照実装も兼ねる（`[[hello]]` だけの行を挨拶にする） |
| `hbp-contact` | AGPL-3.0-or-later | 問い合わせフォーム：受け付けた内容を受信箱（管理画面 → お問い合わせ）に保存し、対応メモと状態で記録する。`CONTACT_MAIL_TO`（既定は Super User）へメールでも送る（`none` で送らない） |
| `hbp-antispam` | AGPL-3.0-or-later | 3層防御：ハニーポット → DNS-BL（UDP・タイムアウト制御・fail-open）→ 外部API |
| `hbp-badwords` | AGPL-3.0-or-later | `before_comment_create` と `before_contact_send` にフックする禁止語フィルタ |
| `sample-related-posts` | AGPL-3.0-or-later | 関連記事の実装サンプル（FPCフック統合のデモ） |

プラグインのインストール・切り替え後：

```bash
php core/cli.php plugins:rebuild
```

---

## テンプレート構文

HBP は独自の軽量テンプレート構文をプレーンPHPにコンパイルします — 外部エンジンなし。

| 構文 | コンパイル結果 |
|---|---|
| `{{ $var }}` | `htmlspecialchars($var, ENT_QUOTES, 'UTF-8')` |
| `{{{ $var }}}` | `echo $var`（生HTML出力） |
| `{@ key @}` | 言語文字列をコンパイル時に焼き込み — 実行時ルックアップゼロ |
| `{% if $cond %}` … `{% endif %}` | `if / endif` |
| `{% foreach $arr as $v %}` … `{% endforeach %}` | `foreach / endforeach` |
| `{% include 'name' %}` | `View::render('name', get_defined_vars())` |
| `{# inline_css 'file.css' #}` | `<style>` ＋ ミニファイ済みCSS |
| `{# inline_js 'file.js' #}` | `<script>` ＋ ミニファイ済みJS |

### Markdown の拡張記法（保存時に解決）

| 1行で書く | 結果 |
|---|---|
| `{{ block:slug }}` | 再利用ブロック。ページキャッシュを書くときに展開 |
| `[[button:ラベル\|URL\|補足]]` | ボタン（補足は上に小さく表示） |
| `{{ card:slug }}` | 同じ言語の公開記事へのカード（焼き込み。見つからないスラッグは編集画面で知らせる） |
| `:::quote 出典\|URL` 〜 `:::` | `<blockquote cite>` と出典の `<figcaption>` を持つ `<figure>` |
| `:::box note\|summary\|warning\|conclusion 見出し` 〜 `:::` | 見出し付きの囲み枠（それ以外の種類は `note`） |
| `:::say 話者 [left\|right]` 〜 `:::` | **管理画面 → 話者**で登録した話者の吹き出し |

囲みは入れ子にできません（最初の `:::` 行で閉じます）。どれも編集画面のツールバーから挿入できます。

`{@ key @}` の MUI システムは、`ViewCompiler::compile()` 時に言語文字列をコンパイル済みPHPキャッシュへ直接焼き込みます。レンダ時にはテンプレートは既に翻訳済み — 配列ルックアップも関数呼び出しもありません。

---

## フリガナ（ルビ）& 傍点

日本語の小説や散文向けに、HBP は日本の小説投稿サイト（カクヨム・小説家になろう）で普及した記法を使って**ルビ（フリガナ）**と**傍点（圏点）**をサポートします。記法は `MarkdownCompiler::compile()` 内で**保存時に1回だけ HTML へコンパイル**され `posts.content_html` に焼き付けられます — FPC高速パスでの**実行時コストはゼロ**。記事・固定ページの**両方**に適用されます（エディタは統合されており、`type` は post か page かを選ぶだけで本文パイプラインは同一）。

### 入力記法

| 目的 | 記法 | 備考 |
|---|---|---|
| ルビ（明示ベース） | `｜漢字《かんじ》` | `｜`（全角）または `\|`（半角）がベース文字の開始を示す |
| ルビ（自動ベース） | `漢字《かんじ》` | `｜` を省くと、直前の漢字連続をベースに採る（なろう互換） |
| 傍点（圏点） | `《《文字》》` | 二重山括弧で囲んだ文字の上に傍点を付ける |
| リテラルの `《` | `\《` | バックスラッシュエスケープでリテラルの括弧を出力 |

**解析順（重要）：** まずコードスパン/ブロックを除外 → `《《 》》`（傍点）→ `《 》`（ルビ）。傍点をルビより先に照合するため、二重括弧形がルビと誤読されることはありません。フェンス付きコード/インラインコード内の記法は無加工のまま。

### コンパイル結果のHTML

```html
<!-- ｜漢字《かんじ》 -->
<ruby>漢字<rp>(</rp><rt>かんじ</rt><rp>)</rp></ruby>

<!-- 《《文字》》 -->
<em class="hbp-bouten">文字</em>
```

- `<rp>` の括弧は、ルビ非対応リーダーでの優雅なフォールバックを提供します。
- 傍点は**インライン `style` ではなくクラス**を使います — インライン `style` はサニタイザ（蓄積型XSS防御）で除去され、CSP とも衝突するためです。見た目はテーマCSSが供給します。

### サニタイザ許可リスト（必須）

`HtmlSanitizer` は生成された記法を許可する必要があります。さもないと除去されます：

- 許可タグ：`ruby`、`rt`、`rp`（テキストのみ、属性なし）
- `em` は `class` 属性を持てますが、**値は許可リスト化**（`hbp-bouten` のみ）— 任意のクラス値は拒否され、クラスベースの注入経路を塞ぎます。

この「タグは許可、属性は厳格に制限」の規則が、この機能を XSS 防御と両立させます。結果は `content_html` に凍結されるため、規則変更後は `posts:recompile` で記法を再適用します。

### テーマCSS

```css
.hbp-bouten {
  font-style: normal;                 /* italic にしない */
  text-emphasis: filled sesame;       /* ゴマ点。丸点は 'filled dot' */
  -webkit-text-emphasis: filled sesame;
  text-emphasis-position: over right; /* 縦書きテーマは 'right' でも可 */
}
rt { font-size: 0.5em; }              /* ルビ文字サイズ・テーマで調整可 */
```

### エディタ & プレビュー（記事・固定ページ）

- **新規作成・編集画面**（`type = post | page` 共通の統合エディタ）には、選択範囲を囲む **ルビ** と **傍点** ボタン（`｜sel《》` / `《《sel》》`）と短いインラインヘルプを備えたツールバーが付きます。
- **ライブプレビュー**は**同じ** `MarkdownCompiler::compile()`（プレビューエンドポイント経由）を走らせるので、表示が保存後の出力と完全一致します — クライアント側の別のルビパーサがズレることはありません。プレビューペインはテーマの `.hbp-bouten` / `rt` CSS を読み込み、公開ページと同一に見えます。

### 公開ページ

公開された記事/ページは、`content_html` に既に焼き付けられた `<ruby>` / `<em class="hbp-bouten">` をそのままレンダします — 実行時処理なし。見た目はテーマCSSが供給します。

### スコープと制限

- ネスト（例：ルビのベース内に傍点）は**非対応** — 設計上シンプルに保ちます。
- フィードでは：全文フィードを有効化した場合（`FEED_FULL_CONTENT=true`）、`<ruby>` は含まれ多くのリーダーで表示されますが、**傍点は CSS 依存のため、フィードリーダーでは通常点が表示されません** — 既知の制限として受け入れます。

---

## 記事エディタ

新規作成・編集画面は**1つの統合エディタ**を共有します。`type`（post | page）はコンテンツ種別を選びますが、本文パイプラインは同一です。設計は明確な哲学に従います：**プレーンテキストを入れる、驚きなし。**

### タイトル / 本文の分離

タイトルと本文は**別々の入力欄**で、別々のカラム（`posts.title`・`posts.content_markdown`）に永続化されます。これによりデータモデルがクリーンに保たれ、テンプレートがセマンティクスを所有できます：

- **タイトル**欄はページの `<title>` と唯一の `<h1>` としてレンダされます。
- **本文**は `##`（`<h2>`）から始まる Markdown で書くため、`<h1>` が複数になることはありません — 構造的にSEO正しい。
- タイトル入力は大きく太字（≈24–30px）で公開後の `<h1>` を反映。タイトルで **Enter** を押すと本文へフォーカス移動（フォーム送信はしない）。

### プレーンテキスト本文 + 分離ライブプレビュー

HBP はあえて note/Notion 風のその場リッチ変換（`##` を打つと即座にテキストが変形する類）を**使いません**。本文は**等幅で視覚的に安定したプレーンテキスト領域**のまま — 入力中に下で再フローしません。**別のプレビューペイン**が結果をレンダし、任意で**スクロール同期**も可能です。

- プレビューは**同じサーバー側 `MarkdownCompiler::compile()`**（プレビューエンドポイント経由）を呼ぶ — 保存される出力と同一で、ルビ/傍点も含む。ズレるクライアントパーサなし。
- これは HBP の透明性原則に合致します：著者は常に自分が書いた Markdown を正確に見ます。

### レイアウト（PC）

3カラムの「コックピット」：折りたたみ可能な左ナビ（240px ↔ 60px）· 中央エディタ（~720px に制約し、公開本文幅に合わせて改行を正確にプレビュー）· 開閉する右設定ドロワー（ステータス・予約・カテゴリ/タグ・アイキャッチ・SEO）。タブレットでは左ナビがアイコンに、スマホではナビがドロワー・設定パネルがボトムシートになり、書式ツールバーがソフトキーボードの上に浮きます。

### 画像ドラッグ&ドロップ

本文に画像をドロップすると：

1. `POST /admin/api/upload`（`media:manage` ＋ CSRF でガード）へ非同期アップロード。サーバーは拡張子許可リストを検証し、ハッシュ化ファイル名（`bin2hex(random_bytes(16)).ext`）を生成、`storage/upload/`（Web到達不可）に保存し、**`attachments` に行を記録**（正 — メディアライフサイクル参照）。
2. カーソル位置に**本番URL** `![alt](/assets/articles/{file})` を挿入。**DBに保存される Markdown は常に本番URLを持ち**、公開時に書き換えられません。
3. 最初にアップロードした画像をアイキャッチ候補として提示（右ドロワー）。

> 本文が常に本番パスを持つため、公開時に記事テキストへ触れる必要は一切なく、ファイルが移動するだけです。これにより `content_html`（ひいては FPC）が安定します。

### 下書き画像のライブプレビュー

アップロード直後の画像はまだ `storage/upload/` にあり（`public/` 配下ではない）、本番URLはプレビューで 404 になります。そこで**プレビューコンパイラ（管理画面専用）**が、未公開ファイルについて `/assets/articles/{file}` → `/admin/media/draft-image?file={file}` に書き換え、その管理専用エンドポイントが `storage/upload/` から `readfile()` します。この書き換えは**管理プレビュー経路でのみ**行われ — 公開FPC高速パスは一切関与せず、DBの Markdown もクリーンなままです。

### オートセーブと保存の衝突

書いている間、編集画面のフォームを `AUTOSAVE_INTERVAL` 秒（既定 30）ごとに専用のテーブル `post_autosaves` へ保存します（記事×人ごとに1行）。**記事そのものには触れません。** 描画もキャッシュの削除も公開もせず、プラグインも呼ばないので、公開中の記事に書きかけの文が出ることはありません。次に編集画面を開いたときにオートセーブがあれば、**復元**（フォームをオートセーブの内容にする。状態と予約日時は記事の今の値のまま）か**破棄**を選べます。記事を保存すると、自分のオートセーブは消えます。オートセーブしかない新規記事は新規作成の画面に一覧され、`content:gc-empty-drafts` も消しません。

- **止める:** `.env` の `AUTOSAVE_ENABLED=false` でサイト全体を止めます。書く人ごとに、編集画面の**自動保存**のスイッチでも一時停止できます（選択はそのブラウザに残ります）。
- **保存の衝突:** フォームは記事の編集の版（`posts.edit_revision`。保存・ゴミ箱と復元・予約公開・章の見出しの変更など、人が記事を変えたときだけ進む）を持っています。開いた後に記事が保存されていたら（他の人か、別のタブの自分）、上書きせずに保存を断り、入力はオートセーブとして退避します。確かめてから復元できます。
- **ページを離れるとき:** 変更がまだサーバーに届いていない（オートセーブも保存もされていない）間は、ブラウザが確認を出します。これと衝突の検知は、オートセーブを止めていても働きます。

### 添付画像の一覧・削除

本文テキストエリアの**直下**に、**いま編集中のコンテンツに添付された画像の一覧**を表示します。一覧の正は `attachments`（この `post_id` の行）。本文 Markdown から `![]()` を手で消しただけではファイルと `attachments` 行が残るため、能動的に消す手段をエディタに用意します（`media:gc` の自動回収を待たずに削除できる）。

- **表示：** サムネイル＋ファイル名。下書き中の画像は管理専用ルート（`storage/upload/`）、公開済みは `public/`（シャードパスは `shardPath()` で解決）から表示。スマホはグリッド。
- **本文へ挿入：** カーソル位置へ `![alt](/assets/articles/{ab}/{cd}/{file})` を挿入し、再アップロードなしで使い回す。
- **物理削除（確認必須）：** `attachments` 行＋実ファイル（`storage`/`public`・シャードパス）を物理削除。実行前に**確認ダイアログ必須**。削除対象が**本文中で参照されている**場合（`content_markdown` をクライアント走査）は**警告を強めて**から確認する。本文の `![]()` は**自動書き換えしない**（リンク切れ除去はユーザー手動・安全側）。API は `POST /admin/api/media/delete`、`media:manage` ＋ CSRF、`post:edit_other` 無しなら自分のコンテンツのみ。
- **`media:gc` との関係：** 手動削除は即時、放置された孤児は `media:gc` が後日回収する二段構え。どちらも `attachments` を正とする。

### 文字数カウント

タイトル入力欄の**左上**と本文入力欄の**左上**に、現在の文字数をリアルタイム表示します。

- **数え方：** **コードポイント単位**（`[...str].length`）で1文字を数えるため、和文（マルチバイト）も半角も等しく1文字。`str.length`（UTF-16 単位・絵文字を2と数える）は使いません。クライアント側のみで計算し、サーバー負荷・FPC への影響はゼロ。
- **タイトルのハード上限：** `posts.title` は `VARCHAR(255)`。255 コードポイントをハード上限（`maxlength`）とし、230 超で注意色・255 で警告色。
- **本文のソフトガイド：** ハード上限なし。代わりに推奨レンジの目安（〜1,000=薄め／2,000〜3,000=標準／3,000〜5,000=網羅）を表示。これは制限ではなくガイド。

---

## メディアライフサイクル

メディアは、記事のステータスに歩調を合わせて、Web到達不可の下書き領域と公開領域の間を移動します。記事にどのファイルが属するかの**単一の真実は `attachments` テーブル**で、`content_markdown` への本文正規表現は補助的な相互チェックにのみ使います。

### 真実の源

- アップロードされた各ファイルには `attachments` 行（`post_id`、`filename`、…）があります。公開/非公開の移動は、本文の解析ではなく**その記事の `attachments` を問い合わせて**駆動します。本文編集・改竄・コピペに対して堅牢です。
- 補助の正規表現（`!\[..\]\(/assets/articles/([a-zA-Z0-9_-]+\.(?:jpg|jpeg|png|webp|gif))\)`）が、参照ファイルが網羅されているかを検証することはありますが、テーブルを上書きすることはありません。

### 公開時（`draft`/`scheduled` → `published`）

現在 `storage/upload/` にある各 `attachments` ファイルを、`public/assets/articles/` へ**原子的に `rename()`**（同一パーティション → O(1)・壊れた中間状態なし）。冪等：すでに公開済みのファイルはスキップ（`file_exists` ガード）。アイキャッチのフォールバック（本文先頭画像 → サイトロゴ）は**移動前に解決**され、焼き付けたパスが最終的な公開位置と一致します。

### 非公開化時（`published` → `draft`/`scheduled`）

厳格な物理隔離を保つため、逆方向の移動を行います：`public/assets/articles/` にある記事の各 `attachments` ファイルを、`storage/upload/` へ**原子的に `rename()`** で戻します。これにより、非公開記事に属するメディアが Web到達可能になることは決してありません。（共有ファイルは `attachments` により記事ごとに所有されます。他の*公開中*記事が参照していない場合にのみ戻されます。）

### 孤児ガベージコレクション（`media:gc`）

下書きファイルは孤児になり得ます（アップロード後、公開前に本文から削除した／放棄した下書き）。`media:gc [--days=N]` は、`storage/upload/` 内で**どの `attachments` 行も参照しておらず**、N 日（既定7）以上古いファイルを削除して領域を回収します。`public/assets/articles/` には一切触れず、`attachments` がまだ参照しているファイルも削除しません。 以降は `{ab}/{cd}/` シャード階層（および残存するフラットファイル）を再帰走査し、突合の正は引き続き `attachments` です。

### ディレクトリ階層化と自動確保

3つのメディア親（`storage/upload/`・`public/assets/articles/`・`public/assets/site/avatars/`）はすべて、ファイル名先頭から導出する単一の `shardPath()` で `{ab}/{cd}/` サブディレクトリに分散します（`shardPath("abcd….jpg") → "ab/cd/abcd….jpg"`）。DB はパスを保持せず**ファイル名のみ**を持つため、保存・配信・公開/非公開の atomic 移動・GC・検索インデックスはすべて導出されます。公開URLは `/assets/articles/{ab}/{cd}/{file}` になります。

書き込みの直前に `ensureDir()` が保存先（親＋シャード中間）を再帰作成します（mode は `MEDIA_DIR_MODE`・既定 `0755`）。順序は **ディレクトリ確保 → ファイル保存成功 → DB記録** で、権限・容量の失敗時は明確なエラーを返し、孤児の `attachments` 行を残しません。`php core/cli.php db:status` とブラウザインストーラが3メディア親の作成・書き込み可否を事前検証します。

既存のフラット配置を移行するには `php core/cli.php media:reshard`（まず `--dry-run` 推奨）を実行します。ファイルをシャードへ移動し、記事本文とアイキャッチの公開URLをフラット→シャードへ書き換え、検索インデックス・一覧FPC・サイトマップ・フィードを再生成します。冪等です。

### 順序と原子性

公開シーケンスは固定です：**(1) アイキャッチのフォールバック解決 → (2) `attachments` に従いファイル移動 → (3) 記事行を保存 → (4) 精密FPCパージ**。全ファイル移動は同一パーティションの `rename()`（原子的）。このライフサイクルのいずれも公開FPC高速パスでは走りません。

---

## アイキャッチ画像 & OGP

各記事/ページは**アイキャッチ画像**（`posts.featured_image` ＋ `featured_image_alt`）を持てます。ソーシャルシェアカード（`og:image` / `twitter:image`）と一覧サムネイルに使われます。

### 設定と保存

- **右側の設定ドロワー**で設定：ドラッグ&ドロップアップロード、サムネイルプレビュー、シェアカードの見え方を示す **OGPプレビュー**。
- `featured_image` に相対パスとして保存（汎用の `attachments` テーブルとは別 — アイキャッチは単一・役割特化のスロット）。

### フォールバック連鎖（保存時に解決）

`featured_image` が `NULL` のとき、HBP は**保存時に1回だけ**フォールバックを解決して結果を焼き付けます — リクエスト時に本文を走査することは決してありません（実行時コストゼロの FPC 高速パスを維持）：

1. 記事の**本文先頭画像**、なければ
2. **サイトロゴ**（シェアカードが空にならない妥当な既定）。

### OGP出力

`<meta property="og:image">`・`og:title`・`og:description`・`twitter:card` は、焼き付けた値から `<head>` に出力されます（実行時DBルックアップなし）。事前コンパイルアーキテクチャと一貫しています。

---

## レスポンシブレイアウト & タイポグラフィ

これは**テーマCSSの指針**です（スキーマへの影響なし）。HBP はすでにテーマCSSをインラインパックまたは外部配信しており、本節はその意図を定義します。公開面と管理面は正反対の目標を持ちます — *快適な消費* vs *高密度な制作*。

### 公開サイト（読者向け）

| 観点 | 指針 |
|---|---|
| コンテナ | 最大 1100–1200px・中央寄せ；ヘッダ/ヒーローは100%幅でも可 |
| 本文カラム | 最大 **~720px**（視覚的快適さ；目が短い行を追いやすい） |
| 本文フォント | `clamp(1rem, 1vw + 0.75rem, 1.125rem)` → 16→18px・行間 ~1.8 |
| 見出し | H1 は PC で 32–36px；スマホで 24–28px |
| ブレークポイント | 2つのアンカー（~768px・~1024px）；間は流動的（`%`/`vw`/`clamp()`）— デバイス固定の区切りを避ける |

### 管理画面（運用者向け）

| 観点 | 指針 |
|---|---|
| 幅 | リキッド全幅（画面全体を使う） |
| レイアウト | 固定左ナビ 240px ↔ 折りたたみ 60px；スマホ = 隠しドロワー |
| 密度 | ラベル/テキスト **14px**・表データ 12px — 高い情報密度 |
| エディタ入力 | 本文テキストエリアは快適な執筆のため ~16px を維持 |
| モバイル入力 | **全フォーム入力欄 ≥16px** — 16px 未満だと iOS が自動ズームし操作性を壊す |

流動的タイポグラフィは純CSS — CSP への影響なし。CSS がインラインパックされる場合、既存の `SecurityHeaderCompiler` が再ハッシュします。

---

## favicon

favicon 画像は **`public/assets/site/`**（`/assets/site/…` で配信・アバターと同じ場所）に置きます。`<link rel="icon">` / `<link rel="apple-touch-icon">` タグは各ヘッダーテンプレートで宣言しています：

- 公開テーマ：`themes/default/header.tpl.php`
- 管理画面：`core/admin_views/_layout_head.tpl.php`・`login.tpl.php`・`two_factor.tpl.php`

**これらのテンプレートを確認し、参照されているファイル名に合わせて `public/assets/site/` に画像を配置してください。** 出荷時点でテンプレートが期待するファイルは次の通りです：

```
public/assets/site/favicon-16x16.png
public/assets/site/favicon-32x32.png
public/assets/site/favicon-96x96.png
public/assets/site/apple-touch-icon-180x180.png
```

> 動作確認用として **HayabusaPress の favicon を暫定で同梱**しています — 同じファイル名で自分の画像に差し替える（または上記テンプレートの `<link>` タグをファイル名に合わせて変更する）。テンプレート編集後は `php core/cli.php assets:rebuild`（公開側）/ `php core/cli.php lang:rebuild`（管理側）を実行して、キャッシュ済みビュー・FPC に反映してください。

---

## 多言語化

### URL構造

```
SITE_DEFAULT_LANG=ja の場合

日本語: /post/hello-world             （既定 — プレフィックスなし）
英語:   /en/post/hello-world          （非既定 — /en/ プレフィックス）
```

### 言語の追加

`core/lang/` に2ファイルを置いて `system:init` を実行。コード変更不要。

```
core/lang/
├── admin_ja.php       ← 同梱
├── admin_en.php       ← 同梱
├── frontend_ja.php    ← 同梱
├── frontend_en.php    ← 同梱
├── admin_es.php       ← これを追加するとスペイン語が有効化
└── frontend_es.php    ←
```

### 翻訳グループ & hreflang

エディタで翻訳記事同士を連結（`trans_group` UUID）。すると HBP は：

- 保存時に `posts.hreflang_cache`（兄弟URLの JSON）を生成
- `<head>` に `<link rel="alternate" hreflang="...">` タグを出力
- *存在する*翻訳だけにリンクする可視の言語スイッチャーを表示

`hreflang` タグとスイッチャーリンクは1つの真実を共有 — 設定の重複なし。

---

## 意図的に作らないもの

HBP はあえて次を除外します：

- ORM（Eloquent、Doctrine など）
- Composer パッケージ（バックエンド）
- 重量級テンプレートエンジン（Twig、Smarty、Blade）
- XML-RPC（一行も書かない）
- 一般ユーザー登録（フロントに会員登録なし；RBAC は**スタッフ**アカウントのみを統治）
- リクエストごとの全プラグインロード
- 実行時の Markdown パース
- 外部 2FA ライブラリ（Google2FA など）
- reCAPTCHA / 外部 CAPTCHA
- 公開ページのセッションベース言語選択（FPC非互換）
- WordPress 風の汎用メタテーブル（EAVパターン）

---

---

## ライセンス

HayabusaPress は **[AGPLv3 ＋ プラグイン/テーマ例外規定](./LICENSE)** で提供されるオープンソースソフトウェアです。

```
SPDX-License-Identifier: AGPL-3.0-or-later
```

各ソースファイルはこの SPDX 識別子を持ちます。

### 🟢 本体・公式プラグイン — GNU AGPL v3

本体、公式プラグイン（`hbp-*`・HayabusaPress Official）、公式テーマは、すべて GNU Affero General Public License v3.0 以降で提供されます。

- **ネットワーク・コピーレフト：** AGPLv3 第13条は GPL の「ASPループホール」（サーバー上で動かすだけならソース公開義務が生じない抜け道）を塞ぎます。HayabusaPress を改変してネットワーク越しに利用者へ提供する場合、その改変ソースを利用者に提供する義務が生じます。
- **無改変での利用：** 素のまま自分のサイトを運営する分には、公開義務は発生しません。

### 🔵 サードパーティ製プラグイン・テーマ — ライセンスは自由

標準のフック・API・クラス経由で本体と結合するだけの独立した拡張機能は、**AGPLv3 に従う必要がありません**（例外規定）。

- **ライセンス選択の自由：** MIT、Apache 2.0、GPLv3、独自の商用/プロプライエタリライセンスなど、任意のライセンスで配布・**販売**できます。
- **ソース公開義務なし：** 独立した拡張機能には開示義務が及びません。
- **ブランド表記：** 例外規定は「HayabusaPress Official」の名称や `hbp-` 接頭辞の使用を許諾するものではありません。

> ⚠️ **例外規定の対象は独立した拡張機能のみです。** コアの改変、fork、公式プラグイン/テーマの派生物は、従来どおり AGPLv3 の適用対象です。

### 🟡 商用ライセンス — AGPLv3 が合わない場合

AGPLv3（特に第13条）が想定する運用形態と合わない場合は、著作権者から別途**商用ライセンス**を取得できます。お問い合わせは **support@2bo-velocity.com**へどうぞ。

- **必要になるケース：** コアを改変して変更を公開したくない／製品に組み込んで配布する／改変版をネットワークサービスとして運用する。
- **不要なケース：** 無改変での自サイト運用、およびプロプライエタリなサードパーティ製プラグイン・テーマの開発と販売（上記の例外規定により無償で可能です）。

全文と例外規定の正確な条文は [LICENSE](LICENSE)、解説と FAQ は [hayabusapress.org/ja/docs/legal/license](https://hayabusapress.org/ja/docs/legal/license) を参照してください。

### コントリビューション

プルリクエストを歓迎します。まず **[CONTRIBUTING.ja.md](CONTRIBUTING.ja.md)** をお読みください。HayabusaPress は商用ライセンスも提供しているため、寄稿には明示的なライセンス許諾が伴います。同意いただく内容を同文書に明記しています。

### サードパーティ通知

| ライブラリ | ライセンス | 用途 |
|---|---|---|
| [Tailwind CSS](https://tailwindcss.com/) | MIT | 管理画面CSS |
| [Lucide Icons](https://lucide.dev/) | ISC | 管理画面アイコン（インラインSVG） |
| [marked.js](https://marked.js.org/) *(任意)* | MIT | 管理画面 Markdown ライブプレビュー（CDN・管理画面のみ） |

サードパーティ著作権表示の全文：[COPYING.THIRD-PARTY](COPYING.THIRD-PARTY)
