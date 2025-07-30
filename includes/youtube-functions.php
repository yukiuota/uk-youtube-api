<?php
/**
 * YouTube関連の関数
 *
 * @package UK_YouTube_API
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * YouTubeのAPI Keyを設定
 * 
 * 注意: 実際のAPIキーはWordPressの管理画面から設定できるようにするのがベストプラクティスです
 */
if (!function_exists('uk_youtube_get_api_key')) {
    function uk_youtube_get_api_key() {
        // 管理画面で設定したAPIキーを取得する
        $api_key = get_option('youtube_api_key');
        
        if (!empty($api_key)) {
            return $api_key;
        }
        
        // WordPressの定数として定義されている場合（wp-config.phpなどで定義）
        if (defined('YOUTUBE_API_KEY')) {
            return YOUTUBE_API_KEY;
        }
        
        return '';
    }
}

/**
 * YouTube動画IDからサムネイル画像URLを取得
 *
 * @param string $video_id YouTube動画ID
 * @param string $size サムネイルサイズ（default, medium, high, standard, maxres）
 * @return string サムネイル画像のURL
 */
if (!function_exists('uk_youtube_get_thumbnail')) {
    function uk_youtube_get_thumbnail($video_id, $size = 'high') {
        $sizes = [
            'default' => 'default',
            'medium' => 'mqdefault',
            'high' => 'hqdefault',
            'standard' => 'sddefault',
            'maxres' => 'maxresdefault'
        ];
        
        $thumbnail_size = isset($sizes[$size]) ? $sizes[$size] : 'hqdefault';
        return "https://img.youtube.com/vi/{$video_id}/{$thumbnail_size}.jpg";
    }
}

/**
 * YouTube動画の埋め込みHTMLを生成
 *
 * @param string $video_id YouTube動画ID
 * @param int $width 幅
 * @param int $height 高さ
 * @param array $params 追加パラメータ
 * @return string 埋め込みHTML
 */
if (!function_exists('uk_youtube_get_embed')) {
    function uk_youtube_get_embed($video_id, $width = 560, $height = 315, $params = []) {
        $default_params = [
            'rel' => 0,           // 関連動画を表示しない
            'showinfo' => 0,      // タイトル・アップロード者を表示しない
            'controls' => 1,      // コントロールを表示する
            'autoplay' => 0,      // 自動再生しない
            'mute' => 0,          // ミュートしない
        ];
        
        $params = array_merge($default_params, $params);
        $query_string = http_build_query($params);
        
        return '<div class="youtube-video-container">
            <iframe width="' . esc_attr($width) . '" height="' . esc_attr($height) . '" 
                src="https://www.youtube.com/embed/' . esc_attr($video_id) . '?' . $query_string . '" 
                frameborder="0" allowfullscreen></iframe>
        </div>';
    }
}

/**
 * YouTube動画の時間（長さ）を取得
 *
 * @param string $video_id YouTube動画ID
 * @param bool $formatted 整形された時間形式で返すか（HH:MM:SS）
 * @return string|int|bool 動画時間（秒数または整形された文字列）、エラー時はfalse
 */
if (!function_exists('uk_youtube_get_video_duration')) {
    function uk_youtube_get_video_duration($video_id, $formatted = true) {
        $api_key = uk_youtube_get_api_key();
        
        if (empty($api_key)) {
            return false;
        }
        
        // キャッシュキーを設定
        $cache_key = 'youtube_duration_' . $video_id;
        
        // キャッシュから取得を試みる
        $duration = get_transient($cache_key);
        
        if ($duration === false) {
            // APIエンドポイントを構築
            $api_url = "https://www.googleapis.com/youtube/v3/videos?id={$video_id}&part=contentDetails&key={$api_key}";
            
            // APIリクエスト
            $response = wp_remote_get($api_url);
            
            if (is_wp_error($response)) {
                return false;
            }
            
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            if (!isset($data['items'][0]['contentDetails']['duration'])) {
                return false;
            }
            
            // ISO 8601形式の時間をパース
            $duration_str = $data['items'][0]['contentDetails']['duration'];
            
            // PT1H30M15S のような形式から秒数を計算
            $interval = new DateInterval($duration_str);
            $seconds = ($interval->h * 3600) + ($interval->i * 60) + $interval->s;
            
            // キャッシュに保存（1週間）
            set_transient($cache_key, $seconds, 7 * DAY_IN_SECONDS);
            
            $duration = $seconds;
        }
        
        if ($formatted) {
            return uk_youtube_format_duration($duration);
        }
        
        return $duration;
    }
}

