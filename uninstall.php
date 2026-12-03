<?php
/**
 * アンインストール時に設定を削除する。
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'kaminari_autoload_assets_admin' );
delete_site_transient( 'kaminari_autoload_assets_admin_remote_version' );
