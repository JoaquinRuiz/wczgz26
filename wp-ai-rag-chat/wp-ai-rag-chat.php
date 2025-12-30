<?php
/**
 * Plugin Name: WP AI RAG Chat (Local)
 * Description: Local RAG chat for WordPress using Ollama + Qdrant (Docker).
 * Version: 0.1.0
 * Author: 
 */

if (!defined('ABSPATH')) {
    exit;
}

define('WP_AIRAGCHAT_VERSION', '0.1.0');
define('WP_AIRAGCHAT_PLUGIN_FILE', __FILE__);
define('WP_AIRAGCHAT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WP_AIRAGCHAT_PLUGIN_URL', plugin_dir_url(__FILE__));

define('WP_AIRAGCHAT_OPTION_KEY', 'wp_airagchat_options');

define('WP_AIRAGCHAT_REST_NAMESPACE', 'wp-airag-chat/v1');

define('WP_AIRAGCHAT_DEFAULT_OLLAMA_API', 'http://ollama:11434/api');
define('WP_AIRAGCHAT_DEFAULT_QDRANT_URL', 'http://qdrant:6333');
define('WP_AIRAGCHAT_DEFAULT_COLLECTION', 'wp_posts_knowledge');
define('WP_AIRAGCHAT_DEFAULT_CHAT_MODEL', 'llama3');
define('WP_AIRAGCHAT_DEFAULT_EMBED_MODEL', 'nomic-embed-text');

define('WP_AIRAGCHAT_DEFAULT_TOP_K', 3);
define('WP_AIRAGCHAT_DEFAULT_MIN_SCORE', 0.75);
define('WP_AIRAGCHAT_DEFAULT_TEMPERATURE', 0.1);

define('WP_AIRAGCHAT_DEFAULT_CHUNK_SIZE', 500);
define('WP_AIRAGCHAT_DEFAULT_CHUNK_OVERLAP', 50);

define('WP_AIRAGCHAT_DEFAULT_ALLOWED_POST_TYPES', 'post,page,product');

define('WP_AIRAGCHAT_DEFAULT_RATE_LIMIT_MAX', 30);
define('WP_AIRAGCHAT_DEFAULT_RATE_LIMIT_WINDOW', 300);

require_once WP_AIRAGCHAT_PLUGIN_DIR . 'includes/class-wp-airagchat-options.php';
require_once WP_AIRAGCHAT_PLUGIN_DIR . 'includes/class-wp-airagchat-ollama.php';
require_once WP_AIRAGCHAT_PLUGIN_DIR . 'includes/class-wp-airagchat-qdrant.php';
require_once WP_AIRAGCHAT_PLUGIN_DIR . 'includes/class-wp-airagchat-chat.php';
require_once WP_AIRAGCHAT_PLUGIN_DIR . 'includes/class-wp-airagchat-ingestor.php';
require_once WP_AIRAGCHAT_PLUGIN_DIR . 'includes/class-wp-airagchat-admin.php';

register_activation_hook(__FILE__, ['WP_AIRAGCHAT_Admin', 'on_activate']);

add_action('plugins_loaded', static function () {
    WP_AIRAGCHAT_Chat::init();
    WP_AIRAGCHAT_Ingestor::init();
    WP_AIRAGCHAT_Admin::init();
});
