<?php

if (!defined('ABSPATH')) {
    exit;
}

class WP_AIRAGCHAT_Ingestor {
    public static function init(): void {
        add_action('save_post', [self::class, 'handle_save_post'], 10, 3);
    }

    public static function handle_save_post($post_id, $post, $update): void {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (!$post || !is_object($post)) {
            return;
        }
        if ($post->post_status !== 'publish') {
            return;
        }
        if (wp_is_post_revision($post_id)) {
            return;
        }

        $allowed = self::get_allowed_post_types();
        if (!in_array($post->post_type, $allowed, true)) {
            return;
        }

        $text = self::clean_content((string)$post->post_content);
        if ($text === '') {
            return;
        }

        $chunk_size = WP_AIRAGCHAT_Options::get_int('chunk_size');
        $overlap = WP_AIRAGCHAT_Options::get_int('chunk_overlap');

        $chunks = self::smart_chunking($text, $chunk_size, $overlap);

        foreach ($chunks as $index => $chunk_text) {
            $vector = WP_AIRAGCHAT_Ollama::embedding($chunk_text);
            if ($vector) {
                WP_AIRAGCHAT_Qdrant::upsert((int)$post_id, (int)$index, $chunk_text, $vector);
            }
        }
    }

    private static function get_allowed_post_types(): array {
        $raw = WP_AIRAGCHAT_Options::get_string('allowed_post_types');
        $parts = array_filter(array_map('trim', explode(',', $raw)));
        if (empty($parts)) {
            return ['post', 'page'];
        }
        return array_values(array_unique($parts));
    }

    private static function smart_chunking(string $text, int $chunk_size, int $overlap): array {
        $text = trim($text);
        $length = strlen($text);

        if ($length <= $chunk_size) {
            return [$text];
        }

        $chunks = [];
        $start = 0;

        while ($start < $length) {
            $end = $start + $chunk_size;

            if ($end < $length) {
                $slice = substr($text, $start, $chunk_size);
                $break_point = strrpos($slice, ' ');
                if ($break_point !== false) {
                    $end = $start + $break_point;
                }
            }

            $chunk = substr($text, $start, $end - $start);
            $chunk = trim($chunk);
            if ($chunk !== '') {
                $chunks[] = $chunk;
            }

            $start = max(0, $end - $overlap);
            if ($end >= $length) {
                break;
            }
        }

        return $chunks;
    }

    private static function clean_content(string $content): string {
        $content = strip_shortcodes($content);
        $content = wp_strip_all_tags($content);
        return trim($content);
    }
}
