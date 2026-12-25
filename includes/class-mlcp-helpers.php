<?php
if (!defined('ABSPATH')) {
    exit;
}

if ( class_exists( 'MLCP_Helpers' ) ) { return; }

class MLCP_Helpers {
    public static function get_settings() {
        $defaults = array(
            'default_width_value'     => 1140,
            'default_width_unit'      => 'px',
            'default_lock_proportion' => 0,
            'default_rounded_corners' => 1,
            'default_desktop'         => 3,
            'default_tablet'          => 2,
            'default_mobile'          => 1,
            'default_gap'             => 18,
            'default_autoplay'        => 1,
            'default_autoplay_speed'  => 4500,
            'default_arrows'          => 1,
            'default_overlay_enabled' => 1,
            'default_overlay_opacity' => 42,
            'default_show_title'      => 1,
            'default_show_subtitle'   => 1,
            'license_server_url'      => 'https://license.mlopesdesign.com.br',
            'license_product_id'      => 'ml-carousel-pro',
            'license_product_name'    => 'ML Banner Pro',
        );

        $saved = get_option('mlcp_settings', array());
        if (!is_array($saved)) {
            $saved = array();
        }

        return wp_parse_args($saved, $defaults);
    }

    public static function update_settings($data) {
        $current = get_option('mlcp_settings', array());
        if (!is_array($current)) {
            $current = array();
        }

        $data = is_array($data) ? $data : array();
        update_option('mlcp_settings', array_merge($current, $data));
    }

    public static function get_group_defaults() {
        $settings = self::get_settings();

        return array(
            'width_px'        => 320,
            'height_px'       => 320,
            'lock_proportion' => (int) $settings['default_lock_proportion'],
            'rounded_corners' => (int) $settings['default_rounded_corners'],
            'desktop'         => max(1, (int) $settings['default_desktop']),
            'tablet'          => max(1, (int) $settings['default_tablet']),
            'mobile'          => max(1, (int) $settings['default_mobile']),
            'gap'             => max(0, (int) $settings['default_gap']),
            'autoplay'        => (int) $settings['default_autoplay'],
            'autoplay_speed'  => max(1000, (int) $settings['default_autoplay_speed']),
            'arrows'          => (int) $settings['default_arrows'],
            'overlay_enabled' => (int) ($settings['default_overlay_enabled'] ?? 1),
            'overlay_opacity' => max(0, min(100, (int) ($settings['default_overlay_opacity'] ?? 42))),
            'show_title'      => (int) $settings['default_show_title'],
            'show_subtitle'   => (int) $settings['default_show_subtitle'],
            'image_fit'       => 'cover',
            'card_bg_color'   => '',
            'card_margin'     => 0,
        );
    }

    public static function get_group_settings($term_id) {
        $defaults = self::get_group_defaults();

        foreach ($defaults as $key => $value) {
            $meta = get_term_meta($term_id, 'mlcp_' . $key, true);
            if ($meta !== '' && $meta !== null) {
                $defaults[$key] = $meta;
            }
        }

        $defaults['width_px']       = max(1, (int) $defaults['width_px']);
        $defaults['height_px']      = max(1, (int) $defaults['height_px']);
        $defaults['lock_proportion'] = (int) !empty($defaults['lock_proportion']);
        $defaults['rounded_corners'] = (int) !empty($defaults['rounded_corners']);
        $defaults['desktop']         = max(1, (int) $defaults['desktop']);
        $defaults['tablet']          = max(1, (int) $defaults['tablet']);
        $defaults['mobile']          = max(1, (int) $defaults['mobile']);
        $defaults['gap']             = max(0, (int) $defaults['gap']);
        $defaults['autoplay']        = (int) !empty($defaults['autoplay']);
        $defaults['arrows']          = (int) !empty($defaults['arrows']);
        $defaults['autoplay_speed']  = max(1000, (int) $defaults['autoplay_speed']);
        $defaults['show_title']      = (int) !empty($defaults['show_title']);
        $defaults['show_subtitle']   = (int) !empty($defaults['show_subtitle']);
        $defaults['overlay_enabled'] = (int) !empty($defaults['overlay_enabled']);
        $defaults['overlay_opacity'] = max(0, min(100, (int) $defaults['overlay_opacity']));
        $defaults['image_fit']       = in_array($defaults['image_fit'], array('cover', 'contain'), true) ? $defaults['image_fit'] : 'cover';
        $defaults['card_bg_color']   = sanitize_hex_color((string) $defaults['card_bg_color']) ?? '';
        $defaults['card_margin']     = max(0, min(200, (int) $defaults['card_margin']));

        return $defaults;
    }

