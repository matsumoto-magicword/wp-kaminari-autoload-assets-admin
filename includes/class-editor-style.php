<?php
/**
 * 投稿タイプ別のエディタ用 css（css/editor-{投稿タイプ}.css）をエディタの編集領域に適用する。
 *
 * - ブロックエディタ: block_editor_settings_all でエディタ設定の styles に追加する。
 *   add_editor_style() はテーマが editor-styles をサポートしていないとブロックエディタに反映されず、
 *   投稿タイプごとの切り替えもできないため、この方法を使う。
 *   WordPress が .editor-styles-wrapper 配下にスコープし直して編集領域に適用する。
 * - クラシックエディタ: mce_css で TinyMCE のエディタ用 css に追加する（add_editor_style と同じ仕組み）。
 */

declare(strict_types=1);

namespace Kaminari\AutoloadAssetsAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Editor_Style {

	/** @var array<string, array{path: string, url: string, relative: string}|null> 投稿タイプ => ファイル */
	private array $files = array();

	public function __construct(
		private readonly Settings $settings,
		private readonly Locator $locator,
		private readonly Debug_Log $log,
	) {}

	public function register(): void {
		if ( ! $this->settings->bool( 'editor_style' ) ) {
			return;
		}
		add_filter( 'block_editor_settings_all', array( $this, 'block_editor' ), 10, 2 );
		add_filter( 'mce_css', array( $this, 'classic_editor' ) );
	}

	/**
	 * @param array<string, mixed> $editor_settings
	 * @return array<string, mixed>
	 */
	public function block_editor( array $editor_settings, mixed $context ): array {
		$post = $context instanceof \WP_Block_Editor_Context ? $context->post : null;
		if ( ! $post instanceof \WP_Post ) {
			return $editor_settings;
		}
		$file = $this->file( $post->post_type );
		if ( null === $file ) {
			return $editor_settings;
		}
		$css = file_get_contents( $file['path'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( false === $css || '' === trim( $css ) ) {
			return $editor_settings;
		}
		$editor_settings['styles']   = is_array( $editor_settings['styles'] ?? null ) ? $editor_settings['styles'] : array();
		$editor_settings['styles'][] = array(
			'css'            => $css,
			// css 内の相対 URL（画像・フォント等）をファイルの場所基準で解決させる。
			'baseURL'        => $file['url'],
			// テーマのスタイル扱い（「テーマのスタイルを使用」をオフにすると無効になる）。
			'__unstableType' => 'theme',
			'isGlobalStyles' => false,
		);
		return $editor_settings;
	}

	public function classic_editor( mixed $mce_css ): mixed {
		$screen = get_current_screen();
		if ( ! is_string( $mce_css ) || ! $screen || 'post' !== $screen->base || $screen->is_block_editor() || '' === $screen->post_type ) {
			return $mce_css;
		}
		$file = $this->file( $screen->post_type );
		if ( null === $file ) {
			return $mce_css;
		}
		$mtime = filemtime( $file['path'] );
		$url   = add_query_arg( 'ver', false === $mtime ? VERSION : (string) $mtime, $file['url'] );
		// mce_css はカンマ区切り。URL 中のカンマはエンコードしておく。
		$url = str_replace( ',', '%2C', $url );
		return '' === $mce_css ? $url : $mce_css . ',' . $url;
	}

	/**
	 * @return array{path: string, url: string, relative: string}|null
	 */
	private function file( string $post_type ): ?array {
		if ( ! Locator::is_safe_name( $post_type ) ) {
			return null;
		}
		if ( ! array_key_exists( $post_type, $this->files ) ) {
			$relative                   = $this->settings->dir( 'css_dir' ) . '/editor-' . $post_type . '.css';
			$this->files[ $post_type ] = $this->locator->locate( $relative );
			$this->log->add( 'editor-css', $relative, 'エディタ post_type=' . $post_type, null !== $this->files[ $post_type ] );
		}
		return $this->files[ $post_type ];
	}
}
