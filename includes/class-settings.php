<?php
/**
 * プラグイン設定の読み書き。
 */

declare(strict_types=1);

namespace Kaminari\AutoloadAssetsAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Settings {

	/**
	 * 既定値。
	 *
	 * @return array<string, string|bool>
	 */
	public static function defaults(): array {
		return array(
			'css_dir'       => 'css',
			'js_dir'        => 'js',
			'editor_style'  => true,
			'debug_console' => true,
		);
	}

	/** @var array<string, string|bool>|null */
	private ?array $values = null;

	/**
	 * @return array<string, string|bool>
	 */
	public function all(): array {
		if ( null === $this->values ) {
			$saved        = get_option( OPTION_NAME, array() );
			$this->values = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		}
		return $this->values;
	}

	public function bool( string $key ): bool {
		return (bool) ( $this->all()[ $key ] ?? false );
	}

	/**
	 * フォルダのパス（css_dir / js_dir）。保存値が不正でも安全な形で返す。
	 */
	public function dir( string $key ): string {
		$path = self::sanitize_relative_path( (string) ( $this->all()[ $key ] ?? '' ) );
		return '' === $path ? (string) self::defaults()[ $key ] : $path;
	}

	/**
	 * 管理画面から送信された値をサニタイズする。
	 *
	 * @param mixed $input 送信値。
	 * @return array<string, string|bool>
	 */
	public static function sanitize( mixed $input ): array {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$out      = array();

		foreach ( array( 'css_dir', 'js_dir' ) as $key ) {
			$path        = self::sanitize_relative_path( (string) ( $input[ $key ] ?? '' ) );
			$out[ $key ] = '' === $path ? $defaults[ $key ] : $path;
		}

		$out['editor_style']  = ! empty( $input['editor_style'] );
		$out['debug_console'] = ! empty( $input['debug_console'] );

		return $out;
	}

	/**
	 * テーマフォルダからの相対パスとして安全な形に整える（ディレクトリトラバーサル対策）。
	 */
	public static function sanitize_relative_path( string $path ): string {
		// 制御文字（NUL など）を除き、区切りを / に統一。
		$path     = preg_replace( '/[\x00-\x1F\x7F]/', '', wp_strip_all_tags( $path ) ) ?? '';
		$path     = str_replace( '\\', '/', trim( $path ) );
		$segments = array();
		foreach ( explode( '/', $path ) as $segment ) {
			$segment = trim( $segment );
			// 空・"."・".." に加え、"..." などドットだけの名前も除外（Windows での解釈揺れ対策）。
			// 先頭の "/" も空要素として除かれるため、結果は常にテーマフォルダからの相対パスになる。
			// "C:" のようなドライブ指定やストリームラッパー（"phar:" 等）も除外する。
			if ( '' === $segment || '' === trim( $segment, '.' ) || str_contains( $segment, ':' ) ) {
				continue;
			}
			$segments[] = $segment;
		}
		return implode( '/', $segments );
	}
}
