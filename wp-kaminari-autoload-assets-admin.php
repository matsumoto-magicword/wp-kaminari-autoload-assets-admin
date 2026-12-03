<?php
/**
 * Plugin Name:       Kaminari Autoload Assets Admin
 * Plugin URI:        https://kaminarimagazine.com/
 * Description:       テーマフォルダ内の css / js を、表示中の管理画面に応じて自動で読み込みます。投稿タイプ別のエディタ用 css にも対応。
 * Version:           1.0.0
 * Requires PHP:      8.3
 * Author:            Kaminari
 * Author URI:        https://kaminarimagazine.com/
 * License:           GPL-2.0-or-later
 * Text Domain:       wp-kaminari-autoload-assets-admin
 * Update URI:        https://github.com/matsumoto-magicword/wp-kaminari-autoload-assets-admin
 */

declare(strict_types=1);

namespace Kaminari\AutoloadAssetsAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const VERSION     = '1.0.0';
const PLUGIN_FILE = __FILE__;
const OPTION_NAME = 'kaminari_autoload_assets_admin';

if ( version_compare( PHP_VERSION, '8.3', '<' ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			echo '<div class="notice notice-error"><p>Kaminari Autoload Assets Admin は PHP 8.3 以上が必要です。</p></div>';
		}
	);
	return;
}

require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-locator.php';
require_once __DIR__ . '/includes/class-debug-log.php';
require_once __DIR__ . '/includes/class-asset-loader.php';
require_once __DIR__ . '/includes/class-editor-style.php';
require_once __DIR__ . '/includes/class-admin.php';
require_once __DIR__ . '/includes/class-updater.php';

add_action(
	'plugins_loaded',
	static function (): void {
		$settings = new Settings();

		// 更新チェックは cron からも行われるため、常に登録する。
		( new Updater() )->register();

		// css / js の読み込みは管理画面の通常のページ表示時のみ（REST API / Ajax / cron では動作しない）。
		if ( ! is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		$locator = new Locator();
		$log     = new Debug_Log( $settings );
		$log->register();
		( new Asset_Loader( $settings, $locator, $log ) )->register();
		( new Editor_Style( $settings, $locator, $log ) )->register();
		( new Admin( $settings ) )->register();
	}
);
