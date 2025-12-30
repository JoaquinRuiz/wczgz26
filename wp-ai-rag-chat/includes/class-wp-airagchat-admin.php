<?php

if (!defined('ABSPATH')) {
    exit;
}

class WP_AIRAGCHAT_Admin {
    public static function init(): void {
        add_action('admin_menu', [self::class, 'register_menu']);
        add_action('admin_init', [self::class, 'register_settings']);
    }

    public static function on_activate(): void {
        WP_AIRAGCHAT_Options::set_defaults_if_missing();
    }

    public static function register_menu(): void {
        add_options_page(
            'WP AI RAG Chat',
            'WP AI RAG Chat',
            'manage_options',
            'wp-airagchat',
            [self::class, 'render_page']
        );
    }

    public static function register_settings(): void {
        register_setting('wp_airagchat', WP_AIRAGCHAT_OPTION_KEY, [
            'type' => 'array',
            'sanitize_callback' => [WP_AIRAGCHAT_Options::class, 'sanitize_options'],
            'default' => WP_AIRAGCHAT_Options::get_all(),
        ]);

        add_settings_section('wp_airagchat_main', 'Configuración', '__return_false', 'wp-airagchat');

        $fields = [
            'ollama_api' => 'Ollama API URL',
            'qdrant_url' => 'Qdrant URL',
            'collection' => 'Qdrant Collection',
            'chat_model' => 'Chat model',
            'embed_model' => 'Embedding model',
            'top_k' => 'Top K',
            'min_score' => 'Min score',
            'temperature' => 'Temperature',
            'chunk_size' => 'Chunk size',
            'chunk_overlap' => 'Chunk overlap',
            'allowed_post_types' => 'Allowed post types (comma separated)',
            'rate_limit_max' => 'Rate limit max',
            'rate_limit_window' => 'Rate limit window (sec)',
        ];

        foreach ($fields as $key => $label) {
            add_settings_field(
                'wp_airagchat_' . $key,
                $label,
                [self::class, 'render_field'],
                'wp-airagchat',
                'wp_airagchat_main',
                ['key' => $key]
            );
        }
    }

    public static function render_field(array $args): void {
        $key = (string)($args['key'] ?? '');
        $opts = WP_AIRAGCHAT_Options::get_all();
        $value = isset($opts[$key]) ? (string)$opts[$key] : '';

        echo '<input type="text" class="regular-text" name="' . esc_attr(WP_AIRAGCHAT_OPTION_KEY) . '[' . esc_attr($key) . ']" value="' . esc_attr($value) . '" />';
    }

    public static function render_page(): void {
        if (!current_user_can('manage_options')) {
            return;
        }

        echo '<div class="wrap">';
        echo '<h1>WP AI RAG Chat</h1>';
        echo '<form method="post" action="options.php">';

        settings_fields('wp_airagchat');
        do_settings_sections('wp-airagchat');
        submit_button();

        echo '</form>';
        echo '<hr />';
        echo '<h2>Recursos</h2>';
        echo '<p>Si este código te ha servido, profundizar en la lógica detrás de la IA es lo que te diferenciará como ingeniero. Echa un vistazo a mis libros:</p>';
        echo '<ul>';
        echo '<li><a href="' . esc_url('https://amzn.eu/d/dSwYhue') . '" target="_blank" rel="noopener noreferrer">📖 Explora la Inteligencia Artificial</a></li>';
        echo '<li><a href="' . esc_url('https://amzn.eu/d/eK4f73N') . '" target="_blank" rel="noopener noreferrer">💻 Programar con Inteligencia Artificial</a></li>';
        echo '<li><a href="' . esc_url('https://www.youtube.com/@jokioki?sub_confirmation=1') . '" target="_blank" rel="noopener noreferrer">Canal de YouTube</a></li>';
        echo '</ul>';
        echo '</div>';
    }
}
