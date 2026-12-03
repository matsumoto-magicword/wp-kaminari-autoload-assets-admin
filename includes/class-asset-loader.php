<?php
/**
 * 表示中の管理画面に応じて css / js を読み込む。
 *
 * - admin.css / admin.js … 管理画面全般
 * - admin-{$plugin_page}.css / .js … プラグインが用意している画面（admin.php?page=xxx 等）
 * - admin-edit-{投稿タイプ}.css / .js … 投稿の編集画面（post.php?action=edit）・新規投稿画面（post-new.php）
 *
 * 複数の条件に該当する場合はすべて読み込む。ファイルが無い場合は読み込まない。
 */

declare(strict_types=1);

namespace Kaminari\AutoloadAssetsAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Asset_Loader {

	private const HANDLE_PREFIX = 'kaminari-aaa-';

	public function __construct(
		private readonly Settings $settings,
		private readonly Locator $locator,
		private readonly Debug_Log $log,
	) {}

	public function register(): void {
		// 他のプラグインの css を上書きできるよう、遅めに読み込む。
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ), 999 );
	}

	public function enqueue(): void {
		$css_dir = $this->settings->dir( 'css_dir' );
		$js_dir  = $this->settings->dir( 'js_dir' );

		foreach ( $this->names() as $name => $rule ) {
			$css = $this->locator->locate( $css_dir . '/' . $name . '.css' );
			$this->log->add( 'css', $css_dir . '/' . $name . '.css', $rule, null !== $css );
			if ( null !== $css ) {
				wp_enqueue_style( self::HANDLE_PREFIX . $name, $css['url'], array(), $this->version( $css['path'] ) );
			}

			$js = $this->locator->locate( $js_dir . '/' . $name . '.js' );
			$this->log->add( 'js', $js_dir . '/' . $name . '.js', $rule, null !== $js );
			if ( null !== $js ) {
				wp_enqueue_script( self::HANDLE_PREFIX . $name, $js['url'], array(), $this->version( $js['path'] ), array( 'in_footer' => true ) );
			}
		}
	}

	/**
	 * 表示中の画面で候補となるファイル名（拡張子なし） => 条件の説明。読み込み順。
	 *
	 * @return array<string, string>
	 */
	public function names(): array {
		$names = array( 'admin' => '管理画面全般' );

		$page = $this->plugin_page();
		if ( null !== $page ) {
			$names[ 'admin-' . $page ] = 'プラグインの画面 page=' . $page;
		}

		$post_type = $this->editing_post_type();
		if ( null !== $post_type ) {
			$names[ 'admin-edit-' . $post_type ] = '投稿の編集・新規作成画面 post_type=' . $post_type;
		}

		return $names;
	}

	/**
	 * プラグインが用意している画面のスラッグ（global $plugin_page）。
	 * "my-plugin/admin.php" のようなファイル形式は "my-plugin-admin" に変換する。
	 */
	private function plugin_page(): ?string {
		global $plugin_page;
		if ( ! is_string( $plugin_page ) || '' === $plugin_page ) {
			return null;
		}
		$slug = str_replace( array( '/', '\\' ), '-', (string) preg_replace( '/\.php$/', '', $plugin_page ) );
		return Locator::is_safe_name( $slug ) ? $slug : null;
	}

	/**
	 * 投稿の編集画面（post.php?post=XX&action=edit）または新規投稿画面（post-new.php）なら、その投稿タイプ。
	 */
	private function editing_post_type(): ?string {
		global $pagenow, $typenow;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 表示の判定のみ。
		$is_edit = 'post.php' === $pagenow && 'edit' === ( $_GET['action'] ?? '' );
		if ( ! $is_edit && 'post-new.php' !== $pagenow ) {
			return null;
		}
		$screen    = get_current_screen();
		$post_type = match ( true ) {
			$screen && '' !== $screen->post_type => $screen->post_type,
			is_string( $typenow ) && '' !== $typenow => $typenow,
			$is_edit => get_post_type( absint( $_GET['post'] ?? 0 ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			default => 'post', // post-new.php で post_type 指定なしは「投稿」。
		};
		return is_string( $post_type ) && Locator::is_safe_name( $post_type ) ? $post_type : null;
	}

	private function version( string $path ): string {
		$mtime = filemtime( $path );
		return false === $mtime ? VERSION : (string) $mtime;
	}
}
