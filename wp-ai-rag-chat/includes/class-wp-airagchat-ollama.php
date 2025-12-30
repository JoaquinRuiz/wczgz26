<?php

if (!defined('ABSPATH')) {
    exit;
}

class WP_AIRAGCHAT_Ollama {
    public static function embedding(string $text) {
        $text = trim($text);
        if ($text === '') {
            return false;
        }

        $api = rtrim(WP_AIRAGCHAT_Options::get_string('ollama_api'), '/');
        $model = WP_AIRAGCHAT_Options::get_string('embed_model');

        $response = wp_remote_post($api . '/embeddings', [
            'headers' => ['Content-Type' => 'application/json'],
            'body' => wp_json_encode([
                'model' => $model,
                'prompt' => $text,
            ]),
            'timeout' => 30,
        ]);

        if (is_wp_error($response)) {
            return false;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        return $body['embedding'] ?? false;
    }

    public static function chat(string $system_prompt, string $user_prompt): string {
        $api = rtrim(WP_AIRAGCHAT_Options::get_string('ollama_api'), '/');
        $model = WP_AIRAGCHAT_Options::get_string('chat_model');
        $temperature = WP_AIRAGCHAT_Options::get_float('temperature');

        $response = wp_remote_post($api . '/chat', [
            'headers' => ['Content-Type' => 'application/json'],
            'body' => wp_json_encode([
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $system_prompt],
                    ['role' => 'user', 'content' => $user_prompt],
                ],
                'stream' => false,
                'options' => [
                    'temperature' => $temperature,
                ],
            ]),
            'timeout' => 60,
        ]);

        if (is_wp_error($response)) {
            return 'Error de conexión con Ollama.';
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        return (string)($body['message']['content'] ?? 'Error generando respuesta.');
    }
}
