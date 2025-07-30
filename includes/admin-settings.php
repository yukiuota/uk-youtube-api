<?php
/**
 * 管理画面設定
 *
 * @package UK_YouTube_API
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * YouTube設定ページを追加
 */
if (!function_exists('uk_youtube_settings_menu')) {
    function uk_youtube_settings_menu() {
        add_submenu_page(
            'options-general.php',      // 親ページのスラッグ（設定メニュー）
            __('YouTube API設定', 'uk-youtube-api'),          // ページタイトル
            __('YouTube API設定', 'uk-youtube-api'),          // メニュータイトル
            'manage_options',           // 必要な権限
            'youtube-api-settings',     // ページスラッグ
            'uk_youtube_settings_page'     // コールバック関数
        );
    }
    add_action('admin_menu', 'uk_youtube_settings_menu');
}

/**
 * 設定ページのコンテンツ
 */
if (!function_exists('uk_youtube_settings_page')) {
    function uk_youtube_settings_page() {
    ?>
    <div class="wrap">
        <h1><?php _e('YouTube API設定', 'uk-youtube-api'); ?></h1>

        <form method="post" action="options.php">
            <?php
            settings_fields('youtube_api_options');
            do_settings_sections('youtube-api-settings');
            submit_button(__('設定を保存', 'uk-youtube-api'));
            ?>
        </form>

        <div class="card" style="max-width: 800px; margin-top: 20px; padding: 15px;">
            <h2><?php _e('YouTube APIの使用方法', 'uk-youtube-api'); ?></h2>
            <p><?php _e('このプラグインには、YouTube動画を表示するための以下のショートコードが含まれています：', 'uk-youtube-api'); ?></p>

            <h3><?php _e('サムネイル表示', 'uk-youtube-api'); ?></h3>
            <pre>[youtube_thumbnail id="動画ID" size="high"]</pre>
            <p><?php _e('または', 'uk-youtube-api'); ?></p>
            <pre>[youtube_thumbnail url="https://www.youtube.com/watch?v=動画ID"]</pre>

            <h3><?php _e('動画埋め込み', 'uk-youtube-api'); ?></h3>
            <pre>[youtube_embed id="動画ID" width="560" height="315"]</pre>

            <h3><?php _e('動画時間表示', 'uk-youtube-api'); ?></h3>
            <pre>[youtube_duration id="動画ID"]</pre>

            <h3><?php _e('動画情報表示', 'uk-youtube-api'); ?></h3>
            <pre>[youtube_info id="動画ID" show="title,duration,views"]</pre>

            <h3><?php _e('YouTube APIキーの取得方法', 'uk-youtube-api'); ?></h3>
            <ol>
                <li><?php _e('Google Cloud Consoleにログインし、新しいプロジェクトを作成します。', 'uk-youtube-api'); ?></li>
                <li><?php _e('YouTube Data API v3を有効にします。', 'uk-youtube-api'); ?></li>
                <li><?php _e('APIキーを作成し、必要に応じて制限を設定します。', 'uk-youtube-api'); ?></li>
                <li><?php _e('作成したAPIキーをこのページに入力します。', 'uk-youtube-api'); ?></li>
            </ol>
            <p>
                <?php
                printf(
                    __('詳しい手順は%sYouTube Data API公式ドキュメント%sを参照してください。', 'uk-youtube-api'),
                    '<a href="https://developers.google.com/youtube/v3/getting-started" target="_blank">',
                    '</a>'
                );
                ?>
            </p>

            <h3><?php _e('キャッシュの管理', 'uk-youtube-api'); ?></h3>
            <p><?php _e('このプラグインは、API呼び出しを削減するために動画情報をキャッシュします。', 'uk-youtube-api'); ?></p>
            <button type="button" class="button" id="clear-youtube-cache">
                <?php _e('YouTubeキャッシュをクリア', 'uk-youtube-api'); ?>
            </button>
            <div id="cache-clear-result" style="margin-top: 10px; display: none;"></div>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        $('#clear-youtube-cache').on('click', function() {
            $(this).prop('disabled', true).text('<?php _e('クリア中...', 'uk-youtube-api'); ?>');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'clear_youtube_cache',
                    nonce: '<?php echo wp_create_nonce('clear_youtube_cache'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        $('#cache-clear-result').html('<div class="notice notice-success inline"><p><?php _e('キャッシュをクリアしました。', 'uk-youtube-api'); ?></p></div>').show();
                    } else {
                        $('#cache-clear-result').html('<div class="notice notice-error inline"><p><?php _e('キャッシュのクリアに失敗しました。', 'uk-youtube-api'); ?></p></div>').show();
                    }
                },
                error: function() {
                    $('#cache-clear-result').html('<div class="notice notice-error inline"><p><?php _e('エラーが発生しました。', 'uk-youtube-api'); ?></p></div>').show();
                },
                complete: function() {
                    $('#clear-youtube-cache').prop('disabled', false).text('<?php _e('YouTubeキャッシュをクリア', 'uk-youtube-api'); ?>');
                }
            });
        });
    });
    </script>
    <?php
    }
}

