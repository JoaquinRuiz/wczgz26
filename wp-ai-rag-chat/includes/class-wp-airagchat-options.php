<?php

if (!defined('ABSPATH')) {
    exit;
}

class WP_AIRAGCHAT_Options {
    public static function get_all(): array {
        $defaults = [
            'ollama_api' => WP_AIRAGCHAT_DEFAULT_OLLAMA_API,
            'qdrant_url' => WP_AIRAGCHAT_DEFAULT_QDRANT_URL,
            'collection' => WP_AIRAGCHAT_DEFAULT_COLLECTION,
            'chat_model' => WP_AIRAGCHAT_DEFAULT_CHAT_MODEL,
            'embed_model' => WP_AIRAGCHAT_DEFAULT_EMBED_MODEL,
            'top_k' => WP_AIRAGCHAT_DEFAULT_TOP_K,
            'min_score' => WP_AIRAGCHAT_DEFAULT_MIN_SCORE,
            'temperature' => WP_AIRAGCHAT_DEFAULT_TEMPERATURE,
            'chunk_size' => WP_AIRAGCHAT_DEFAULT_CHUNK_SIZE,
            'chunk_overlap' => WP_AIRAGCHAT_DEFAULT_CHUNK_OVERLAP,
            'allowed_post_types' => WP_AIRAGCHAT_DEFAULT_ALLOWED_POST_TYPES,
            'rate_limit_max' => WP_AIRAGCHAT_DEFAULT_RATE_LIMIT_MAX,
            'rate_limit_window' => WP_AIRAGCHAT_DEFAULT_RATE_LIMIT_WINDOW,
        ];

        $stored = get_option(WP_AIRAGCHAT_OPTION_KEY);
        if (!is_array($stored)) {
            $stored = [];
        }

        return array_merge($defaults, $stored);
    }

    public static function get_string(string $key): string {
        $opts = self::get_all();
        return isset($opts[$key]) ? (string)$opts[$key] : '';
    }

    public static function get_int(string $key): int {
        $opts = self::get_all();
        return isset($opts[$key]) ? (int)$opts[$key] : 0;
    }

    public static function get_float(string $key): float {
        $opts = self::get_all();
        return isset($opts[$key]) ? (float)$opts[$key] : 0.0;
    }

    public static function set_defaults_if_missing(): void {
        $stored = get_option(WP_AIRAGCHAT_OPTION_KEY);
        if (is_array($stored)) {
            return;
        }

        update_option(WP_AIRAGCHAT_OPTION_KEY, self::get_all(), false);
    }

    public static function sanitize_options($raw): array {
        $raw = is_array($raw) ? $raw : [];

        $out = [];
        $out['ollama_api'] = esc_url_raw((string)($raw['ollama_api'] ?? WP_AIRAGCHAT_DEFAULT_OLLAMA_API));
        $out['qdrant_url'] = esc_url_raw((string)($raw['qdrant_url'] ?? WP_AIRAGCHAT_DEFAULT_QDRANT_URL));
        $out['collection'] = sanitize_text_field((string)($raw['collection'] ?? WP_AIRAGCHAT_DEFAULT_COLLECTION));
        $out['chat_model'] = sanitize_text_field((string)($raw['chat_model'] ?? WP_AIRAGCHAT_DEFAULT_CHAT_MODEL));
        $out['embed_model'] = sanitize_text_field((string)($raw['embed_model'] ?? WP_AIRAGCHAT_DEFAULT_EMBED_MODEL));

        $out['top_k'] = max(1, (int)($raw['top_k'] ?? WP_AIRAGCHAT_DEFAULT_TOP_K));
        $out['min_score'] = min(1.0, max(0.0, (float)($raw['min_score'] ?? WP_AIRAGCHAT_DEFAULT_MIN_SCORE)));
        $out['temperature'] = min(2.0, max(0.0, (float)($raw['temperature'] ?? WP_AIRAGCHAT_DEFAULT_TEMPERATURE)));

        $out['chunk_size'] = max(100, (int)($raw['chunk_size'] ?? WP_AIRAGCHAT_DEFAULT_CHUNK_SIZE));
        $out['chunk_overlap'] = max(0, (int)($raw['chunk_overlap'] ?? WP_AIRAGCHAT_DEFAULT_CHUNK_OVERLAP));

        $out['allowed_post_types'] = sanitize_text_field((string)($raw['allowed_post_types'] ?? WP_AIRAGCHAT_DEFAULT_ALLOWED_POST_TYPES));

        $out['rate_limit_max'] = max(1, (int)($raw['rate_limit_max'] ?? WP_AIRAGCHAT_DEFAULT_RATE_LIMIT_MAX));
        $out['rate_limit_window'] = max(10, (int)($raw['rate_limit_window'] ?? WP_AIRAGCHAT_DEFAULT_RATE_LIMIT_WINDOW));

        return $out;
    }
}
