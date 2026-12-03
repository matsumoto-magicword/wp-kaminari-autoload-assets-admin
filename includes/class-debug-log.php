<?php
/**
 * 適用対象の css / js の一覧をブラウザの console に表示する（デバッグ用）。
 */

declare(strict_types=1);

namespace Kaminari\AutoloadAssetsAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Debug_Log {

	/** @var array<string, array{type: string, file: string, rule: string, found: bool}> */
	private array $entries = array();

	public function __construct( private readonly Settings $settings ) {}

	public function register(): void {
		add_action( 'admin_print_footer_scripts', array( $this, 'print' ), 999 );
	}

	/**
	 * @param string $type  css / js / editor-css。
	 * @param string $file  テーマフォルダからの相対パス。
	 * @param string $rule  どの条件で候補になったか。
	 * @param bool   $found ファイルが存在し読み込んだか。
	 */
	public function add( string $type, string $file, string $rule, bool $found ): void {
		$this->entries[ $type . ':' . $file ] = array(
			'type'  => $type,
			'file'  => $file,
			'rule'  => $rule,
			'found' => $found,
		);
	}

	public function print(): void {
		// テーマ内のパスを表示するため、管理者にのみ出力する。
		if ( ! $this->settings->bool( 'debug_console' ) || ! current_user_can( 'manage_options' ) || array() === $this->entries ) {
			return;
		}
		$data = wp_json_encode( array_values( $this->entries ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP );
		if ( false === $data ) {
			return;
		}
		?>
		<script>
		window.addEventListener( 'load', function () {
			var entries = <?php echo $data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON_HEX_TAG で </script> を無害化済み。 ?>;
			var line = function ( e ) {
				return e.type + ': ' + e.file + '  (' + e.rule + ')';
			};
			var loaded = entries.filter( function ( e ) { return e.found; } );
			var missing = entries.filter( function ( e ) { return ! e.found; } );
			console.groupCollapsed( '%c[Kaminari Autoload Assets Admin]%c 読み込み ' + loaded.length + ' 件', 'color:#2271b1;font-weight:bold', '' );
			if ( loaded.length ) {
				loaded.forEach( function ( e ) { console.log( '✔ ' + line( e ) ); } );
			} else {
				console.log( '読み込んだファイルはありません。' );
			}
			if ( missing.length ) {
				console.groupCollapsed( '候補（ファイルが無いため未読み込み） ' + missing.length + ' 件' );
				missing.forEach( function ( e ) { console.log( '- ' + line( e ) ); } );
				console.groupEnd();
			}
			console.groupEnd();
		} );
		</script>
		<?php
	}
}