    public static function get_group_shortcode($slug) {
        return '[ml_carousel group="' . sanitize_title($slug) . '"]';
    }

    public static function normalize_size_unit($value, $default = 'px') {
        $value = strtolower(trim((string) $value));
        return in_array($value, array('px', '%'), true) ? $value : $default;
    }

    public static function admin_tabs() {
        return array(
            MLCP_MENU_SLUG => array('label' => __('Dashboard', MLCP_TEXT_DOMAIN), 'url' => self::admin_url(MLCP_MENU_SLUG)),
            'edit.php?post_type=' . MLCP_POST_TYPE => array('label' => __('Itens', MLCP_TEXT_DOMAIN), 'url' => admin_url('edit.php?post_type=' . MLCP_POST_TYPE . '&post_status=publish')),
            'post-new.php?post_type=' . MLCP_POST_TYPE => array('label' => __('Novo item', MLCP_TEXT_DOMAIN), 'url' => admin_url('post-new.php?post_type=' . MLCP_POST_TYPE)),
            'edit-tags.php?taxonomy=' . MLCP_GROUP_TAX . '&post_type=' . MLCP_POST_TYPE => array('label' => __('Grupos', MLCP_TEXT_DOMAIN), 'url' => admin_url('edit-tags.php?taxonomy=' . MLCP_GROUP_TAX . '&post_type=' . MLCP_POST_TYPE)),
            'mlcp-shortcodes' => array('label' => __('Shortcodes', MLCP_TEXT_DOMAIN), 'url' => self::admin_url('mlcp-shortcodes')),
            'mlcp-settings' => array('label' => __('Configurações', MLCP_TEXT_DOMAIN), 'url' => self::admin_url('mlcp-settings')),
            'mlcp-license' => array('label' => __('Licença e Planos', MLCP_TEXT_DOMAIN), 'url' => self::admin_url('mlcp-license')),
            'mlcp-analytics' => array('label' => __('Analytics', MLCP_TEXT_DOMAIN), 'url' => self::admin_url('mlcp-analytics')),
        );
    }

    public static function render_admin_header($active = MLCP_MENU_SLUG, $title = 'ML Banner Pro', $subtitle = '') {
        $tabs = self::admin_tabs();
        ob_start();
        ?>
        <div class="mlcp-brand">
            <img src="<?php echo esc_url(MLCP_PLUGIN_URL . 'assets/images/logo-ml.svg'); ?>" alt="ML Lopes Design" width="52" height="52">
            <div class="mlcp-brand-text"><span class="mlcp-brand-name">ML Banner Pro</span><span class="mlcp-brand-sub">Carrossel de banners</span></div>
        </div>
        <div class="mlcp-shell-header">
            <div>
                <div class="mlcp-eyebrow"><?php echo esc_html__('Painel profissional', MLCP_TEXT_DOMAIN); ?></div>
                <h1><?php echo esc_html($title); ?> <span class="mlcp-version">v<?php echo esc_html(MLCP_VERSION); ?></span></h1>
                <?php if ($subtitle !== '') : ?>
                    <p class="mlcp-subtitle"><?php echo esc_html($subtitle); ?></p>
                <?php endif; ?>
            </div>
            <div class="mlcp-badges">
                <span class="mlcp-badge is-dark">GitHub Ready</span>
                <span class="mlcp-badge is-blue">PT-BR / EN / ES</span>
            </div>
        </div>
        <nav class="mlcp-tabs">
            <?php foreach ($tabs as $slug => $tab) : ?>
                <a href="<?php echo esc_url($tab['url']); ?>" class="mlcp-tab <?php echo $slug === $active ? 'is-active' : ''; ?>"><?php echo esc_html($tab['label']); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php
        return ob_get_clean();
    }