/**
 * 秒数を時間形式（HH:MM:SS）に変換
 *
 * @param int $seconds 秒数
 * @return string 時間形式
 */
if (!function_exists('uk_youtube_format_duration')) {
    function uk_youtube_format_duration($seconds) {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $seconds = $seconds % 60;
        
        if ($hours > 0) {
            return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
        } else {
            return sprintf('%02d:%02d', $minutes, $seconds);
        }
    }
}

/**
 * YouTube動画情報を一括取得
 *
 * @param string $video_id YouTube動画ID
 * @return array|bool 動画情報の配列、エラー時はfalse
 */
if (!function_exists('uk_youtube_get_video_info')) {
    function uk_youtube_get_video_info($video_id) {
        $api_key = uk_youtube_get_api_key();
        
        if (empty($api_key)) {
            return false;
        }
        
        // キャッシュキーを設定
        $cache_key = 'youtube_info_' . $video_id;
        
        // キャッシュから取得を試みる
        $video_info = get_transient($cache_key);
        
        if ($video_info === false) {
            // APIエンドポイントを構築
            $api_url = "https://www.googleapis.com/youtube/v3/videos?id={$video_id}&part=snippet,contentDetails,statistics&key={$api_key}";
            
            // APIリクエスト
            $response = wp_remote_get($api_url);
            
            if (is_wp_error($response)) {
                return false;
            }
            
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            if (!isset($data['items'][0])) {
                return false;
            }
            
            $item = $data['items'][0];
            
            // 必要な情報を抽出
            $video_info = [
                'title' => $item['snippet']['title'] ?? '',
                'description' => $item['snippet']['description'] ?? '',
                'published_at' => $item['snippet']['publishedAt'] ?? '',
                'channel_title' => $item['snippet']['channelTitle'] ?? '',
                'channel_id' => $item['snippet']['channelId'] ?? '',
                'thumbnails' => $item['snippet']['thumbnails'] ?? [],
                'duration_iso' => $item['contentDetails']['duration'] ?? '',
                'duration_seconds' => 0,
                'view_count' => $item['statistics']['viewCount'] ?? 0,
                'like_count' => $item['statistics']['likeCount'] ?? 0,
                'comment_count' => $item['statistics']['commentCount'] ?? 0,
            ];
            
            // ISO 8601形式の時間を秒数に変換
            if (!empty($video_info['duration_iso'])) {
                try {
                    $interval = new DateInterval($video_info['duration_iso']);
                    $video_info['duration_seconds'] = ($interval->h * 3600) + ($interval->i * 60) + $interval->s;
                    $video_info['duration_formatted'] = uk_youtube_format_duration($video_info['duration_seconds']);
                } catch (Exception $e) {
                    $video_info['duration_seconds'] = 0;
                    $video_info['duration_formatted'] = '00:00';
                }
            }
            
            // キャッシュに保存（1日）
            set_transient($cache_key, $video_info, DAY_IN_SECONDS);
        }
        
        return $video_info;
    }
}

/**
 * YouTubeのURLから動画IDを抽出
 *
 * @param string $url YouTube動画URL
 * @return string|bool 動画ID、見つからない場合はfalse
 */
if (!function_exists('uk_youtube_extract_id')) {
    function uk_youtube_extract_id($url) {
        $pattern = '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i';
        
        if (preg_match($pattern, $url, $matches)) {
            return $matches[1];
        }
        
        return false;
    }
}
