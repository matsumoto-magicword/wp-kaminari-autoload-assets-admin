# Kaminari Autoload Assets Admin

テーマフォルダ内の css / js を、表示中の WordPress 管理画面に応じて自動で読み込むプラグインです。
フロント用の [wp-kaminari-autoload-assets](https://github.com/matsumoto-magicword/wp-kaminari-autoload-assets) の管理画面版です（適用ルールは異なります）。

- 動作環境: PHP 8.3 以上
- 設定: 「設定 > Kaminari Autoload Assets Admin」（管理者のみ）
- パスはすべてテーマフォルダからの相対パスです。子テーマ使用時も子テーマのフォルダのみを探します（親テーマは探しません）。

## 読み込まれるファイル

該当する条件のファイルを **すべて** 、下表の順に読み込みます。ファイルが無い場合は読み込みません。

| 画面 | css | js |
| --- | --- | --- |
| 管理画面全般 | `css/admin.css` | `js/admin.js` |
| プラグインが用意している画面（`admin.php?page={スラッグ}` など。`$plugin_page`） | `css/admin-{スラッグ}.css` | `js/admin-{スラッグ}.js` |
| 投稿の編集画面（`post.php?post=XX&action=edit`）・新規投稿画面（`post-new.php`） | `css/admin-edit-{投稿タイプ}.css` | `js/admin-edit-{投稿タイプ}.js` |

- 例: 投稿 `post.php?post=8402&action=edit` → `css/admin-edit-post.css` / `js/admin-edit-post.js`
- 例: 固定ページの編集 → `css/admin-edit-page.css`
- `$plugin_page` が `my-plugin/admin.php` のようなファイル形式の場合は `admin-my-plugin-admin` になります。
- js はフッターで読み込みます。`?ver=` にはファイルの更新日時が付きます。
- REST API / Ajax / cron では動作しません。

### エディタの編集領域

`css/editor-{投稿タイプ}.css`（例: `css/editor-post.css`）を、その投稿タイプのエディタの編集領域に適用します（新規作成画面を含む）。

- ブロックエディタ: エディタ設定（`block_editor_settings_all`）の styles に追加します。WordPress が `.editor-styles-wrapper` 配下に自動でスコープします。テーマが `editor-styles` に対応していなくても適用されます。エディタの「テーマのスタイルを使用」をオフにすると無効になります。
- クラシックエディタ: `mce_css` で TinyMCE に追加します。

## 設定項目

| 項目 | 既定値 |
| --- | --- |
| css フォルダ | `css` |
| js フォルダ | `js` |
| エディタの編集領域に `css/editor-{投稿タイプ}.css` を適用する | 有効 |
| ブラウザの console に適用対象の css / js の一覧を表示する（管理者のみ・load イベント後） | 有効 |

## プラグインの更新

- main ブランチ上の `wp-kaminari-autoload-assets-admin.php` の `Version:` が、インストール済みのバージョンより大きければ更新が表示されます（確認結果は 6 時間キャッシュ。「更新」画面の「再確認」ではキャッシュを使いません）。
- コードを変更したら、ヘッダーの `Version:` と定数 `VERSION` の両方を上げてください。
