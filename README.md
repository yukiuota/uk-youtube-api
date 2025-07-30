# UK YouTube API Plugin

YouTube Data API v3を使用してYouTube動画の情報を取得・表示するためのWordPressプラグインです。

## 機能

- YouTube動画のサムネイル表示
- YouTube動画の埋め込み表示
- YouTube動画の再生時間取得
- YouTube動画の詳細情報表示（タイトル、再生回数、高評価数など）
- レスポンシブ対応
- キャッシュ機能（API呼び出しの削減）
- 管理画面でのAPIキー設定
- APIキーのテスト機能

## インストール

1. このプラグインをWordPressの`wp-content/plugins/`ディレクトリにアップロードしてください。
2. WordPressの管理画面からプラグインを有効化してください。
3. 「設定」→「YouTube API設定」から、YouTube Data API v3のAPIキーを設定してください。

## APIキーの取得方法

1. [Google Cloud Console](https://console.cloud.google.com/)にログインし、新しいプロジェクトを作成します。
2. YouTube Data API v3を有効にします。
3. APIキーを作成し、必要に応じて制限を設定します。
4. 作成したAPIキーをプラグインの設定画面に入力します。

詳細な手順は[YouTube Data API公式ドキュメント](https://developers.google.com/youtube/v3/getting-started)を参照してください。

## 使用方法

### ショートコード

#### サムネイル表示
```
[youtube_thumbnail id="動画ID" size="high"]
```
または
```
[youtube_thumbnail url="https://www.youtube.com/watch?v=動画ID"]
```

**パラメータ:**
- `id`: YouTube動画ID
- `url`: YouTube動画URL
- `size`: サムネイルサイズ（default, medium, high, standard, maxres）
- `class`: CSSクラス名
- `alt`: alt属性
- `lazy`: 遅延読み込み（true/false）

#### 動画埋め込み
```
[youtube_embed id="動画ID" width="560" height="315"]
```

**パラメータ:**
- `id`: YouTube動画ID
- `url`: YouTube動画URL
- `width`: 幅（デフォルト: 560）
- `height`: 高さ（デフォルト: 315）
- `autoplay`: 自動再生（0/1）
- `controls`: コントロール表示（0/1）
- `start`: 開始時間（秒）
- `end`: 終了時間（秒）
- `responsive`: レスポンシブ対応（true/false）
- `class`: CSSクラス名

#### 動画時間表示
```
[youtube_duration id="動画ID"]
```

**パラメータ:**
- `id`: YouTube動画ID
- `url`: YouTube動画URL
- `formatted`: 整形された時間形式（true/false）
- `format`: 形式（auto, seconds, minutes, hours）

#### 動画情報表示
```
[youtube_info id="動画ID" show="title,duration,views"]
```

**パラメータ:**
- `id`: YouTube動画ID
- `url`: YouTube動画URL
- `show`: 表示項目（title, duration, views, likes, comments, channel, published）
- `format`: 表示形式（list, inline, custom）
- `separator`: 区切り文字（inline形式の場合）
- `class`: CSSクラス名

### PHP関数

プラグインでは以下のPHP関数も提供しています：

```php
// サムネイルURL取得
$thumbnail_url = get_youtube_thumbnail($video_id, 'high');

// 動画埋め込みHTML生成
$embed_html = get_youtube_embed($video_id, 560, 315);

// 動画時間取得
$duration = get_youtube_video_duration($video_id);

// 動画情報取得
$video_info = get_youtube_video_info($video_id);

// URLから動画ID抽出
$video_id = extract_youtube_id($youtube_url);
```

## カスタマイズ

### CSS

プラグインは以下のCSSクラスを提供しています：

- `.youtube-video-container`: 動画埋め込みコンテナ
- `.youtube-responsive`: レスポンシブ対応コンテナ
- `.youtube-info`: 動画情報表示コンテナ
- `.youtube-title`, `.youtube-duration`, `.youtube-views` など: 各情報項目

### フィルターフック

```php
// APIキーをフィルター
add_filter('uk_youtube_api_key', function($api_key) {
    return $api_key;
});

// キャッシュ期間をフィルター
add_filter('uk_youtube_cache_duration', function($duration) {
    return $duration; // 秒数
});
```

## 要件

- WordPress 5.0以上
- PHP 7.4以上
- YouTube Data API v3のAPIキー

## ライセンス

GPL v2

## サポート

バグ報告や機能要望は、GitHubのissueページにお願いします。

## 更新履歴

### 1.0.0
- 初回リリース
- 基本的なYouTube API機能を実装
- ショートコード機能
- 管理画面設定
- キャッシュ機能
