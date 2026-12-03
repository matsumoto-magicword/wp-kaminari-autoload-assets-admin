<?php
/**
 * 設定画面（設定 > Kaminari Autoload Assets Admin）。管理者のみ変更可能。
 */

declare(strict_types=1);

namespace Kaminari\AutoloadAssetsAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Admin {

	private const PAGE_SLUG = 'kaminari-autoload-assets-admin';
	private const GROUP     = 'kaminari_autoload_assets_admin_group';

	public function __construct( private readonly Settings $settings ) {}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PLUGIN_FILE ), array( $this, 'action_links' ) );
	}

	public function add_menu(): void {
		add_options_page(
			'Kaminari Autoload Assets Admin',
			'Kaminari Autoload Assets Admin',
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render' )
		);
	}

	public function register_setting(): void {
		register_setting(
			self::GROUP,
			OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::defaults(),
			)
		);
	}

	/**
	 * @param array<string, string> $links
	 * @return array<string, string>
	 */
	public function action_links( array $links ): array {
		$url = admin_url( 'options-general.php?page=' . self::PAGE_SLUG );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">設定</a>' );
		return $links;
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$v   = $this->settings->all();
		$css = $this->settings->dir( 'css_dir' );
		$js  = $this->settings->dir( 'js_dir' );
		?>
		<div class="wrap">
			<h1>Kaminari Autoload Assets Admin</h1>

			<p>
				テーマフォルダ（<code><?php echo esc_html( get_stylesheet_directory() ); ?></code>）内の css / js を、表示中の管理画面に応じて自動で読み込みます。<br>
				パスはすべてテーマフォルダからの相対パスで指定してください。子テーマ使用時も子テーマのフォルダのみを探します（親テーマは探しません）。
			</p>

			<h2 class="title">読み込まれるファイル</h2>
			<p>該当する条件のファイルをすべて、下表の順に読み込みます。ファイルが無い場合は読み込みません。</p>
			<table class="widefat striped" style="max-width: 60em;">
				<thead><tr><th>画面</th><th>css</th><th>js</th></tr></thead>
				<tbody>
					<tr>
						<td>管理画面全般</td>
						<td><code><?php echo esc_html( $css ); ?>/admin.css</code></td>
						<td><code><?php echo esc_html( $js ); ?>/admin.js</code></td>
					</tr>
					<tr>
						<td>プラグインが用意している画面<br>（<code>admin.php?page={スラッグ}</code> など）</td>
						<td><code><?php echo esc_html( $css ); ?>/admin-{スラッグ}.css</code></td>
						<td><code><?php echo esc_html( $js ); ?>/admin-{スラッグ}.js</code></td>
					</tr>
					<tr>
						<td>投稿の編集画面・新規投稿画面<br>（<code>post.php?post=XX&amp;action=edit</code>、<code>post-new.php</code>）</td>
						<td><code><?php echo esc_html( $css ); ?>/admin-edit-{投稿タイプ}.css</code></td>
						<td><code><?php echo esc_html( $js ); ?>/admin-edit-{投稿タイプ}.js</code></td>
					</tr>
					<tr>
						<td>エディタの編集領域<br>（ブロックエディタ / クラシックエディタ）</td>
						<td><code><?php echo esc_html( $css ); ?>/editor-{投稿タイプ}.css</code></td>
						<td>—</td>
					</tr>
				</tbody>
			</table>

			<form method="post" action="options.php">
				<?php settings_fields( self::GROUP ); ?>

				<h2 class="title">設定</h2>
				<table class="form-table" role="presentation">
					<?php
					$this->text_row( 'css_dir', 'css フォルダ', $css, '例: <code>css</code>, <code>assets/css</code>（既定: <code>css</code>）' );
					$this->text_row( 'js_dir', 'js フォルダ', $js, '例: <code>js</code>, <code>assets/js</code>（既定: <code>js</code>）' );
					?>
					<tr>
						<th scope="row">エディタ用 css</th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( OPTION_NAME . '[editor_style]' ); ?>" value="1" <?php checked( (bool) $v['editor_style'] ); ?>>
								<code><?php echo esc_html( $css ); ?>/editor-{投稿タイプ}.css</code> をエディタの編集領域に適用する（既定: 有効）
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row">デバッグ</th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( OPTION_NAME . '[debug_console]' ); ?>" value="1" <?php checked( (bool) $v['debug_console'] ); ?>>
								ブラウザの console に、適用対象の css / js の一覧を表示する（既定: 有効）
							</label>
							<p class="description">ページの読み込み完了後に表示します。表示されるのは管理者のみです。</p>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	private function text_row( string $key, string $label, string $value, string $help ): void {
		$id = 'kaaa-' . $key;
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<input type="text" id="<?php echo esc_attr( $id ); ?>" class="regular-text code"
					name="<?php echo esc_attr( OPTION_NAME . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $value ); ?>">
				<p class="description"><?php echo wp_kses( $help, array( 'code' => array() ) ); ?></p>
			</td>
		</tr>
		<?php
	}
}
