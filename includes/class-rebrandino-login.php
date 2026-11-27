<?php
/** Login presentation, without altering authentication or user credentials. */
if (!defined('ABSPATH')) { exit; }

final class REBRANDINO_Login {
    public function __construct() {
        add_action('login_enqueue_scripts', array($this, 'assets'));
        add_filter('login_headerurl', array($this, 'logo_url'));
        add_filter('login_headertext', array($this, 'logo_title'));
        add_filter('login_display_language_dropdown', array($this, 'language_selector_visible'));
        add_filter('login_site_html_link', array($this, 'site_link_html'));
        add_filter('login_message', array($this, 'heading'));
        add_filter('upload_mimes', array($this, 'font_upload_types'));
        add_filter('wp_check_filetype_and_ext', array($this, 'verify_font_upload'), 10, 5);
    }
    public function logo_url($url) {
        $settings = REBRANDINO_Store::login();
        return !empty($settings['logo_link']) ? $settings['logo_link'] : $url;
    }
    public function logo_title($title) {
        $settings = REBRANDINO_Store::login();
        return $settings['logo_title'] !== '' ? $settings['logo_title'] : $title;
    }
    public function language_selector_visible($show) {
        return REBRANDINO_Store::login()['hide_language_switcher'] ? false : $show;
    }
    public function site_link_html($html) {
        return REBRANDINO_Store::login()['hide_back_to_site'] ? '' : $html;
    }

    /** Site-wide typography configured through the native WordPress Global Styles API. */
    public static function site_font_family() {
        $font = '';
        if (function_exists('wp_get_global_styles')) {
            $result = wp_get_global_styles(array('typography', 'fontFamily'), array('transforms' => array('resolve-variables')));
            if (is_string($result)) { $font = $result; }
        }
        // Classic themes can expose their typography via common theme modification keys.
        if (!$font && function_exists('get_theme_mod')) {
            foreach (array('body_font_family', 'font_family') as $key) {
                $candidate = get_theme_mod($key, '');
                if (is_string($candidate) && $candidate !== '') { $font = $candidate; break; }
            }
        }
        // Never pass untrusted CSS expressions into the inline font-family declaration.
        $font = trim((string) $font);
        return ($font !== '' && strlen($font) <= 240 && preg_match('/^[\p{L}\p{N}\s,\'"._-]+$/u', $font)) ? $font : '';
    }
    public function heading($message) {
        global $action;
        if (!in_array((string) $action, array('', 'login'), true)) { return $message; }
        $opts = REBRANDINO_Store::login();
        $title = $opts['form_title'] !== '' ? $opts['form_title'] : __('Sign in to your account', 'rebrandino');
        $subtitle = $opts['form_subtitle'] !== '' ? $opts['form_subtitle'] : __('Enter your account details to continue.', 'rebrandino');
        $heading = '<div class="rebrandino-login-intro"><h1>' . esc_html($title) . '</h1><p>' . esc_html($subtitle) . '</p></div>';
        return $heading . $message;
    }
    /** Blend a verified six-digit accent with a fixed base for readable dark theme surfaces. */
    private static function tint($accent, $base, $proportion) {
        $channels = array();
        for ($i = 0; $i < 3; $i++) {
            $offset = 1 + 2 * $i;
            $base_channel = hexdec(substr($base, $offset, 2));
            $accent_channel = hexdec(substr($accent, $offset, 2));
            $channels[] = (int) round($base_channel + ($accent_channel - $base_channel) * $proportion);
        }
        return sprintf('#%02x%02x%02x', $channels[0], $channels[1], $channels[2]);
    }

    /** Select readable text on the chosen button color, including light accents. */
    private static function button_text($color) {
        $linear = array();
        for ($i = 0; $i < 3; $i++) {
            $value = hexdec(substr($color, 1 + 2 * $i, 2)) / 255;
            $linear[] = $value <= 0.04045 ? $value / 12.92 : pow(($value + 0.055) / 1.055, 2.4);
        }
        $luminance = 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
        return 1.05 / ($luminance + 0.05) >= 4.5 ? '#ffffff' : '#111713';
    }

