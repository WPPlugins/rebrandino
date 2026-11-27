<?php
/** Optional, administrator-controlled appearance changes in wp-admin. */
if (!defined('ABSPATH')) { exit; }

final class REBRANDINO_Admin_Effects {
    public function __construct() {
        add_action('admin_bar_menu', array($this, 'customize_toolbar'), 999);
        add_filter('admin_footer_text', array($this, 'footer_text'), 1001);
        add_filter('update_footer', array($this, 'version_footer'), 1001);
        add_filter('admin_title', array($this, 'window_title'), 20);
        add_action('admin_menu', array($this, 'sidebar_brand'), 15);
        add_action('admin_enqueue_scripts', array($this, 'admin_assets'));
        add_action('enqueue_block_editor_assets', array($this, 'editor_brand'));
        add_filter('show_admin_bar', array($this, 'toolbar_visibility'));
        add_filter('screen_options_show_screen', array($this, 'screen_options'));
        add_action('current_screen', array($this, 'help_panel'));
        add_action('admin_init', array($this, 'hide_noncritical_notices'));
        add_action('add_meta_boxes', array($this, 'metabox_visibility'), 100, 2);
    }

    public function toolbar_visibility($visible) {
        return REBRANDINO_Store::setting('hide_admin_bar_all') ? false : $visible;
    }
    public function screen_options($visible) {
        return REBRANDINO_Store::setting('hide_screen_options') ? false : $visible;
    }
    public function help_panel($screen) {
        if (REBRANDINO_Store::setting('hide_help_box') && is_object($screen)) {
            $screen->remove_help_tabs();
        }
    }
    public function hide_noncritical_notices() {
        if (!REBRANDINO_Store::setting('hide_nag_messages')) { return; }
        // Deliberately leave security, privacy and update notices in place.
        remove_action('admin_notices', 'maintenance_nag');
    }
    public function window_title($title) {
        $custom = trim((string) REBRANDINO_Store::setting('custom_page_title', ''));
        if (!$custom) { return $title; }
        return preg_replace('/(?:\s+[—–-]\s+)WordPress\s*$/u', ' — ' . $custom, $title);
    }
    public function customize_toolbar($bar) {
        if (!is_object($bar)) { return; }
        $s = REBRANDINO_Store::admin();
        if (!empty($s['hide_wordpress_logo_and_links'])) { $bar->remove_node('wp-logo'); }
        $logo = !empty($s['developer_icon_admin_bar']) ? $s['developer_icon'] : $s['admin_bar_logo'];
        $text = $s['admin_bar_alt_text'] ?: get_bloginfo('name');
        if ($logo) {
            $width = max(8, min(250, absint($s['admin_bar_logo_width'])));
            $html = '<img src="' . esc_url($logo) . '" alt="' . esc_attr($text) . '" width="' . esc_attr($width) . '" height="25" style="object-fit:contain;vertical-align:middle;width:auto;max-width:' . esc_attr($width) . 'px;max-height:25px" />';
            $bar->add_node(array('id' => 'rebrandino-brand-icon', 'title' => $html, 'href' => $s['admin_bar_url'] ?: home_url('/'), 'meta' => array('title' => $text)));
        }
        if ($s['admin_bar_howdy_text']) {
            $node = $bar->get_node('my-account');
            if ($node && is_user_logged_in()) {
                $name = wp_get_current_user()->display_name;
                $bar->add_node(array('id' => 'my-account', 'title' => esc_html($s['admin_bar_howdy_text']) . ' ' . esc_html($name)));
            }
        }
    }
    public function sidebar_brand() {
        $s = REBRANDINO_Store::admin();
        $image = !empty($s['use_developer_side_menu_image']) ? $s['developer_side_menu_image'] : $s['side_menu_image'];
        if (!$image) { return; }
        $url = !empty($s['use_developer_side_menu_image']) ? $s['developer_url'] : $s['side_menu_link_url'];
        if (!$url || !preg_match('~^https?://~i', $url)) { $url = admin_url(); }
        add_menu_page(
            __('Brand shortcut', 'rebrandino'), __('Brand', 'rebrandino'), 'read',
            'rebrandino-brand-link', function () use ($url) { wp_safe_redirect(wp_validate_redirect($url, admin_url())); exit; },
            'dashicons-admin-customizer', 100
        );
    }
    private function is_rebrandino_settings_screen() {
        if (!function_exists('get_current_screen')) { return false; }
        $screen = get_current_screen();
        return is_object($screen) && isset($screen->id) && $screen->id === 'settings_page_' . REBRANDINO_Admin_Page::SLUG;
    }
    public function footer_text($old) {
        if ($this->is_rebrandino_settings_screen()) {
            return 'ReBrandino &copy; ' . esc_html(gmdate('Y')) . ' Kleadi · <a href="https://kleadi.com/" target="_blank" rel="noopener noreferrer">kleadi.com</a>';
        }
        $s = REBRANDINO_Store::admin();
        if (!empty($s['developer_branding_footer']) && !empty($s['developer_name'])) {
            return esc_html($s['developer_name']);
        }
        $text = !empty($s['footer_text']) ? esc_html($s['footer_text']) : '';
        $html = !empty($s['footer_html']) ? wp_kses_post($s['footer_html']) : '';
        $image = !empty($s['use_developer_icon_footer']) ? $s['developer_icon'] : $s['footer_image'];
        $url = !empty($s['use_developer_icon_footer']) ? $s['developer_icon_footer_url'] : $s['footer_url'];
        if ($image) {
            $icon = '<img alt="" src="' . esc_url($image) . '" style="max-height:36px;max-width:130px;vertical-align:middle" />';
            $html = $icon && $url ? '<a href="' . esc_url($url) . '" rel="noopener noreferrer" target="_blank">' . $icon . '</a> ' . $html : $icon . ' ' . $html;
        }
        return ($text || $html) ? trim($text . ' ' . $html) : $old;
    }
    public function version_footer($original) {
        if ($this->is_rebrandino_settings_screen()) {
            return esc_html(sprintf('ReBrandino v%s', REBRANDINO_VERSION));
        }
        return REBRANDINO_Store::setting('hide_wp_version') ? '' : $original;
    }
    public function admin_assets() {
        $s = REBRANDINO_Store::admin();
        $image = !empty($s['use_developer_side_menu_image']) ? $s['developer_side_menu_image'] : $s['side_menu_image'];
        if (!$image || !current_user_can('read')) { return; }
        $url = !empty($s['use_developer_side_menu_image']) ? $s['developer_url'] : $s['side_menu_link_url'];
        $url = esc_url_raw($url, array('http', 'https'));
        if (!$url) { $url = admin_url(); }
        wp_enqueue_style('rebrandino-admin-effects', REBRANDINO_URL . 'assets/css/admin-effects.css', array(), REBRANDINO_VERSION);
        wp_add_inline_style('rebrandino-admin-effects', '#toplevel_page_rebrandino-brand-link .wp-menu-image:before{background-image:url("' . esc_url($image) . '");}');
        wp_enqueue_script('rebrandino-admin-effects', REBRANDINO_URL . 'assets/js/admin-effects.js', array(), REBRANDINO_VERSION, true);
        wp_add_inline_script('rebrandino-admin-effects', 'window.rebrandino_sidebar = ' . wp_json_encode(array('url' => $url), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';', 'before');
    }
    public function editor_brand() {
        $setting = REBRANDINO_Store::setting('gutenberg_exit_icon');
        $image = $setting === 'custom-icon' ? REBRANDINO_Store::setting('gutenberg_exit_custom_icon') : ($setting === 'admin-bar-logo' ? REBRANDINO_Store::setting('admin_bar_logo') : '');
        if (!$image) { return; }
        wp_register_style('rebrandino-editor-brand', false, array(), REBRANDINO_VERSION);
        wp_enqueue_style('rebrandino-editor-brand');
        wp_add_inline_style('rebrandino-editor-brand', '.edit-post-fullscreen-mode-close.components-button:before{content:"";display:block;width:21px;height:21px;background:center/contain no-repeat url("' . esc_url($image) . '");}.edit-post-fullscreen-mode-close.components-button svg{display:none;}');
    }
    public function metabox_visibility($post_type, $post) {
        $s = REBRANDINO_Store::admin();
        if (!in_array($post_type, array('post', 'page'), true)) { return; }
        foreach ($s as $key => $value) {
            $prefix = 'metabox_' . $post_type . '_';
            if ($value && strpos($key, $prefix) === 0) {
                $id = substr($key, strlen($prefix));
                foreach (array('normal', 'side', 'advanced') as $context) {
                    remove_meta_box($id, $post_type, $context);
                }
            }
        }
    }
}
