<?php
/**
 * テーマフォルダ内のファイルを探す（子テーマ → 親テーマの順）。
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

		$roots = array( get_stylesheet_directory() => get_stylesheet_directory_uri() );
		$roots[ get_template_directory() ] = get_template_directory_uri();

		foreach ( $roots as $dir => $uri ) {
			$path = $dir . '/' . $relative;
			if ( ! is_file( $path ) || ! is_readable( $path ) ) {
				continue;
			}
			// シンボリックリンク等でテーマフォルダの外を指していないか確認。
			$real_dir  = realpath( $dir );
			$real_path = realpath( $path );
			if ( false === $real_dir || false === $real_path
				|| ! str_starts_with( wp_normalize_path( $real_path ), trailingslashit( wp_normalize_path( $real_dir ) ) ) ) {
				continue;
			}
			return array(
				'path'     => $path,
				'url'      => $uri . '/' . implode( '/', array_map( 'rawurlencode', explode( '/', $relative ) ) ),
				'relative' => $relative,
			);
		}
		return null;
	}
}
