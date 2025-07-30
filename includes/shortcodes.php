<?php
/**
 * ショートコード機能
 *
 * @package UK_YouTube_API
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * YouTube サムネイル表示ショートコード
 */
function youtube_thumbnail_shortcode($atts) {
    $atts = shortcode_atts([
        'id' => '',
        'url' => '',
        'size' => 'high',
        'class' => '',
        'alt' => '',
        'lazy' => 'true',
    ], $atts, 'youtube_thumbnail');
    
    $video_id = !empty($atts['id']) ? $atts['id'] : uk_youtube_extract_id($atts['url']);
    
    if (!$video_id) {
        return '<!-- ' . __('YouTube動画IDが無効です', 'uk-youtube-api') . ' -->';
    }
    
    $thumbnail_url = uk_youtube_get_thumbnail($video_id, $atts['size']);
    $class = !empty($atts['class']) ? ' class="' . esc_attr($atts['class']) . '"' : '';
    $alt_text = !empty($atts['alt']) ? esc_attr($atts['alt']) : __('YouTube動画サムネイル', 'uk-youtube-api');
    
    // Lazy loading対応
    $loading_attr = filter_var($atts['lazy'], FILTER_VALIDATE_BOOLEAN) ? ' loading="lazy"' : '';
    
    return '<img src="' . esc_url($thumbnail_url) . '"' . $class . ' alt="' . $alt_text . '"' . $loading_attr . ' />';
}
add_shortcode('youtube_thumbnail', 'youtube_thumbnail_shortcode');

/**
 * YouTube 動画埋め込みショートコード
 */
function youtube_embed_shortcode($atts) {
    $atts = shortcode_atts([
        'id' => '',
        'url' => '',
        'width' => 560,
        'height' => 315,
        'autoplay' => 0,
        'controls' => 1,
        'showinfo' => 0,
        'rel' => 0,
        'mute' => 0,
        'start' => 0,
        'end' => 0,
        'class' => '',
        'responsive' => 'true',
    ], $atts, 'youtube_embed');
    
    $video_id = !empty($atts['id']) ? $atts['id'] : uk_youtube_extract_id($atts['url']);
    
    if (!$video_id) {
        return '<!-- ' . __('YouTube動画IDが無効です', 'uk-youtube-api') . ' -->';
    }
    
    $params = [
        'autoplay' => (int)$atts['autoplay'],
        'controls' => (int)$atts['controls'],
        'showinfo' => (int)$atts['showinfo'],
        'rel' => (int)$atts['rel'],
        'mute' => (int)$atts['mute'],
    ];
    
    // 開始時間と終了時間を追加
    if (!empty($atts['start']) && (int)$atts['start'] > 0) {
        $params['start'] = (int)$atts['start'];
    }
    if (!empty($atts['end']) && (int)$atts['end'] > 0) {
        $params['end'] = (int)$atts['end'];
    }
    
    $query_string = http_build_query($params);
    $container_class = 'youtube-video-container';
    
    // レスポンシブ対応
    if (filter_var($atts['responsive'], FILTER_VALIDATE_BOOLEAN)) {
        $container_class .= ' youtube-responsive';
    }
    
    // カスタムクラスを追加
    if (!empty($atts['class'])) {
        $container_class .= ' ' . esc_attr($atts['class']);
    }
    
    return '<div class="' . $container_class . '">
        <iframe width="' . esc_attr($atts['width']) . '" height="' . esc_attr($atts['height']) . '" 
            src="https://www.youtube.com/embed/' . esc_attr($video_id) . '?' . $query_string . '" 
            frameborder="0" allowfullscreen></iframe>
    </div>';
}
add_shortcode('youtube_embed', 'youtube_embed_shortcode');

/**
 * YouTube 動画時間表示ショートコード
 */
function youtube_duration_shortcode($atts) {
    $atts = shortcode_atts([
        'id' => '',
        'url' => '',
        'formatted' => 'true',
        'format' => 'auto', // auto, seconds, minutes, hours
    ], $atts, 'youtube_duration');
    
    $video_id = !empty($atts['id']) ? $atts['id'] : uk_youtube_extract_id($atts['url']);
    
    if (!$video_id) {
        return '<!-- ' . __('YouTube動画IDが無効です', 'uk-youtube-api') . ' -->';
    }
    
    $formatted = filter_var($atts['formatted'], FILTER_VALIDATE_BOOLEAN);
    $duration = uk_youtube_get_video_duration($video_id, $formatted);
    
    if ($duration === false) {
        return '<!-- ' . __('YouTube動画時間の取得に失敗しました', 'uk-youtube-api') . ' -->';
    }
    
    // カスタム形式の処理
    if (!$formatted && $atts['format'] !== 'auto') {
        $seconds = (int)$duration;
        switch ($atts['format']) {
            case 'minutes':
                return round($seconds / 60, 1) . ' ' . __('分', 'uk-youtube-api');
            case 'hours':
                return round($seconds / 3600, 2) . ' ' . __('時間', 'uk-youtube-api');
            case 'seconds':
            default:
                return $seconds . ' ' . __('秒', 'uk-youtube-api');
        }
    }
    
    return $duration;
}
add_shortcode('youtube_duration', 'youtube_duration_shortcode');