    public static function normalize_bool($value, $default = 0) {
        if ($value === '' || $value === null) {
            return (int) $default;
        }
        return in_array(strtolower((string) $value), array('1', 'true', 'yes', 'sim', 'on'), true) ? 1 : 0;
    }

    public static function admin_url($slug) {
        return admin_url('admin.php?page=' . $slug);
    }

    public static function clean_css_size($value, $fallback) {
        $value = trim((string) $value);
        if ($value === '') {
            return $fallback;
        }
        if (preg_match('/^\d+(\.\d+)?(px|%|vh|vw|rem|em)$/', $value)) {
            return $value;
        }
        return $fallback;
    }

    public static function clean_px($value, $fallback) {
        $value = (int) $value;
        if ($value <= 0) {
            return max(1, (int) $fallback);
        }
        return $value;
    }

    public static function get_item_meta($post_id) {
        $date     = (string) get_post_meta($post_id, '_mlcp_date', true);
        $subtitle = (string) get_post_meta($post_id, '_mlcp_subtitle', true);
        // New carousel items must start enabled. Preserve an explicit inactive
        // state for existing items by distinguishing missing metadata from "0".
        $active = metadata_exists('post', $post_id, '_mlcp_active')
            ? (int) get_post_meta($post_id, '_mlcp_active', true)
            : 1;
        $combined = trim(implode(' • ', array_filter(array($date, $subtitle), static function ($value) {
            return $value !== '';
        })));

        return array(
            'image_id'         => (int) get_post_meta($post_id, '_mlcp_image_id', true),
            'image_url'        => (string) get_post_meta($post_id, '_mlcp_image_url', true),
            'date'             => $date,
            'subtitle'         => $subtitle,
            'subtitle_display' => $combined,
            'link'             => (string) get_post_meta($post_id, '_mlcp_link', true),
            'new_tab'          => (int) get_post_meta($post_id, '_mlcp_new_tab', true),
            'item_bg_color'    => (string) get_post_meta($post_id, '_mlcp_item_bg_color', true),
            'item_margin'      => max(0, min(200, (int) get_post_meta($post_id, '_mlcp_item_margin', true))),
            'active'           => $active,
            'expire_at'        => (int) get_post_meta($post_id, '_mlcp_expire_at', true),
        );
    }

    public static function parse_local_datetime($value) {
        $value = trim((string) $value);
        if ($value === '') {
            return 0;
        }

        $timezone = wp_timezone();
        $date = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $value, $timezone);
        if (!$date) {
            return 0;
        }

