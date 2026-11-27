<?php
/** Menu presentation only; this class never changes WordPress capabilities. */
if (!defined('ABSPATH')) { exit; }

final class REBRANDINO_Menu_Visibility {
    public function __construct() {
        add_action('admin_menu', array($this, 'apply_sidebar'), 999999);
        add_action('wp_before_admin_bar_render', array($this, 'apply_toolbar'), 999999);
    }
    public static function is_exempt() {
        if (is_multisite() && is_super_admin()) { return true; }
        $allowed = (array) REBRANDINO_Store::setting('menu_exempt_users', array());
        return in_array(get_current_user_id(), array_map('absint', $allowed), true);
    }
    private function enabled() {
        return is_user_logged_in() && !empty(REBRANDINO_Store::setting('menu_rules_enabled')) && !self::is_exempt();
    }
    public function apply_sidebar() {
        if (!$this->enabled()) { return; }
        $rules = REBRANDINO_Store::setting('admin_menus', array());
        if (!is_array($rules)) { return; }
        foreach ((array) (isset($rules['main']) ? $rules['main'] : array()) as $slug) {
            $slug = sanitize_text_field((string) $slug);
            if ($slug !== 'index.php' && $slug !== 'options-general.php') { remove_menu_page($slug); }
        }
        foreach ((array) (isset($rules['sub']) ? $rules['sub'] : array()) as $pair) {
            $parts = explode('::', (string) $pair, 2);
            if (count($parts) !== 2) { $parts = explode('|', (string) $pair, 2); }
            if (count($parts) === 2 && $parts[0] !== 'options-general.php') { remove_submenu_page($parts[0], $parts[1]); }
        }
    }
    public function apply_toolbar() {
        if (!$this->enabled()) { return; }
        global $wp_admin_bar;
        if (!is_object($wp_admin_bar)) { return; }
        $selected = (array) REBRANDINO_Store::setting('admin_bar_menus', array());
        foreach ($selected as $node) {
            $node = sanitize_key((string) $node);
            if ($node && !in_array($node, array('my-account','user-actions','logout','top-secondary','rebrandino-brand-icon'), true)) {
                $wp_admin_bar->remove_node($node);
            }
        }
    }
    public static function sidebar_catalog() {
        global $menu, $submenu;
        $catalog = array();
        foreach ((array) $menu as $item) {
            if (!isset($item[2]) || !is_string($item[2])) { continue; }
            $slug = (string) $item[2];
            if ($slug === 'rebrandino-brand-link') { continue; }
            $catalog[$slug] = array('name' => wp_strip_all_tags($item[0]), 'children' => array());
            foreach ((array) (isset($submenu[$slug]) ? $submenu[$slug] : array()) as $child) {
                if (!isset($child[2])) { continue; }
                $catalog[$slug]['children'][] = array('name' => wp_strip_all_tags($child[0]), 'slug' => (string) $child[2]);
            }
        }
        return $catalog;
    }
    public static function toolbar_catalog() {
        global $wp_admin_bar;
        if (!is_object($wp_admin_bar)) { return array(); }
        $nodes = $wp_admin_bar->get_nodes();
        $result = array();
        foreach ((array) $nodes as $node) {
            if (!isset($node->id) || in_array($node->id, array('menu-toggle','rebrandino-brand-icon'), true)) { continue; }
            $result[$node->id] = wp_strip_all_tags((string) $node->title);
        }
        return $result;
    }
}