/**
 * YouTube 動画情報表示ショートコード
 */
function youtube_info_shortcode($atts) {
    $atts = shortcode_atts([
        'id' => '',
        'url' => '',
        'show' => 'title,duration,views', // カンマ区切りで表示項目を指定
        'format' => 'list', // list, inline, custom
        'separator' => ' | ',
        'class' => '',
    ], $atts, 'youtube_info');
    
    $video_id = !empty($atts['id']) ? $atts['id'] : uk_youtube_extract_id($atts['url']);
    
    if (!$video_id) {
        return '<!-- ' . __('YouTube動画IDが無効です', 'uk-youtube-api') . ' -->';
    }
    
    $video_info = uk_youtube_get_video_info($video_id);
    
    if ($video_info === false) {
        return '<!-- ' . __('YouTube動画情報の取得に失敗しました', 'uk-youtube-api') . ' -->';
    }
    
    $show_items = array_map('trim', explode(',', $atts['show']));
    $output_items = [];
    
    foreach ($show_items as $item) {
        switch ($item) {
            case 'title':
                if (!empty($video_info['title'])) {
                    $output_items[] = '<span class="youtube-title">' . esc_html($video_info['title']) . '</span>';
                }
                break;
            case 'duration':
                if (!empty($video_info['duration_formatted'])) {
                    $output_items[] = '<span class="youtube-duration">' . __('時間: ', 'uk-youtube-api') . esc_html($video_info['duration_formatted']) . '</span>';
                }
                break;
            case 'views':
                if (!empty($video_info['view_count'])) {
                    $view_count = number_format($video_info['view_count']);
                    $output_items[] = '<span class="youtube-views">' . __('再生回数: ', 'uk-youtube-api') . esc_html($view_count) . '</span>';
                }
                break;
            case 'likes':
                if (!empty($video_info['like_count'])) {
                    $like_count = number_format($video_info['like_count']);
                    $output_items[] = '<span class="youtube-likes">' . __('高評価: ', 'uk-youtube-api') . esc_html($like_count) . '</span>';
                }
                break;
            case 'comments':
                if (!empty($video_info['comment_count'])) {
                    $comment_count = number_format($video_info['comment_count']);
                    $output_items[] = '<span class="youtube-comments">' . __('コメント: ', 'uk-youtube-api') . esc_html($comment_count) . '</span>';
                }
                break;
            case 'channel':
                if (!empty($video_info['channel_title'])) {
                    $output_items[] = '<span class="youtube-channel">' . __('チャンネル: ', 'uk-youtube-api') . esc_html($video_info['channel_title']) . '</span>';
                }
                break;
            case 'published':
                if (!empty($video_info['published_at'])) {
                    $published_date = date_i18n(get_option('date_format'), strtotime($video_info['published_at']));
                    $output_items[] = '<span class="youtube-published">' . __('公開日: ', 'uk-youtube-api') . esc_html($published_date) . '</span>';
                }
                break;
        }
    }
    
    if (empty($output_items)) {
        return '<!-- ' . __('表示する情報がありません', 'uk-youtube-api') . ' -->';
    }
    
    $container_class = 'youtube-info';
    if (!empty($atts['class'])) {
        $container_class .= ' ' . esc_attr($atts['class']);
    }
    
    // 出力形式に応じてHTMLを生成
    switch ($atts['format']) {
        case 'list':
            return '<div class="' . $container_class . '"><ul><li>' . implode('</li><li>', $output_items) . '</li></ul></div>';
        case 'inline':
            return '<span class="' . $container_class . '">' . implode(esc_html($atts['separator']), $output_items) . '</span>';
        case 'custom':
        default:
            return '<div class="' . $container_class . '">' . implode('', $output_items) . '</div>';
    }
}
add_shortcode('youtube_info', 'youtube_info_shortcode');

/**
 * YouTube プレイリスト情報表示ショートコード（将来の拡張用）
 */
function youtube_playlist_shortcode($atts) {
    $atts = shortcode_atts([
        'id' => '',
        'url' => '',
        'max_results' => 10,
        'show_thumbnails' => 'true',
        'thumbnail_size' => 'medium',
    ], $atts, 'youtube_playlist');
    
    // 現在は基本的な実装のみ
    return '<!-- ' . __('プレイリスト機能は今後のバージョンで実装予定です', 'uk-youtube-api') . ' -->';
}
add_shortcode('youtube_playlist', 'youtube_playlist_shortcode');