/**
 * 設定の登録
 */
if (!function_exists('uk_youtube_settings_init')) {
    function uk_youtube_settings_init() {
        // 設定グループを登録
        register_setting(
            'youtube_api_options',      // オプショングループ名
            'youtube_api_key',          // オプション名
            [
                'sanitize_callback' => 'sanitize_text_field',
                'default' => '',
            ]
        );
        
        // セクションを追加
        add_settings_section(
            'youtube_api_section',      // セクションID
            __('API設定', 'uk-youtube-api'),                  // タイトル
            'uk_youtube_section_callback', // コールバック関数
            'youtube-api-settings'      // ページスラッグ
        );
        
        // フィールドを追加
        add_settings_field(
            'youtube_api_key',          // フィールドID
            __('YouTube API キー', 'uk-youtube-api'),         // タイトル
            'uk_youtube_api_field_callback', // コールバック関数
            'youtube-api-settings',     // ページスラッグ
            'youtube_api_section'       // セクションID
        );
    }
    add_action('admin_init', 'uk_youtube_settings_init');
}

/**
 * セクションの説明
 */
if (!function_exists('uk_youtube_section_callback')) {
    function uk_youtube_section_callback() {
        echo '<p>' . __('YouTube Data API v3のAPIキーを入力してください。APIキーはYouTube動画の時間や詳細情報を取得するために必要です。', 'uk-youtube-api') . '</p>';
    }
}

/**
 * APIキー入力フィールドの表示
 */
if (!function_exists('uk_youtube_api_field_callback')) {
    function uk_youtube_api_field_callback() {
        $api_key = get_option('youtube_api_key');
    ?>
    <input type="text" id="youtube_api_key" name="youtube_api_key" value="<?php echo esc_attr($api_key); ?>" class="regular-text" />
    <p class="description">
        <?php if (empty($api_key)): ?>
            <span style="color: #d63638;">
                <?php _e('APIキーが設定されていません。YouTubeの動画時間取得などの機能が使用できません。', 'uk-youtube-api'); ?>
            </span>
        <?php else: ?>
            <span style="color: #46b450;">
                <?php _e('APIキーが設定されています。', 'uk-youtube-api'); ?>
            </span>
            <button type="button" class="button" id="test-api-key">
                <?php _e('APIキーをテスト', 'uk-youtube-api'); ?>
            </button>
        <?php endif; ?>
    </p>
    <div id="api-test-result" style="margin-top: 10px; display: none;"></div>

    <script>
    jQuery(document).ready(function($) {
        $('#test-api-key').on('click', function() {
            var apiKey = $('#youtube_api_key').val();
            if (!apiKey) {
                $('#api-test-result').html('<div class="notice notice-error inline"><p><?php _e('APIキーが入力されていません。', 'uk-youtube-api'); ?></p></div>').show();
                return;
            }

            $('#api-test-result').html('<p><?php _e('テスト中...', 'uk-youtube-api'); ?></p>').show();

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'test_youtube_api',
                    api_key: apiKey,
                    nonce: '<?php echo wp_create_nonce('test_youtube_api'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        $('#api-test-result').html('<div class="notice notice-success inline"><p><?php _e('APIキーは有効です！', 'uk-youtube-api'); ?></p></div>');
                    } else {
                        $('#api-test-result').html('<div class="notice notice-error inline"><p><?php _e('APIキーが無効です。エラーメッセージ: ', 'uk-youtube-api'); ?>' + response.data + '</p></div>');
                    }
                },
                error: function() {
                    $('#api-test-result').html('<div class="notice notice-error inline"><p><?php _e('テスト中にエラーが発生しました。', 'uk-youtube-api'); ?></p></div>');
                }
            });
        });
    });
    </script>
    <?php
    }
}

