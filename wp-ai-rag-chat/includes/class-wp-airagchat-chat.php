<?php

if (!defined('ABSPATH')) {
    exit;
}

class WP_AIRAGCHAT_Chat {
    public static function init(): void {
        add_action('rest_api_init', [self::class, 'register_routes']);
        add_shortcode('wp_ai_rag_chat', [self::class, 'render_shortcode']);
        add_action('wp_enqueue_scripts', [self::class, 'register_assets']);
    }

    public static function register_assets(): void {
        wp_register_style(
            'wp-airagchat-style',
            WP_AIRAGCHAT_PLUGIN_URL . 'public/wp-airagchat.css',
            [],
            WP_AIRAGCHAT_VERSION
        );

        wp_register_script(
            'wp-airagchat-script',
            WP_AIRAGCHAT_PLUGIN_URL . 'public/wp-airagchat.js',
            [],
            WP_AIRAGCHAT_VERSION,
            true
        );
    }

    public static function render_shortcode($atts): string {
        wp_enqueue_style('wp-airagchat-style');
        wp_enqueue_script('wp-airagchat-script');

        wp_localize_script('wp-airagchat-script', 'WPAIRAGCHAT', [
            'endpoint' => rest_url(WP_AIRAGCHAT_REST_NAMESPACE . '/ask'),
            'nonce' => wp_create_nonce('wp_rest'),
        ]);

        $html = '';
        $html .= '<div class="wp-airagchat" data-wp-airagchat="1">';
        $html .= '  <div class="wp-airagchat__messages" aria-live="polite"></div>';
        $html .= '  <form class="wp-airagchat__form">';
        $html .= '    <input class="wp-airagchat__input" type="text" name="question" placeholder="Escribe tu pregunta..." required />';
        $html .= '    <button class="wp-airagchat__button" type="submit">Enviar</button>';
        $html .= '  </form>';
        $html .= '  <div class="wp-airagchat__promo">';
        $html .= '    <div class="wp-airagchat__promo-title">Si este código te ha servido, profundizar en la lógica detrás de la IA es lo que te diferenciará como ingeniero.</div>';
        $html .= '    <div class="wp-airagchat__promo-links">';
        $html .= '      <a href="' . esc_url('https://amzn.eu/d/dSwYhue') . '" target="_blank" rel="noopener noreferrer">📖 Explora la Inteligencia Artificial</a>';
        $html .= '      <a href="' . esc_url('https://amzn.eu/d/eK4f73N') . '" target="_blank" rel="noopener noreferrer">💻 Programar con Inteligencia Artificial</a>';
        $html .= '      <a href="' . esc_url('https://www.youtube.com/@jokioki?sub_confirmation=1') . '" target="_blank" rel="noopener noreferrer">Canal de YouTube</a>';
        $html .= '    </div>';
        $html .= '  </div>';
        $html .= '</div>';

        return $html;
    }

    public static function register_routes(): void {
        register_rest_route(WP_AIRAGCHAT_REST_NAMESPACE, '/ask', [
            'methods' => 'POST',
            'callback' => [self::class, 'handle_ask'],
            'permission_callback' => '__return_true',
            'args' => [
                'question' => [
                    'required' => true,
                    'type' => 'string',
                ],
            ],
        ]);
    }

    public static function handle_ask(WP_REST_Request $request) {
        $question_raw = (string)$request->get_param('question');
        $question = trim(wp_strip_all_tags($question_raw));

        if ($question === '') {
            return new WP_Error('wp_airagchat_invalid', 'Pregunta vacía.', ['status' => 400]);
        }

        if (mb_strlen($question) > 2000) {
            return new WP_Error('wp_airagchat_too_long', 'Pregunta demasiado larga.', ['status' => 400]);
        }

        $ip = self::get_client_ip();
        if (!self::check_rate_limit($ip)) {
            return new WP_Error('wp_airagchat_rate_limited', 'Demasiadas solicitudes. Intenta más tarde.', ['status' => 429]);
        }

        $question_vector = WP_AIRAGCHAT_Ollama::embedding($question);
        if (!$question_vector) {
            return new WP_Error('wp_airagchat_embed_error', 'Ollama no pudo vectorizar. ¿Tienes descargado el modelo de embeddings?', ['status' => 500]);
        }

        $context_chunks = WP_AIRAGCHAT_Qdrant::search($question_vector);
        $context_text = implode("\n\n---\n\n", $context_chunks);

        $system_prompt = 'Eres un experto en este sitio web. Usa SOLO el siguiente contexto para responder. '
            . 'Si no sabes la respuesta, dilo.'
            . "\n\nCONTEXTO:\n" . $context_text;

        $answer = WP_AIRAGCHAT_Ollama::chat($system_prompt, $question);

        return [
            'answer' => $answer,
            'source' => 'Local (Ollama)',
            'context_used' => $context_chunks,
        ];
    }

    private static function get_client_ip(): string {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        return $ip !== '' ? $ip : 'unknown';
    }

    private static function check_rate_limit(string $key): bool {
        $max = WP_AIRAGCHAT_Options::get_int('rate_limit_max');
        $window = WP_AIRAGCHAT_Options::get_int('rate_limit_window');

        $transient_key = 'wp_airagchat_rl_' . md5($key);
        $data = get_transient($transient_key);

        $now = time();
        if (!is_array($data) || !isset($data['count'], $data['start'])) {
            set_transient($transient_key, ['count' => 1, 'start' => $now], $window);
            return true;
        }

        $count = (int)$data['count'];
        $start = (int)$data['start'];

        if (($now - $start) >= $window) {
            set_transient($transient_key, ['count' => 1, 'start' => $now], $window);
            return true;
        }

        if ($count >= $max) {
            return false;
        }

        $data['count'] = $count + 1;
        set_transient($transient_key, $data, $window);
        return true;
    }
}