    public function assets() {
        $s = REBRANDINO_Store::login();
        wp_enqueue_style('rebrandino-login', REBRANDINO_URL . 'assets/css/login.css', array(), REBRANDINO_VERSION);
        $accent = sanitize_hex_color($s['accent_color']) ?: '#0C875B';
        $rgb = array(
            hexdec(substr($accent, 1, 2)),
            hexdec(substr($accent, 3, 2)),
            hexdec(substr($accent, 5, 2)),
        );
        $hover = self::tint($accent, '#000000', 0.82);
        $css = 'body.login{--rebrandino-accent:' . $accent
            . ';--rebrandino-accent-rgb:' . implode(',', $rgb)
            . ';--rebrandino-accent-hover:' . $hover
            . ';--rebrandino-button-text:' . self::button_text($accent)
            . ';--rebrandino-button-hover-text:' . self::button_text($hover)
            . ';--rebrandino-login-bg:' . self::tint($accent, '#0e1312', 0.16)
            . ';--rebrandino-login-bg-deep:' . self::tint($accent, '#101816', 0.22)
            . ';--rebrandino-form-bg:' . self::tint($accent, '#1c2320', 0.10)
            . ';--rebrandino-input-bg:' . self::tint($accent, '#19211e', 0.09)
            . ';--rebrandino-logo-width:' . max(80, min(320, absint($s['logo_width']))) . 'px'
            . ';--rebrandino-logo-height:' . max(40, min(180, absint($s['logo_height']))) . 'px;}';
        if (!empty($s['logo_url'])) {
            $css .= 'body.login #login h1 a{background-image:url("' . esc_url($s['logo_url']) . '");background-size:contain;}';
        }
        $site_font = self::site_font_family();
        $css .= 'body.login{--rebrandino-login-font:' . ($site_font !== '' ? $site_font . ', ' : '') . 'system-ui,-apple-system,"Segoe UI",sans-serif;}';
        if (empty($s['font_url']) && $site_font !== '' && function_exists('wp_print_font_faces')) {
            // Print only font-face declarations defined by the active theme.json; never load the theme's entire CSS.
            add_action('login_head', 'wp_print_font_faces', 20);
        }
        if (!empty($s['font_url']) && REBRANDINO_Store::font_url_allowed($s['font_url'])) {
            $format = 'woff2';
            $extension = strtolower(pathinfo((string) wp_parse_url($s['font_url'], PHP_URL_PATH), PATHINFO_EXTENSION));
            if (in_array($extension, array('woff', 'ttf', 'otf'), true)) { $format = $extension === 'ttf' ? 'truetype' : ($extension === 'otf' ? 'opentype' : 'woff'); }
            $css .= '@font-face{font-family:"REBRANDINOCustom";src:url("' . esc_url($s['font_url']) . '") format("' . $format . '");font-display:swap;}body.login{--rebrandino-login-font:"REBRANDINOCustom",' . ($site_font !== '' ? $site_font . ',' : '') . 'system-ui,sans-serif;}';
        }
        if (!empty($s['hide_back_to_site'])) {
            $css .= 'body.login #backtoblog{display:none!important;}';
        }
        wp_add_inline_style('rebrandino-login', $css);
    }
    public function font_upload_types($types) {
        if (!current_user_can('upload_files') || !current_user_can('manage_options')) { return $types; }
        $types['woff'] = 'font/woff';
        $types['woff2'] = 'font/woff2';
        $types['ttf'] = 'font/ttf';
        $types['otf'] = 'font/otf';
        return $types;
    }
    public function verify_font_upload($data, $file, $filename, $mimes, $real_mime = '') {
        $ext = strtolower(pathinfo((string) $filename, PATHINFO_EXTENSION));
        if (!in_array($ext, array('woff', 'woff2', 'ttf', 'otf'), true)) { return $data; }
        if (!current_user_can('manage_options')) { return array('ext' => false, 'type' => false, 'proper_filename' => false); }
        $expected = array('woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf');
        $allowed = array(
            'woff' => array('font/woff', 'application/font-woff', 'application/octet-stream'),
            'woff2' => array('font/woff2', 'application/octet-stream'),
            'ttf' => array('font/ttf', 'application/x-font-ttf', 'application/octet-stream'),
            'otf' => array('font/otf', 'application/x-font-opentype', 'application/octet-stream'),
        );
        if ($real_mime && !in_array($real_mime, $allowed[$ext], true)) {
            return array('ext' => false, 'type' => false, 'proper_filename' => false);
        }
        if (!is_file($file)) { return $data; }
        if (!function_exists('WP_Filesystem')) { require_once ABSPATH . 'wp-admin/includes/file.php'; }
        WP_Filesystem();
        global $wp_filesystem;
        if (!is_object($wp_filesystem) || $wp_filesystem->size($file) > 10485760) { return array('ext' => false, 'type' => false, 'proper_filename' => false); }
        $header = substr((string) $wp_filesystem->get_contents($file), 0, 4);
        $signature_valid = array('woff' => 'wOFF', 'woff2' => 'wOF2', 'ttf' => "\x00\x01\x00\x00", 'otf' => 'OTTO');
        if ($header !== $signature_valid[$ext] && !($ext === 'ttf' && $header === 'true')) {
            return array('ext' => false, 'type' => false, 'proper_filename' => false);
        }
        $data['ext'] = $ext;
        $data['type'] = $expected[$ext];
        return $data;
    }
}
