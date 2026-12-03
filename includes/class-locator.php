<?php
/**
 * 有効なテーマのフォルダ内のファイルを探す。
 *
 * 子テーマ使用時も子テーマのフォルダのみを探し、親テーマは探さない
 * （親テーマ側の同名ファイルが意図せず読み込まれるのを防ぐため）。
 */

declare(strict_types=1);

namespace Kaminari\AutoloadAssetsAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Locator {

	/**
	 * ファイル名の一部として使える文字列か（英数字・ハイフン・アンダースコア・ドットのみ）。
	 * $plugin_page や投稿タイプなど、URL 由来の値をファイル名に使う前に確認する。
	 */
	public static function is_safe_name( string $name ): bool {
		return 1 === preg_match( '/^[A-Za-z0-9_\-][A-Za-z0-9_\-.]*$/', $name ) && ! str_contains( $name, '..' );
	}

	/**
	 * テーマフォルダからの相対パスで探し、見つかれば絶対パスと URL を返す。
	 *
	 * @return array{path: string, url: string, relative: string}|null
	 */
	public function locate( string $relative ): ?array {
		$relative = Settings::sanitize_relative_path( $relative );
		if ( '' === $relative ) {
			return null;
		}

		$dir  = get_stylesheet_directory();
		$path = $dir . '/' . $relative;
		if ( ! is_file( $path ) || ! is_readable( $path ) ) {
			return null;
		}
		// シンボリックリンク等でテーマフォルダの外を指していないか確認。
		$real_dir  = realpath( $dir );
		$real_path = realpath( $path );
		if ( false === $real_dir || false === $real_path
			|| ! str_starts_with( wp_normalize_path( $real_path ), trailingslashit( wp_normalize_path( $real_dir ) ) ) ) {
			return null;
		}
		return array(
			'path'     => $path,
			'url'      => get_stylesheet_directory_uri() . '/' . implode( '/', array_map( 'rawurlencode', explode( '/', $relative ) ) ),
			'relative' => $relative,
		);
	}
}
