<?php
/**
 * Uninstall script for UK YouTube API Plugin
 *
 * @package UK_YouTube_API
 */

// アンインストール時以外は実行しない
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// 設定オプションを削除
delete_option('youtube_api_key');
delete_option('uk_youtube_api_version');

// キャッシュテーブルを削除
global $wpdb;
$table_name = $wpdb->prefix . 'youtube_api_cache';
$wpdb->query("DROP TABLE IF EXISTS $table_name");

// トランジェントキャッシュを削除
$wpdb->query(
    "DELETE FROM {$wpdb->options} 
     WHERE option_name LIKE '_transient_youtube_%' 
     OR option_name LIKE '_transient_timeout_youtube_%'"
);

// プラグインのメタデータを削除
delete_metadata('user', 0, 'youtube_api_settings', '', true);
