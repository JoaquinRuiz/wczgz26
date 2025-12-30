<?php

if (!defined('ABSPATH')) {
    exit;
}

class WP_AIRAGCHAT_Qdrant {
    public static function search(array $vector): array {
        $url = rtrim(WP_AIRAGCHAT_Options::get_string('qdrant_url'), '/');
        $collection = WP_AIRAGCHAT_Options::get_string('collection');
        $top_k = WP_AIRAGCHAT_Options::get_int('top_k');
        $min_score = WP_AIRAGCHAT_Options::get_float('min_score');

        self::ensure_collection(count($vector));

        $response = wp_remote_post($url . '/collections/' . rawurlencode($collection) . '/points/search', [
            'headers' => ['Content-Type' => 'application/json'],
            'body' => wp_json_encode([
                'vector' => $vector,
                'limit' => $top_k,
                'with_payload' => true,
            ]),
            'timeout' => 15,
        ]);

        if (is_wp_error($response)) {
            return [];
        }

        $results = json_decode(wp_remote_retrieve_body($response), true);
        $chunks = [];

        if (!empty($results['result']) && is_array($results['result'])) {
            foreach ($results['result'] as $match) {
                $score = isset($match['score']) ? (float)$match['score'] : 0.0;
                $text = $match['payload']['text'] ?? null;
                if ($text && $score >= $min_score) {
                    $chunks[] = (string)$text;
                }
            }
        }

        return $chunks;
    }

    public static function upsert(int $post_id, int $chunk_index, string $text, array $vector): void {
        $url = rtrim(WP_AIRAGCHAT_Options::get_string('qdrant_url'), '/');
        $collection = WP_AIRAGCHAT_Options::get_string('collection');

        self::ensure_collection(count($vector));

        $point_id = (int)($post_id . sprintf('%03d', $chunk_index));

        $payload = [
            'points' => [
                [
                    'id' => $point_id,
                    'vector' => $vector,
                    'payload' => [
                        'post_id' => $post_id,
                        'text' => $text,
                        'url' => get_permalink($post_id),
                    ],
                ],
            ],
        ];

        wp_remote_request($url . '/collections/' . rawurlencode($collection) . '/points?wait=true', [
            'method' => 'PUT',
            'headers' => ['Content-Type' => 'application/json'],
            'body' => wp_json_encode($payload),
            'timeout' => 15,
        ]);
    }

    private static function ensure_collection(int $vector_size): void {
        if ($vector_size <= 0) {
            return;
        }

        $url = rtrim(WP_AIRAGCHAT_Options::get_string('qdrant_url'), '/');
        $collection = WP_AIRAGCHAT_Options::get_string('collection');

        $check = wp_remote_get($url . '/collections/' . rawurlencode($collection), [
            'timeout' => 10,
        ]);

        if (!is_wp_error($check)) {
            $status = (int)wp_remote_retrieve_response_code($check);
            if ($status >= 200 && $status < 300) {
                return;
            }
        }

        $create_body = [
            'vectors' => [
                'size' => $vector_size,
                'distance' => 'Cosine',
            ],
        ];

        wp_remote_request($url . '/collections/' . rawurlencode($collection), [
            'method' => 'PUT',
            'headers' => ['Content-Type' => 'application/json'],
            'body' => wp_json_encode($create_body),
            'timeout' => 15,
        ]);
    }
}