/**
 * APIキーをテストするAJAXハンドラー
 */
if (!function_exists('uk_youtube_test_api_ajax')) {
    function uk_youtube_test_api_ajax() {
    // セキュリティチェック
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'test_youtube_api')) {
        wp_send_json_error(__('セキュリティチェックに失敗しました', 'uk-youtube-api'));
        return;
    }
    
    // 権限チェック
    if (!current_user_can('manage_options')) {
        wp_send_json_error(__('権限がありません', 'uk-youtube-api'));
        return;
    }
    
    // APIキーを取得
    $api_key = isset($_POST['api_key']) ? sanitize_text_field($_POST['api_key']) : '';
    if (empty($api_key)) {
        wp_send_json_error(__('APIキーが入力されていません', 'uk-youtube-api'));
        return;
    }
    
    // YouTubeのAPIをテストするためのサンプル動画ID（YouTubeの公式チャンネルの動画）
    $test_video_id = 'dQw4w9WgXcQ';
    
    // APIリクエスト
    $api_url = "https://www.googleapis.com/youtube/v3/videos?id={$test_video_id}&part=snippet&key={$api_key}";
    $response = wp_remote_get($api_url);
    
    if (is_wp_error($response)) {
        wp_send_json_error($response->get_error_message());
        return;
    }
    
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);
    
    // レスポンスチェック
    if (isset($data['error'])) {
        $error_message = isset($data['error']['message']) ? $data['error']['message'] : __('不明なエラーが発生しました', 'uk-youtube-api');
        wp_send_json_error($error_message);
        return;
    }
    
    if (!isset($data['items']) || empty($data['items'])) {
        wp_send_json_error(__('動画情報を取得できませんでした', 'uk-youtube-api'));
        return;
    }
    
    // 成功
    wp_send_json_success();
    }
}
add_action('wp_ajax_test_youtube_api', 'uk_youtube_test_api_ajax');

/**
 * YouTubeキャッシュをクリアするAJAXハンドラー
 */
if (!function_exists('uk_youtube_clear_cache_ajax')) {
    function uk_youtube_clear_cache_ajax() {
        // セキュリティチェック
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'clear_youtube_cache')) {
            wp_send_json_error(__('セキュリティチェックに失敗しました', 'uk-youtube-api'));
            return;
        }
        
        // 権限チェック
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('権限がありません', 'uk-youtube-api'));
            return;
        }
        
        // トランジェントキャッシュをクリア
        global $wpdb;
        
        $deleted = $wpdb->query(
            "DELETE FROM {$wpdb->options} 
             WHERE option_name LIKE '_transient_youtube_%' 
             OR option_name LIKE '_transient_timeout_youtube_%'"
        );
        
        wp_send_json_success(array('deleted' => $deleted));
    }
}
add_action('wp_ajax_clear_youtube_cache', 'uk_youtube_clear_cache_ajax');
