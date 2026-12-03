<?php
/**
 * GitHub（パブリックリポジトリ）の main ブランチからの自動更新。
 *
 * main ブランチ上のプラグイン本体ファイルの "Version:" ヘッダーを読み、
 * 現在のバージョンより新しければ main の zip を更新パッケージとして WordPress に渡す。
 */

declare(strict_types=1);

namespace Kaminari\AutoloadAssetsAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Updater {

	private const OWNER     = 'matsumoto-magicword';
	private const REPO      = 'wp-kaminari-autoload-assets-admin';
	private const BRANCH    = 'main';
	private const TRANSIENT = 'kaminari_autoload_assets_admin_remote_version';
	private const RAW_BASE  = 'https://raw.githubusercontent.com/' . self::OWNER . '/' . self::REPO . '/' . self::BRANCH . '/';
	private const PACKAGE   = 'https://github.com/' . self::OWNER . '/' . self::REPO . '/archive/refs/heads/' . self::BRANCH . '.zip';
	private const HOMEPAGE  = 'https://github.com/' . self::OWNER . '/' . self::REPO;

	private string $basename;
	private string $slug;

	public function __construct() {
		$this->basename = plugin_basename( PLUGIN_FILE );
		$this->slug     = dirname( $this->basename );
	}

	public function register(): void {
		// 更新チェック時（GitHub に問い合わせる）。
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'inject_update' ) );
		// 更新情報の読み込み時（キャッシュのみ使用）。インストール直後から「自動更新を有効化」を表示させるため。
		add_filter( 'site_transient_update_plugins', array( $this, 'inject_cached_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_info' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'fix_source_dir' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( $this, 'flush' ), 10, 0 );

		// 「再確認」(update-core.php?force-check=1) 時はキャッシュを使わない。
		// WordPress 本体は load-update-core.php で更新チェックを行うため、それより前にここで消す。
		$this->maybe_flush_on_force_check();
	}

	public function inject_update( mixed $transient ): mixed {
		return $this->inject( $transient, true );
	}

	public function inject_cached_update( mixed $transient ): mixed {
		return $this->inject( $transient, false );
	}

	private function inject( mixed $transient, bool $allow_fetch ): mixed {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}

		$remote = $this->remote_version( $allow_fetch );
		if ( null === $remote && ! $allow_fetch
			&& ( isset( $transient->response[ $this->basename ] ) || isset( $transient->no_update[ $this->basename ] ) ) ) {
			return $transient; // 判定材料が無いので既存の情報を維持。
		}

		$transient->response  = is_array( $transient->response ?? null ) ? $transient->response : array();
		$transient->no_update = is_array( $transient->no_update ?? null ) ? $transient->no_update : array();
		$item                 = (object) array(
			'id'           => $this->basename,
			'slug'         => $this->slug,
			'plugin'       => $this->basename,
			'new_version'  => $remote ?? VERSION,
			'url'          => self::HOMEPAGE,
			'package'      => self::PACKAGE,
			'requires_php' => '8.3',
		);

		if ( null !== $remote && version_compare( $remote, VERSION, '>' ) ) {
			$transient->response[ $this->basename ] = $item;
			unset( $transient->no_update[ $this->basename ] );
		} else {
			$transient->no_update[ $this->basename ] = $item;
			unset( $transient->response[ $this->basename ] );
		}
		return $transient;
	}

	/**
	 * プラグイン一覧の「詳細を表示」用。
	 */
	public function plugin_info( mixed $result, mixed $action, mixed $args ): mixed {
		$slug = is_object( $args ) ? ( $args->slug ?? '' ) : ( is_array( $args ) ? ( $args['slug'] ?? '' ) : '' );
		if ( 'plugin_information' !== $action || $slug !== $this->slug ) {
			return $result;
		}
		return (object) array(
			'name'          => 'Kaminari Autoload Assets Admin',
			'slug'          => $this->slug,
			'version'       => $this->remote_version() ?? VERSION,
			'requires_php'  => '8.3',
			'homepage'      => self::HOMEPAGE,
			'download_link' => self::PACKAGE,
			'sections'      => array(
				'description' => 'テーマフォルダ内の css / js を、表示中の管理画面に応じて自動で読み込みます。',
				'changelog'   => '変更履歴は GitHub リポジトリのコミット履歴を参照してください。',
			),
		);
	}

	/**
	 * GitHub の zip は "{repo}-{branch}/" に展開されるため、プラグインのフォルダ名に直す。
	 *
	 * @param string|\WP_Error     $source
	 * @param string               $remote_source
	 * @param \WP_Upgrader         $upgrader
	 * @param array<string, mixed> $hook_extra
	 * @return string|\WP_Error
	 */
	public function fix_source_dir( mixed $source, mixed $remote_source, mixed $upgrader, mixed $hook_extra = array() ): mixed {
		if ( ! is_string( $source ) || ( $hook_extra['plugin'] ?? '' ) !== $this->basename ) {
			return $source;
		}

		global $wp_filesystem;
		$desired = trailingslashit( (string) $remote_source ) . $this->slug . '/';
		if ( untrailingslashit( $source ) === untrailingslashit( $desired ) ) {
			return $source;
		}
		if ( $wp_filesystem && $wp_filesystem->move( $source, $desired, true ) ) {
			return $desired;
		}
		return new \WP_Error( 'kaminari_autoload_assets_admin_rename_failed', '更新パッケージのフォルダ名を変更できませんでした。' );
	}

	public function flush(): void {
		delete_site_transient( self::TRANSIENT );
	}

	public function maybe_flush_on_force_check(): void {
		if ( is_admin() && 'update-core.php' === ( $GLOBALS['pagenow'] ?? '' )
			&& isset( $_GET['force-check'] ) && current_user_can( 'update_plugins' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$this->flush();
		}
	}

	/**
	 * main ブランチ上のバージョン。取得できなければ null。結果は 6 時間キャッシュする。
	 */
	private function remote_version( bool $allow_fetch = true ): ?string {
		$cached = get_site_transient( self::TRANSIENT );
		if ( is_array( $cached ) && array_key_exists( 'version', $cached ) ) {
			return $cached['version'];
		}
		if ( ! $allow_fetch ) {
			return null;
		}

		$response = wp_remote_get( self::RAW_BASE . rawurlencode( basename( PLUGIN_FILE ) ), array( 'timeout' => 10 ) );

		$version = null;
		if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
			if ( preg_match( '/^[\s\*#@]*Version:\s*([0-9][0-9A-Za-z.\-+]*)/mi', wp_remote_retrieve_body( $response ), $m ) ) {
				$version = $m[1];
			}
		}

		// 失敗時は短めにキャッシュして GitHub に問い合わせすぎないようにする。
		set_site_transient( self::TRANSIENT, array( 'version' => $version ), null === $version ? HOUR_IN_SECONDS : 6 * HOUR_IN_SECONDS );
		return $version;
	}
}
