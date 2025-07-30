<?php
/**
 * Plugin Name: UK YouTube API Plugin
 * Plugin URI: https://github.com/yourusername/uk-youtube-api
 * Description: YouTube Data API v3を使用してYouTube動画の情報を取得・表示するためのプラグインです。サムネイル表示、動画埋め込み、動画時間取得などの機能を提供します。
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: uk-youtube-api
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.6
 * Requires PHP: 7.4
 * Network: false
 * Update URI: false
 */

// 直接アクセスを防ぐ
if (!defined('ABSPATH')) {
    exit;
}

// プラグインの定数を定義
define('UK_YOUTUBE_API_VERSION', '1.0.0');
define('UK_YOUTUBE_API_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('UK_YOUTUBE_API_PLUGIN_URL', plugin_dir_url(__FILE__));
define('UK_YOUTUBE_API_PLUGIN_FILE', __FILE__);

/**
 * UK YouTube API Plugin メインクラス
 */
if (!class_exists('UK_YouTube_API_Plugin')) {
    class UK_YouTube_API_Plugin {
        
        /**
         * プラグインのインスタンス
         */
        private static $instance = null;
        
        /**
         * シングルトンパターンでインスタンスを取得
         */
        public static function get_instance() {
            if (null === self::$instance) {
                self::$instance = new self();
            }
            return self::$instance;
        }
        
        /**
         * コンストラクタ
         */
        private function __construct() {
            add_action('init', array($this, 'init'));
            register_activation_hook(__FILE__, array($this, 'activate'));
            register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        }
        
        /**
         * プラグインの初期化
         */
        public function init() {
            // 言語ファイルの読み込み
            load_plugin_textdomain('uk-youtube-api', false, dirname(plugin_basename(__FILE__)) . '/languages/');
            
            // 必要なファイルをインクルード
            $this->include_files();
            
            // 管理画面のフック
            if (is_admin()) {
                add_action('admin_enqueue_scripts', array($this, 'admin_scripts'));
            }
            
            // フロントエンドのフック
            add_action('wp_enqueue_scripts', array($this, 'frontend_scripts'));
        }
        
        /**
         * 必要なファイルをインクルード
         */
        private function include_files() {
            require_once UK_YOUTUBE_API_PLUGIN_DIR . 'includes/youtube-functions.php';
            require_once UK_YOUTUBE_API_PLUGIN_DIR . 'includes/admin-settings.php';
            require_once UK_YOUTUBE_API_PLUGIN_DIR . 'includes/shortcodes.php';
        }
        
        /**
         * 管理画面用のスクリプトとスタイル
         */
        public function admin_scripts($hook) {
            // YouTube設定ページでのみ読み込み
            if ($hook === 'settings_page_youtube-api-settings') {
                wp_enqueue_script('jquery');
                wp_enqueue_style(
                    'uk-youtube-api-admin',
                    UK_YOUTUBE_API_PLUGIN_URL . 'assets/css/admin.css',
                    array(),
                    UK_YOUTUBE_API_VERSION
                );
            }
        }
        
        /**
         * フロントエンド用のスクリプトとスタイル
         */
        public function frontend_scripts() {
            wp_enqueue_style(
                'uk-youtube-api-frontend',
                UK_YOUTUBE_API_PLUGIN_URL . 'assets/css/frontend.css',
                array(),
                UK_YOUTUBE_API_VERSION
            );
        }
        
        /**
         * プラグイン有効化時の処理
         */
        public function activate() {
            // デフォルト設定を保存
            if (!get_option('youtube_api_key')) {
                add_option('youtube_api_key', '');
            }
            
            // バージョンを保存
            update_option('uk_youtube_api_version', UK_YOUTUBE_API_VERSION);
            
            // 必要に応じてデータベーステーブルを作成
            $this->create_tables();
            
            // リライトルールをフラッシュ
            flush_rewrite_rules();
        }
        
        /**
         * プラグイン無効化時の処理
         */
        public function deactivate() {
            // キャッシュをクリア
            $this->clear_cache();
            
            // リライトルールをフラッシュ
            flush_rewrite_rules();
        }
        
        /**
         * データベーステーブルの作成
         */
        private function create_tables() {
            global $wpdb;
            
            $table_name = $wpdb->prefix . 'youtube_api_cache';
            
            $charset_collate = $wpdb->get_charset_collate();
            
            $sql = "CREATE TABLE $table_name (
                id mediumint(9) NOT NULL AUTO_INCREMENT,
                video_id varchar(20) NOT NULL,
                data longtext NOT NULL,
                expires datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY video_id (video_id),
                KEY expires (expires)
            ) $charset_collate;";
            
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            dbDelta($sql);
        }
        
        /**
         * キャッシュのクリア
         */
        private function clear_cache() {
            // トランジェントキャッシュをクリア
            global $wpdb;
            
            $wpdb->query(
                "DELETE FROM {$wpdb->options} 
                 WHERE option_name LIKE '_transient_youtube_%' 
                 OR option_name LIKE '_transient_timeout_youtube_%'"
            );
        }
        
        /**
         * プラグインのアンインストール時の処理
         */
        public static function uninstall() {
            // 設定を削除
            delete_option('youtube_api_key');
            delete_option('uk_youtube_api_version');
            
            // キャッシュテーブルを削除
            global $wpdb;
            $table_name = $wpdb->prefix . 'youtube_api_cache';
            $wpdb->query("DROP TABLE IF EXISTS $table_name");
            
            // トランジェントキャッシュをクリア
            $wpdb->query(
                "DELETE FROM {$wpdb->options} 
                 WHERE option_name LIKE '_transient_youtube_%' 
                 OR option_name LIKE '_transient_timeout_youtube_%'"
            );
        }
    }
}

// アンインストール時の処理を登録
register_uninstall_hook(__FILE__, array('UK_YouTube_API_Plugin', 'uninstall'));

// プラグインを初期化
if (class_exists('UK_YouTube_API_Plugin')) {
    UK_YouTube_API_Plugin::get_instance();
}
