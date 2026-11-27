<?php
/** Persistent settings and input validation for ReBrandino. */
if (!defined('ABSPATH')) { exit; }

final class REBRANDINO_Store {
    const LOGIN_KEY = 'rebrandino_login';
    const ADMIN_KEY = 'rebrandino_admin';
    const MIGRATION_KEY = 'rebrandino_migration_v1';

    public static function login_defaults() {
        return array(
            'logo_url' => '', 'logo_link' => home_url('/'), 'logo_title' => get_bloginfo('name'),
            'form_title' => '', 'form_subtitle' => '',
            'accent_color' => '#0C875B', 'logo_width' => 200, 'logo_height' => 72,
            'font_url' => '', 'hide_language_switcher' => 0, 'hide_back_to_site' => 0,
        );
    }

    public static function admin_defaults() {
        return array(
            'developer_icon' => '', 'developer_icon_footer_url' => '',
            'use_developer_icon_footer' => 0, 'developer_icon_admin_bar' => 0,
            'developer_branding_footer' => 0, 'use_developer_side_menu_image' => 0,
            'developer_name' => 'Kleadi', 'developer_url' => 'https://kleadi.com/',
            'developer_side_menu_image' => '', 'custom_page_title' => '',
            'hide_wordpress_logo_and_links' => 0, 'hide_wp_version' => 0,
            'admin_bar_logo' => '', 'admin_bar_logo_width' => 24, 'admin_bar_alt_text' => '',
            'admin_bar_howdy_text' => '', 'admin_bar_url' => '',
            'side_menu_image' => '', 'collapsed_side_menu_image' => '',
            'side_menu_link_url' => '', 'side_menu_alt_text' => '',
            'gutenberg_exit_icon' => '', 'gutenberg_exit_custom_icon' => '',
            'footer_image' => '', 'footer_url' => '', 'footer_html' => '', 'footer_text' => '',
            'dashboard_icon' => '', 'dashboard_title' => '', 'dashboard_role_stat' => 0,
            'dashboard_widgets_visibility_roles' => array('administrator', 'editor', 'author', 'contributor', 'subscriber'),
            'dashboard_widgets' => array(), 'hide_all_dashboard_panels' => 0,
            'hide_at_a_glance' => 0, 'hide_activities' => 0, 'hide_recent_comments' => 0,
            'hide_quick_press' => 0, 'hide_news_and_events' => 0, 'remove_empty_dash_panel' => 0,
            'welcome_panel' => array(self::welcome_default(), self::welcome_default()),
            'add_own_rss_panel' => 0, 'rss_feed_address' => '', 'rss_feed_number_of_item' => 3,
            'show_post_content' => 0, 'rss_introduction' => '', 'rss_logo' => '', 'rss_title' => '',
            'menu_exempt_users' => array(), 'menu_rules_enabled' => 0,
            'admin_menus' => array('main' => array(), 'sub' => array()),
            'admin_bar_menus' => array(), 'hide_admin_bar_all' => 0,
            'hide_help_box' => 0, 'hide_screen_options' => 0, 'hide_nag_messages' => 0,
            'legacy_menu' => 0, 'remove_legacy_menu' => 0,
        );
    }

    public static function welcome_default() {
        return array(
            'is_active' => 0, 'show_title' => 1, 'dismissible' => 0, 'is_fullwidth' => 0,
            'title' => '', 'description' => '', 'template_type' => 'html',
            'visible_to' => array('administrator', 'editor', 'author', 'contributor', 'subscriber'),
            'page_id_page' => 0, 'page_id_elementor' => 0, 'page_id_beaver' => 0,
        );
    }

    public static function login() {
        $saved = get_option(self::LOGIN_KEY, array());
        return wp_parse_args(is_array($saved) ? $saved : array(), self::login_defaults());
    }

    public static function admin() {
        $saved = get_option(self::ADMIN_KEY, array());
        $saved = is_array($saved) ? $saved : array();
        unset($saved['settings_custom_css_admin'], $saved['settings_custom_css_url']);
        return wp_parse_args($saved, self::admin_defaults());
    }

    public static function setting($key, $default = null) {
        $settings = self::admin();
        return array_key_exists($key, $settings) ? $settings[$key] : $default;
    }

