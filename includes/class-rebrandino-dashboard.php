<?php
/** Optional dashboard widgets, welcome content and feeds. */
if (!defined('ABSPATH')) { exit; }

final class REBRANDINO_Dashboard {
    public function __construct() {
        add_action('wp_dashboard_setup', array($this, 'setup'), 999);
        add_action('admin_enqueue_scripts', array($this, 'dashboard_style'));
        add_action('admin_post_rebrandino_dismiss_panel', array($this, 'dismiss_panel'));
    }
    private function role_matches($roles) {
        $current = wp_get_current_user();
        return (bool) array_intersect((array) $current->roles, (array) $roles);
    }
    public function setup() {
        $s = REBRANDINO_Store::admin();
        if (!empty($s['add_own_rss_panel']) && !empty($s['rss_feed_address'])) {
            wp_add_dashboard_widget('rebrandino-rss', $s['rss_title'] ?: __('News feed', 'rebrandino'), array($this, 'rss_content'));
        }
        foreach ((array) $s['welcome_panel'] as $index => $panel) {
            $dismissed = REBRANDINO_Store::dismissed_panels();
            if (in_array(absint($index), array_map('absint', $dismissed), true)) { continue; }
            if (empty($panel['is_active']) || !$this->role_matches(isset($panel['visible_to']) ? $panel['visible_to'] : array())) { continue; }
            $index = absint($index);
            wp_add_dashboard_widget('rebrandino-welcome-' . $index, !empty($panel['title']) ? $panel['title'] : __('Welcome', 'rebrandino'), function () use ($index) { $this->welcome_content($index); });
        }
        $should_hide = !$s['dashboard_role_stat'] ? !current_user_can('manage_options') : $this->role_matches($s['dashboard_widgets_visibility_roles']);
        if (!$should_hide) { return; }
        $known = array(
            'wp_dashboard_right_now' => 'hide_at_a_glance',
            'dashboard_activity' => 'hide_activities',
            'dashboard_recent_comments' => 'hide_recent_comments',
            'dashboard_quick_press' => 'hide_quick_press',
            'dashboard_primary' => 'hide_news_and_events',
        );
        foreach ($known as $widget => $key) {
            if (!empty($s[$key])) { remove_meta_box($widget, 'dashboard', 'normal'); remove_meta_box($widget, 'dashboard', 'side'); }
        }
        global $wp_meta_boxes;
        if (empty($wp_meta_boxes['dashboard']) || !is_array($wp_meta_boxes['dashboard'])) { return; }
        foreach ($wp_meta_boxes['dashboard'] as $context => $groups) {
            if (!is_array($groups)) { continue; }
            foreach ($groups as $priority => $widgets) {
                if (!is_array($widgets)) { continue; }
                foreach ($widgets as $widget_id => $details) {
                    if (strpos($widget_id, 'rebrandino-') === 0) { continue; }
                    if (!empty($s['hide_all_dashboard_panels']) || in_array($widget_id, (array) $s['dashboard_widgets'], true)) {
                        unset($wp_meta_boxes['dashboard'][$context][$priority][$widget_id]);
                    }
                }
            }
        }
    }
    public function dashboard_heading() {
        if (!current_user_can('read')) { return; }
        $s = REBRANDINO_Store::admin();
        if (!$s['dashboard_title'] && !$s['dashboard_icon']) { return; }
        $data = array(
            'heading' => $s['dashboard_title'] ?: __('Dashboard', 'rebrandino'),
            'icon' => esc_url_raw($s['dashboard_icon'], array('http', 'https')),
        );
        wp_enqueue_script('rebrandino-dashboard', REBRANDINO_URL . 'assets/js/dashboard.js', array(), REBRANDINO_VERSION, true);
        wp_add_inline_script('rebrandino-dashboard', 'window.rebrandino_dashboard = ' . wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';', 'before');
    }
    public function dashboard_style($hook) {
        if ($hook !== 'index.php') { return; }
        $this->dashboard_heading();
        wp_enqueue_style('rebrandino-dash-panels', REBRANDINO_URL . 'assets/css/dashboard.css', array(), REBRANDINO_VERSION);
        $css = '';
        if (REBRANDINO_Store::setting('remove_empty_dash_panel')) { $css .= '#dashboard-widgets .empty-container{border:0;min-height:0;}'; }
        if ($css) { wp_add_inline_style('rebrandino-dash-panels', $css); }
    }
    public function rss_content() {
        $s = REBRANDINO_Store::admin();
        $url = esc_url_raw((string) $s['rss_feed_address']);
        if (!$url || !wp_http_validate_url($url)) { esc_html_e('Set a valid feed URL in the plugin settings.', 'rebrandino'); return; }
        if ($s['rss_logo']) { echo '<p><img style="max-height:48px;max-width:100%" alt="" src="' . esc_url($s['rss_logo']) . '" /></p>'; }
        if ($s['rss_introduction']) { echo '<div class="rebrandino-rss-intro">' . wp_kses_post($s['rss_introduction']) . '</div>'; }
        require_once ABSPATH . WPINC . '/feed.php';
        $feed = fetch_feed($url);
        if (is_wp_error($feed)) { esc_html_e('The feed is unavailable.', 'rebrandino'); return; }
        $items = $feed->get_items(0, max(1, min(15, absint($s['rss_feed_number_of_item']))));
        echo '<ul class="rebrandino-rss-items">';
        foreach ($items as $item) {
            $link = $item->get_link();
            echo '<li><a href="' . esc_url($link) . '" target="_blank" rel="noopener noreferrer">' . esc_html($item->get_title()) . '</a>';
            if ($s['show_post_content']) { echo '<p>' . esc_html(wp_trim_words(wp_strip_all_tags($item->get_description()), 22)) . '</p>'; }
            echo '</li>';
        }
        echo '</ul>';
    }
    public function dismiss_panel() {
        if (!is_user_logged_in()) { wp_die(esc_html__('You must be signed in.', 'rebrandino'), '', array('response' => 403)); }
        check_admin_referer('rebrandino_dismiss_panel', 'rebrandino_nonce');
        $index = isset($_POST['rebrandino_index']) ? absint($_POST['rebrandino_index']) : 100;
        if ($index > 1) { wp_die(esc_html__('Invalid panel.', 'rebrandino')); }
        $dismissed = REBRANDINO_Store::dismissed_panels();
        $dismissed[] = $index;
        update_user_meta(get_current_user_id(), 'rebrandino_dismissed_panels', array_values(array_unique(array_map('absint', $dismissed))));
        wp_safe_redirect(admin_url('index.php'));
        exit;
    }
    public function welcome_content($index) {
        $settings = REBRANDINO_Store::admin();
        if (empty($settings['welcome_panel'][$index])) { return; }
        $p = $settings['welcome_panel'][$index];
        if (!empty($p['dismissible'])) {
            echo '<form class="rebrandino-panel-dismiss" method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="rebrandino_dismiss_panel"/><input type="hidden" name="rebrandino_index" value="' . esc_attr($index) . '"/>';
            wp_nonce_field('rebrandino_dismiss_panel', 'rebrandino_nonce');
            echo '<button type="submit" class="button button-small">' . esc_html__('Dismiss', 'rebrandino') . '</button></form>';
        }
        if (!empty($p['show_title']) && !empty($p['title'])) { echo '<h2>' . esc_html($p['title']) . '</h2>'; }
        echo '<div class="rebrandino-welcome-content">';
        $type = isset($p['template_type']) ? $p['template_type'] : 'html';
        if ($type === 'html') { echo wp_kses_post(isset($p['description']) ? $p['description'] : ''); }
        else {
            $key = $type === 'Elementor' ? 'page_id_elementor' : ($type === 'Beaver Builder' ? 'page_id_beaver' : 'page_id_page');
            $id = isset($p[$key]) ? absint($p[$key]) : 0;
            $post = $id ? get_post($id) : null;
            if ($post && $post->post_status === 'publish' && post_type_exists($post->post_type)) {
                if ($type === 'Elementor' && class_exists('\\Elementor\\Plugin')) {
                    echo wp_kses_post(\Elementor\Plugin::instance()->frontend->get_builder_content_for_display($id));
                } elseif ($type === 'Beaver Builder' && shortcode_exists('fl_builder_insert_layout')) {
                    echo wp_kses_post(do_shortcode('[fl_builder_insert_layout id="' . $id . '"]'));
                } else {
                    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core content filter, not a plugin-defined hook.
                    echo wp_kses_post(apply_filters('the_content', $post->post_content));
                }
            }
        }
        echo '</div>';
    }
}