        return (int) $date->getTimestamp();
    }

    public static function format_local_datetime($timestamp) {
        $timestamp = (int) $timestamp;
        if ($timestamp <= 0) {
            return '';
        }

        return wp_date('Y-m-d\TH:i', $timestamp, wp_timezone());
    }

    public static function is_item_expired($post_id, $now = null) {
        $expire_at = (int) get_post_meta($post_id, '_mlcp_expire_at', true);
        if ($expire_at <= 0) {
            return false;
        }

        if ($now === null) {
            $now = current_time('timestamp', true);
        }

        return $expire_at <= (int) $now;
    }

    public static function get_image_url($post_id, $size = 'large') {
        $meta = self::get_item_meta($post_id);
        if (!empty($meta['image_id'])) {
            // Vídeo e imagem animada (GIF/WebP): sempre o arquivo original —
            // os tamanhos reduzidos que o WordPress gera ficam parados no 1º quadro.
            if (self::is_video((int) $meta['image_id'], '') || self::is_animated_attachment((int) $meta['image_id'])) {
                $orig = wp_get_attachment_url((int) $meta['image_id']);
                if ($orig) {
                    return $orig;
                }
            }
            $img = wp_get_attachment_image_url($meta['image_id'], $size);
            if ($img) {
                return $img;
            }
        }
        return $meta['image_url'];
    }

    /** Mídia do item é vídeo (anexo de vídeo ou URL .mp4/.webm/.mov/.m4v). */
    public static function is_video($attachment_id, $url) {
        if ($attachment_id > 0) {
            $mime = (string) get_post_mime_type($attachment_id);
            if ($mime !== '') {
                return strpos($mime, 'video/') === 0;
            }
        }
        $path = (string) wp_parse_url((string) $url, PHP_URL_PATH);
        return (bool) preg_match('/\.(mp4|webm|mov|m4v)$/i', $path);
    }

    /** Miniatura para telas do painel: <video> parado no 1º quadro quando for vídeo, senão <img>. */
    public static function admin_thumb_html($post_id, $style = '') {
        $url = self::get_image_url($post_id, 'thumbnail');
        if (!$url) {
            return '';
        }
        $st = $style !== '' ? ' style="' . esc_attr($style) . '"' : '';
        if (self::get_media_type($post_id) === 'video') {
            return '<video src="' . esc_url($url) . '#t=0.1" muted playsinline preload="metadata"' . $st . '></video>';
        }
        return '<img src="' . esc_url($url) . '" alt=""' . $st . ' />';
    }

    /** Tipo de mídia do item: 'video' ou 'image'. */
    public static function get_media_type($post_id) {
        $meta = self::get_item_meta($post_id);
        return self::is_video((int) $meta['image_id'], (string) $meta['image_url']) ? 'video' : 'image';
    }

    /** MIME do vídeo para o <source>. */
    public static function video_mime($url) {
        $path = strtolower((string) wp_parse_url((string) $url, PHP_URL_PATH));
        if (substr($path, -5) === '.webm') {
            return 'video/webm';
        }
        if (substr($path, -4) === '.mov') {
            return 'video/quicktime';
        }
        return 'video/mp4';
    }

    /** GIF ou WebP com mais de um quadro (resultado guardado em cache no anexo). */
    public static function is_animated_attachment($attachment_id) {
        $mime = (string) get_post_mime_type($attachment_id);
        if ($mime !== 'image/gif' && $mime !== 'image/webp') {
            return false;
        }
        $file = (string) get_attached_file($attachment_id);
        $mtime = $file !== '' && file_exists($file) ? (string) filemtime($file) : '';
        $cached = get_post_meta($attachment_id, '_mlcp_animated', true);
        if (is_array($cached) && isset($cached['m'], $cached['a']) && $cached['m'] === $mtime) {
            return (bool) $cached['a'];
        }
        $animated = $mtime !== '' && self::file_is_animated($file, $mime);
        update_post_meta($attachment_id, '_mlcp_animated', array('m' => $mtime, 'a' => $animated ? 1 : 0));
        return $animated;
    }

    private static function file_is_animated($file, $mime) {
        $fh = @fopen($file, 'rb');
        if (!$fh) {
            return false;
        }
        if ($mime === 'image/webp') {
            $head = (string) fread($fh, 64);
            fclose($fh);
            // WebP animado: chunk VP8X com o bit de animação, seguido de ANIM
            return substr($head, 12, 4) === 'VP8X' && (ord($head[20] ?? "\0") & 0x02) === 0x02;
        }
        // GIF: mais de um bloco de imagem (descritor 0x2C precedido de fim de bloco de controle)
        $frames = 0;
        while (!feof($fh) && $frames < 2) {
            $chunk = (string) fread($fh, 1024 * 100);
            $frames += preg_match_all('#\x21\xF9\x04.{4}\x00#s', $chunk);
        }
        fclose($fh);
        return $frames > 1;
    }

    public static function get_current_admin_context() {
        if (!is_admin() || !function_exists('get_current_screen')) {
            return array('is_plugin' => false, 'active' => '', 'title' => '', 'subtitle' => '');
        }

        $screen = get_current_screen();
        if (!$screen) {
            return array('is_plugin' => false, 'active' => '', 'title' => '', 'subtitle' => '');
        }

        $base      = (string) $screen->base;
        $post_type = (string) $screen->post_type;
        $taxonomy  = (string) $screen->taxonomy;
        $page      = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';

        if ($page === MLCP_MENU_SLUG) {
            return array('is_plugin' => true, 'active' => MLCP_MENU_SLUG, 'title' => 'ML Banner Pro', 'subtitle' => 'Visão geral do produto.');
        }
        if ($page === 'mlcp-sort') {
            return array('is_plugin' => true, 'active' => 'mlcp-sort', 'title' => 'ML Banner Pro', 'subtitle' => 'Ordenação manual por grupo.');
        }
        if ($page === 'mlcp-shortcodes') {
            return array('is_plugin' => true, 'active' => 'mlcp-shortcodes', 'title' => 'ML Banner Pro', 'subtitle' => 'Shortcodes prontos para copiar e colar.');
        }
        if ($page === 'mlcp-settings') {
            return array('is_plugin' => true, 'active' => 'mlcp-settings', 'title' => 'ML Banner Pro', 'subtitle' => 'Configurações globais do plugin.');
        }
        if ($page === 'mlcp-license') {
            return array('is_plugin' => true, 'active' => 'mlcp-license', 'title' => 'ML Banner Pro', 'subtitle' => 'Licença pelo site tools.mlopesdesign.com.br: teste grátis de 30 dias por site, licença anual ou Pacote Agência.');
        }
        if ($page === 'mlcp-analytics') {
            return array('is_plugin' => true, 'active' => 'mlcp-analytics', 'title' => 'ML Banner Pro', 'subtitle' => 'Desempenho dos banners: visualizações, cliques e CTR.');
        }
        if ($post_type === MLCP_POST_TYPE && $base === 'edit') {
            return array('is_plugin' => true, 'active' => 'edit.php?post_type=' . MLCP_POST_TYPE, 'title' => 'ML Banner Pro', 'subtitle' => 'Gerencie os itens do carrossel.');
        }
        if ($post_type === MLCP_POST_TYPE && in_array($base, array('post', 'post-new'), true)) {
            return array('is_plugin' => true, 'active' => 'post-new.php?post_type=' . MLCP_POST_TYPE, 'title' => 'ML Banner Pro', 'subtitle' => 'Cadastro e edição de itens.');
        }
        if ($taxonomy === MLCP_GROUP_TAX) {
            return array('is_plugin' => true, 'active' => 'edit-tags.php?taxonomy=' . MLCP_GROUP_TAX . '&post_type=' . MLCP_POST_TYPE, 'title' => 'ML Banner Pro', 'subtitle' => 'Grupos com shortcode próprio e configurações independentes.');
        }

        return array('is_plugin' => false, 'active' => '', 'title' => '', 'subtitle' => '');
    }

    public static function increment_analytics($post_id, $event) {
        $post_id = (int) $post_id;
        $event   = sanitize_key((string) $event);

        if ($post_id <= 0 || !in_array($event, array('view', 'click'), true)) {
            return false;
        }

        if (get_post_type($post_id) !== MLCP_POST_TYPE) {
            return false;
        }

        return $event === 'click'
            ? MLCP_Analytics_Service::increment_click($post_id)
            : MLCP_Analytics_Service::increment_view($post_id);
    }

}