    /** Migrate recognized preferences non-destructively from previous installations. */
    public static function migrate_once() {
        if (get_option(self::MIGRATION_KEY, false)) {
            return;
        }
        if (false === get_option(self::LOGIN_KEY, false)) {
            $previous_login = get_option('rbd_login', false);
            if (!is_array($previous_login)) {
                $previous_login = get_option('kml_login', false);
            }
            if (!is_array($previous_login)) {
                $previous_login = get_option('hmlp_settings', array());
            }
            add_option(self::LOGIN_KEY, self::clean_login(is_array($previous_login) ? $previous_login : array()));
        }
        if (false === get_option(self::ADMIN_KEY, false)) {
            $previous_admin = get_option('rbd_admin', false);
            if (!is_array($previous_admin)) {
                $previous_admin = get_option('kml_admin', false);
            }
            if (!is_array($previous_admin)) {
                $previous_admin = get_option('hmlp_admin_options', array());
            }
            add_option(self::ADMIN_KEY, self::clean_admin(is_array($previous_admin) ? $previous_admin : array()));
        }
        update_option(self::MIGRATION_KEY, REBRANDINO_VERSION, false);
    }

    /** Copy old per-user dismissals once; an empty new value means restored panels. */
    public static function dismissed_panels() {
        $user_id = get_current_user_id();
        $key = 'rebrandino_dismissed_panels';
        if (!metadata_exists('user', $user_id, $key)) {
            $previous = get_user_meta($user_id, 'rbd_dismissed_panels', true);
            if (!is_array($previous)) {
                $previous = get_user_meta($user_id, 'kml_dismissed_panels', true);
            }
            $previous = is_array($previous) ? array_values(array_intersect(array_map('absint', $previous), array(0, 1))) : array();
            update_user_meta($user_id, $key, $previous);
        }
        $saved = get_user_meta($user_id, $key, true);
        return is_array($saved) ? $saved : array();
    }

    private static function scalar($value) {
        return is_scalar($value) ? (string) $value : '';
    }

    private static function url($value) {
        return esc_url_raw(trim(self::scalar($value)), array('http', 'https'));
    }

    public static function clean_login($input) {
        $input = is_array($input) ? $input : array();
        $out = self::login_defaults();
        foreach (array('logo_url', 'logo_link', 'font_url') as $key) {
            if (isset($input[$key])) { $out[$key] = self::url($input[$key]); }
        }
        foreach (array('logo_title', 'form_title', 'form_subtitle') as $key) {
            if (isset($input[$key])) { $out[$key] = sanitize_text_field(self::scalar($input[$key])); }
        }
        if (isset($input['accent_color']) && sanitize_hex_color(self::scalar($input['accent_color']))) {
            $out['accent_color'] = sanitize_hex_color(self::scalar($input['accent_color']));
        }
        if (isset($input['logo_width'])) { $out['logo_width'] = max(80, min(320, absint($input['logo_width']))); }
        if (isset($input['logo_height'])) { $out['logo_height'] = max(40, min(180, absint($input['logo_height']))); }
        if (!self::font_url_allowed($out['font_url'])) { $out['font_url'] = ''; }
        foreach (array('hide_language_switcher', 'hide_back_to_site') as $toggle) {
            $out[$toggle] = empty($input[$toggle]) ? 0 : 1;
        }
        return $out;
    }

    public static function font_url_allowed($url) {
        if (!$url) { return true; }
        $path = (string) wp_parse_url($url, PHP_URL_PATH);
        return (bool) preg_match('/\.(woff2?|ttf|otf)$/i', $path);
    }

    public static function clean_admin($input) {
        $input = is_array($input) ? $input : array();
        // Compatibility mapping for settings imported from previous installations.
        if (isset($input['hmlp_admin_admin']) && !isset($input['menu_exempt_users'])) {
            $input['menu_exempt_users'] = $input['hmlp_admin_admin'];
        }
        if (isset($input['enable_hmlp_admin_admin']) && !isset($input['menu_rules_enabled'])) {
            $input['menu_rules_enabled'] = $input['enable_hmlp_admin_admin'];
        }
        $defaults = self::admin_defaults();
        $out = $defaults;
        $booleans = array('use_developer_icon_footer', 'developer_icon_admin_bar', 'developer_branding_footer',
            'use_developer_side_menu_image', 'hide_wordpress_logo_and_links', 'hide_wp_version', 'dashboard_role_stat',
            'hide_all_dashboard_panels', 'hide_at_a_glance', 'hide_activities', 'hide_recent_comments',
            'hide_quick_press', 'hide_news_and_events', 'remove_empty_dash_panel', 'add_own_rss_panel',
            'show_post_content', 'menu_rules_enabled', 'hide_admin_bar_all', 'hide_help_box',
            'hide_screen_options', 'hide_nag_messages', 'legacy_menu', 'remove_legacy_menu');
        $urls = array('developer_icon', 'developer_icon_footer_url', 'developer_url', 'developer_side_menu_image',
            'admin_bar_logo', 'admin_bar_url', 'side_menu_image', 'collapsed_side_menu_image',
            'side_menu_link_url', 'gutenberg_exit_custom_icon', 'footer_image', 'footer_url',
            'dashboard_icon', 'rss_logo');
        foreach ($defaults as $key => $default) {
            if (!array_key_exists($key, $input)) { continue; }
            $value = $input[$key];
            if (in_array($key, $booleans, true)) { $out[$key] = empty($value) ? 0 : 1; }
            elseif (in_array($key, $urls, true)) { $out[$key] = self::url($value); }
            elseif ($key === 'footer_html' || $key === 'rss_introduction') { $out[$key] = wp_kses_post(self::scalar($value)); }
            elseif ($key === 'admin_bar_logo_width') { $out[$key] = max(8, min(250, absint($value))); }
            elseif ($key === 'rss_feed_number_of_item') { $out[$key] = max(1, min(15, absint($value))); }
            elseif ($key === 'menu_exempt_users') { $out[$key] = array_values(array_unique(array_filter(array_map('absint', (array) $value)))); }
            elseif ($key === 'dashboard_widgets_visibility_roles') { $out[$key] = self::roles($value); }
            elseif ($key === 'dashboard_widgets') { $out[$key] = array_values(array_filter(array_map('sanitize_key', (array) $value))); }
            elseif ($key === 'welcome_panel') { $out[$key] = self::clean_panels($value); }
            elseif ($key === 'admin_menus') { $out[$key] = self::clean_menus($value); }
            elseif ($key === 'admin_bar_menus') { $out[$key] = array_values(array_unique(array_map('sanitize_text_field', is_array($value) ? array_values($value) : array()))); }
            elseif ($key === 'gutenberg_exit_icon') { $out[$key] = in_array(self::scalar($value), array('', 'exit-icon', 'admin-bar-logo', 'custom-icon'), true) ? $value : ''; }
            else { $out[$key] = sanitize_text_field(self::scalar($value)); }
        }
        // Keep dynamic metabox display choices from existing installations.
        foreach ($input as $key => $value) {
            if (is_string($key) && preg_match('/^metabox_(?:post|page)_[a-z0-9_-]+$/i', $key)) {
                $out[$key] = empty($value) ? 0 : 1;
            }
        }
        return $out;
    }

    public static function roles($raw) {
        $valid = array_keys(wp_roles()->roles);
        return array_values(array_intersect(array_map('sanitize_key', is_array($raw) ? $raw : array()), $valid));
    }

    public static function clean_panels($input) {
        $panels = array();
        $source = is_array($input) ? array_values($input) : array();
        for ($i = 0; $i < 2; $i++) {
            $raw = isset($source[$i]) && is_array($source[$i]) ? $source[$i] : array();
            $item = self::welcome_default();
            foreach (array('is_active', 'show_title', 'dismissible', 'is_fullwidth') as $key) {
                $item[$key] = empty($raw[$key]) ? 0 : 1;
            }
            foreach (array('title', 'description') as $key) {
                $item[$key] = isset($raw[$key]) ? ($key === 'description' ? wp_kses_post(self::scalar($raw[$key])) : sanitize_text_field(self::scalar($raw[$key]))) : '';
            }
            $type = isset($raw['template_type']) ? self::scalar($raw['template_type']) : 'html';
            $item['template_type'] = in_array($type, array('html', 'page', 'Elementor', 'Beaver Builder'), true) ? $type : 'html';
            $item['visible_to'] = isset($raw['visible_to']) ? self::roles($raw['visible_to']) : $item['visible_to'];
            foreach (array('page_id_page', 'page_id_elementor', 'page_id_beaver') as $key) { $item[$key] = isset($raw[$key]) ? absint($raw[$key]) : 0; }
            $panels[] = $item;
        }
        return $panels;
    }

    public static function clean_menus($raw) {
        $out = array('main' => array(), 'sub' => array());
        if (!is_array($raw)) { return $out; }
        foreach ($out as $key => $ignored) {
            $values = isset($raw[$key]) && is_array($raw[$key]) ? $raw[$key] : array();
            $out[$key] = array_values(array_unique(array_map('sanitize_text_field', array_filter($values, 'is_string'))));
            if ($key === 'sub') {
                $out[$key] = array_map(static function ($value) { return str_replace('_hmlp_admin_', '::', $value); }, $out[$key]);
            }
        }
        return $out;
    }
}
