<?php
/** Administration UI and protected settings transactions. */
if (!defined('ABSPATH')) { exit; }

final class REBRANDINO_Admin_Page {
    const SLUG = 'rebrandino-settings';
    private $tabs = array('login', 'branding', 'dashboard', 'menus', 'settings', 'wizard', 'transfer');

    public function __construct() {
        add_action('admin_menu', array($this, 'register_page'));
        add_action('admin_enqueue_scripts', array($this, 'assets'));
        add_action('admin_post_rebrandino_save', array($this, 'save'));
        add_action('admin_post_rebrandino_export', array($this, 'export'));
        add_action('admin_post_rebrandino_import', array($this, 'import'));
        add_action('admin_post_rebrandino_reset', array($this, 'reset'));
        add_action('admin_post_rebrandino_restore_panels', array($this, 'restore_panels'));
        add_action('wp_ajax_rebrandino_preview_panel', array($this, 'preview_panel'));
    }
    public function register_page() {
        add_options_page(__('Appearance & Branding', 'rebrandino'), __('Appearance & Branding', 'rebrandino'), 'manage_options', self::SLUG, array($this, 'render'));
    }
    private function tab() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Purely read-only tab routing.
        $tab = isset($_GET['tab']) && is_string($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'login';
        return in_array($tab, $this->tabs, true) ? $tab : 'login';
    }
    private function page_url($tab = 'login') {
        return add_query_arg(array('page' => self::SLUG, 'tab' => $tab), admin_url('options-general.php'));
    }
    public function assets($hook) {
        if ($hook !== 'settings_page_' . self::SLUG) { return; }
        wp_enqueue_media();
        wp_enqueue_style('rebrandino-settings', REBRANDINO_URL . 'assets/css/settings.css', array(), REBRANDINO_VERSION);
        wp_enqueue_script('rebrandino-settings', REBRANDINO_URL . 'assets/js/settings.js', array('jquery'), REBRANDINO_VERSION, true);
        wp_localize_script('rebrandino-settings', 'rebrandino_admin_text', array('select' => __('Choose file', 'rebrandino'), 'use' => __('Use this file', 'rebrandino'), 'font' => __('Please choose a supported font file.', 'rebrandino'), 'reset' => __('Reset the selected settings to their defaults?', 'rebrandino'), 'nonce' => wp_create_nonce('rebrandino_preview_panel')));
    }
    private function authorize() {
        if (!current_user_can('manage_options')) { wp_die(esc_html__('You are not allowed to change these settings.', 'rebrandino'), '', array('response' => 403)); }
    }
    private function redirect($tab, $result) {
        $tab = in_array($tab, $this->tabs, true) ? $tab : 'login';
        wp_safe_redirect(add_query_arg('rebrandino_notice', $result, $this->page_url($tab)));
        exit;
    }
    public function save() {
        $this->authorize();
        check_admin_referer('rebrandino_save', 'rebrandino_nonce');
        $tab = isset($_POST['rebrandino_tab']) && is_string($_POST['rebrandino_tab']) ? sanitize_key(wp_unslash($_POST['rebrandino_tab'])) : 'login';
        if (!in_array($tab, $this->tabs, true)) { wp_die(esc_html__('Invalid settings section.', 'rebrandino')); }
        if ($tab === 'login') {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Fully normalized by clean_login().
            $incoming = isset($_POST['rebrandino_login']) && is_array($_POST['rebrandino_login']) ? wp_unslash($_POST['rebrandino_login']) : array();
            update_option(REBRANDINO_Store::LOGIN_KEY, REBRANDINO_Store::clean_login($incoming));
        } else {
            $data = REBRANDINO_Store::admin();
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Fully normalized by clean_admin().
            $incoming = isset($_POST['rebrandino_admin']) && is_array($_POST['rebrandino_admin']) ? wp_unslash($_POST['rebrandino_admin']) : array();
            if ($tab === 'wizard') {
                $name = isset($incoming['developer_name']) ? sanitize_text_field($incoming['developer_name']) : '';
                $url = isset($incoming['developer_url']) ? esc_url_raw($incoming['developer_url']) : '';
                $title = isset($incoming['custom_page_title']) ? sanitize_text_field($incoming['custom_page_title']) : '';
                $logo = isset($incoming['admin_bar_logo']) ? esc_url_raw($incoming['admin_bar_logo']) : '';
                $incoming = array('developer_name' => $name, 'developer_url' => $url, 'custom_page_title' => $title,
                    'admin_bar_logo' => $logo, 'side_menu_image' => $logo, 'collapsed_side_menu_image' => $logo,
                    'footer_image' => $logo, 'admin_bar_alt_text' => $name, 'side_menu_alt_text' => $name,
                    'admin_bar_url' => $url, 'footer_url' => $url, 'side_menu_link_url' => $url,
                    'dashboard_title' => $title);
            } else {
                foreach ($this->checkbox_keys($tab) as $check) { if (!isset($incoming[$check])) { $incoming[$check] = 0; } }
                if ($tab === 'dashboard') {
                    if (!isset($incoming['dashboard_widgets'])) { $incoming['dashboard_widgets'] = array(); }
                    if (!isset($incoming['dashboard_widgets_visibility_roles'])) { $incoming['dashboard_widgets_visibility_roles'] = array(); }
                    if (isset($incoming['welcome_panel']) && is_array($incoming['welcome_panel'])) {
                        foreach ($incoming['welcome_panel'] as &$panel) {
                            if (is_array($panel)) {
                                foreach (array('is_active', 'show_title', 'dismissible', 'is_fullwidth') as $flag) {
                                    if (!isset($panel[$flag])) { $panel[$flag] = 0; }
                                }
                                if (!isset($panel['visible_to'])) { $panel['visible_to'] = array(); }
                            }
                        }
                        unset($panel);
                    }
                }
                if ($tab === 'settings') {
                    // Include explicit zeroes for unchecked editor metabox controls.
                    foreach (array('post', 'page') as $post_type) {
                        foreach (array('slugdiv','postexcerpt','postcustom','commentstatusdiv','commentsdiv','authordiv','revisionsdiv','trackbacksdiv','tagsdiv-post_tag','categorydiv') as $box_id) {
                            $key = 'metabox_' . $post_type . '_' . $box_id;
                            if (!isset($incoming[$key])) { $incoming[$key] = 0; }
                        }
                    }
                }
                if ($tab === 'menus') {
                    if (!isset($incoming['menu_exempt_users'])) { $incoming['menu_exempt_users'] = array(); }
                    if (!isset($incoming['admin_menus'])) { $incoming['admin_menus'] = array('main' => array(), 'sub' => array()); }
                    if (!isset($incoming['admin_bar_menus'])) { $incoming['admin_bar_menus'] = array(); }
                }
            }
            $updated = array_merge($data, $incoming);
            update_option(REBRANDINO_Store::ADMIN_KEY, REBRANDINO_Store::clean_admin($updated));
        }
        $this->redirect($tab, 'saved');
    }
    public function preview_panel() {
        if (!current_user_can('manage_options')) { wp_send_json_error(null, 403); }
        check_ajax_referer('rebrandino_preview_panel', 'nonce');
        // Sanitize untrusted HTML before rendering the preview response.
        $raw = isset($_POST['panel_html']) && is_string($_POST['panel_html']) ? wp_kses_post(wp_unslash($_POST['panel_html'])) : '';
        $type = isset($_POST['panel_type']) && is_string($_POST['panel_type']) ? sanitize_text_field(wp_unslash($_POST['panel_type'])) : 'html';
        $id = isset($_POST['panel_page']) ? absint(wp_unslash($_POST['panel_page'])) : 0;
        $html = '';
        if ($type === 'html') { $html = wp_kses_post($raw); }
        elseif (in_array($type, array('page', 'Elementor', 'Beaver Builder'), true) && $id) {
            $post = get_post($id);
            if ($post && $post->post_status === 'publish') {
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core content filter, not a plugin-defined hook.
                $html = wp_kses_post(apply_filters('the_content', $post->post_content));
            }
        }
        wp_send_json_success(array('html' => $html));
    }
    public function export() {
        $this->authorize();
        check_admin_referer('rebrandino_export', 'rebrandino_nonce');
        $payload = array('plugin' => 'rebrandino', 'version' => REBRANDINO_VERSION,
            'login' => REBRANDINO_Store::login(), 'admin' => REBRANDINO_Store::admin());
        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="rebrandino-settings.json"');
        header('X-Content-Type-Options: nosniff');
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON is sent with the correct MIME type, not to an HTML sink.
        echo wp_json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    public function import() {
        $this->authorize();
        check_admin_referer('rebrandino_import', 'rebrandino_nonce');
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- PHP file upload metadata is validated individually.
        $upload = isset($_FILES['rebrandino_file']) && is_array($_FILES['rebrandino_file']) ? $_FILES['rebrandino_file'] : array();
        $name = isset($upload['name']) && is_string($upload['name']) ? sanitize_file_name(wp_unslash($upload['name'])) : '';
        $tmp = isset($upload['tmp_name']) && is_string($upload['tmp_name']) ? $upload['tmp_name'] : '';
        $size = isset($upload['size']) ? absint($upload['size']) : 0;
        $error = isset($upload['error']) ? absint($upload['error']) : UPLOAD_ERR_NO_FILE;
        if ($error || $size < 2 || $size > 1048576 || strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'json' || !$tmp || !is_uploaded_file($tmp)) {
            $this->redirect('transfer', 'invalid');
        }
        if (!function_exists('WP_Filesystem')) { require_once ABSPATH . 'wp-admin/includes/file.php'; }
        WP_Filesystem();
        global $wp_filesystem;
        if (!is_object($wp_filesystem)) { $this->redirect('transfer', 'invalid'); }
        $contents = $wp_filesystem->get_contents($tmp);
        if ($contents === false) { $this->redirect('transfer', 'invalid'); }
        $parsed = json_decode($contents, true, 32);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($parsed)) { $this->redirect('transfer', 'invalid'); }
        if (isset($parsed['login']) && is_array($parsed['login']) && isset($parsed['admin']) && is_array($parsed['admin'])) {
            $login = REBRANDINO_Store::clean_login($parsed['login']);
            $admin = REBRANDINO_Store::clean_admin($parsed['admin']);
            update_option(REBRANDINO_Store::LOGIN_KEY, $login);
            update_option(REBRANDINO_Store::ADMIN_KEY, $admin);
        } else {
            // Supported import for earlier administration-only JSON exports.
            $admin = REBRANDINO_Store::clean_admin($parsed);
            update_option(REBRANDINO_Store::ADMIN_KEY, $admin);
        }
        $this->redirect('transfer', 'imported');
    }
    public function restore_panels() {
        $this->authorize();
        check_admin_referer('rebrandino_restore_panels', 'rebrandino_nonce');
        update_user_meta(get_current_user_id(), 'rebrandino_dismissed_panels', array());
        $this->redirect('dashboard', 'saved');
    }
    public function reset() {
        $this->authorize();
        check_admin_referer('rebrandino_reset', 'rebrandino_nonce');
        $scope = isset($_POST['rebrandino_scope']) && is_string($_POST['rebrandino_scope']) ? sanitize_key(wp_unslash($_POST['rebrandino_scope'])) : 'admin';
        if ($scope === 'login') { update_option(REBRANDINO_Store::LOGIN_KEY, REBRANDINO_Store::login_defaults()); }
        if ($scope === 'admin') { update_option(REBRANDINO_Store::ADMIN_KEY, REBRANDINO_Store::admin_defaults()); }
        $this->redirect('transfer', 'reset');
    }
    private function checkbox_keys($tab) {
        $list = array(
            'branding' => array('use_developer_icon_footer', 'developer_icon_admin_bar', 'developer_branding_footer', 'use_developer_side_menu_image', 'hide_wordpress_logo_and_links', 'hide_wp_version'),
            'dashboard' => array('dashboard_role_stat','hide_all_dashboard_panels','hide_at_a_glance', 'hide_activities', 'hide_recent_comments', 'hide_quick_press', 'hide_news_and_events','remove_empty_dash_panel','add_own_rss_panel','show_post_content'),
            'menus' => array('menu_rules_enabled'),
            'settings' => array('hide_admin_bar_all', 'hide_help_box', 'hide_screen_options', 'hide_nag_messages'),
        );
        return isset($list[$tab]) ? $list[$tab] : array();
    }
    public function render() {
        if (!current_user_can('manage_options')) { return; }
        $tab = $this->tab();
        $labels = array(
            'login' => __('Login page', 'rebrandino'), 'branding' => __('Branding', 'rebrandino'),
            'dashboard' => __('Dashboard', 'rebrandino'), 'menus' => __('Menus', 'rebrandino'),
            'settings' => __('Administration', 'rebrandino'), 'wizard' => __('Quick setup', 'rebrandino'),
            'transfer' => __('Import / Export', 'rebrandino'),
        );
        echo '<div class="wrap rebrandino-admin"><header class="rebrandino-head"><div><span class="rebrandino-kicker">KLEADI / REBRANDINO</span><h1>' . esc_html__('ReBrandino', 'rebrandino') . '</h1><p>' . esc_html__('Configure the login page and WordPress administration in one place.', 'rebrandino') . '</p></div><span class="rebrandino-version">v' . esc_html(REBRANDINO_VERSION) . '</span></header>';
        echo '<nav class="rebrandino-tabs" aria-label="' . esc_attr__('Settings navigation', 'rebrandino') . '">';
        foreach ($labels as $slug => $title) {
            echo '<a class="' . ($tab === $slug ? 'is-active' : '') . '" href="' . esc_url($this->page_url($slug)) . '">' . esc_html($title) . '</a>';
        }
        echo '</nav>';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display of redirected success/error notice only.
        $notice = isset($_GET['rebrandino_notice']) && is_string($_GET['rebrandino_notice']) ? sanitize_key(wp_unslash($_GET['rebrandino_notice'])) : '';
        if ($notice) {
            $text = in_array($notice, array('saved','imported','reset'), true) ? __('Settings updated.', 'rebrandino') : __('The file could not be imported.', 'rebrandino');
            echo '<div class="notice ' . ($notice === 'invalid' ? 'notice-error' : 'notice-success') . ' is-dismissible"><p>' . esc_html($text) . '</p></div>';
        }
        echo '<main class="rebrandino-content">';
        if ($tab === 'transfer') { $this->transfer_view(); }
        else {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            echo '<input type="hidden" name="action" value="rebrandino_save" /><input type="hidden" name="rebrandino_tab" value="' . esc_attr($tab) . '" />';
            wp_nonce_field('rebrandino_save', 'rebrandino_nonce');
            if ($tab === 'login') { $this->login_view(); }
            elseif ($tab === 'branding') { $this->branding_view(); }
            elseif ($tab === 'dashboard') { $this->dashboard_view(); }
            elseif ($tab === 'menus') { $this->menus_view(); }
            elseif ($tab === 'settings') { $this->settings_view(); }
            elseif ($tab === 'wizard') { $this->wizard_view(); }
            echo '<div class="rebrandino-actions"><button class="button button-primary button-hero" type="submit">' . esc_html__('Save changes', 'rebrandino') . '</button></div></form>';
            if ($tab === 'dashboard') {
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="rebrandino_restore_panels" />';
                wp_nonce_field('rebrandino_restore_panels', 'rebrandino_nonce');
                echo '<button class="button" type="submit">' . esc_html__('Restore dismissed welcome panels', 'rebrandino') . '</button></form>';
            }
        }
        echo '</main></div>';
    }
    private function section($title, $description = '') {
        echo '<section class="rebrandino-card"><h2>' . esc_html($title) . '</h2>';
        if ($description) { echo '<p class="rebrandino-descr">' . esc_html($description) . '</p>'; }
    }
    private function end_section() { echo '</section>'; }
    private function field($group, $key, $label, $kind = 'text', $description = '') {
        $values = $group === 'login' ? REBRANDINO_Store::login() : REBRANDINO_Store::admin();
        $value = isset($values[$key]) ? $values[$key] : '';
        $name = $group === 'login' ? 'rebrandino_login' : 'rebrandino_admin';
        $id = 'rebrandino-' . $key;
        echo '<div class="rebrandino-field"><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';
        if ($kind === 'checkbox') {
            echo '<input type="checkbox" id="' . esc_attr($id) . '" name="' . esc_attr($name . '[' . $key . ']') . '" value="1" ' . checked(!empty($value), true, false) . ' />';
        } elseif ($kind === 'textarea' || $kind === 'html') {
            echo '<textarea id="' . esc_attr($id) . '" name="' . esc_attr($name . '[' . $key . ']') . '" rows="' . ($kind === 'html' ? '6' : '4') . '" class="large-text code">' . esc_textarea($value) . '</textarea>';
        } elseif ($kind === 'image' || $kind === 'font') {
            echo '<div class="rebrandino-media"><input class="regular-text" id="' . esc_attr($id) . '" type="url" name="' . esc_attr($name . '[' . $key . ']') . '" value="' . esc_attr($value) . '" /> <button type="button" class="button rebrandino-select-media" data-target="' . esc_attr($id) . '" data-type="' . esc_attr($kind) . '">' . esc_html__('Choose', 'rebrandino') . '</button><button type="button" class="button rebrandino-clear-media" data-target="' . esc_attr($id) . '">' . esc_html__('Clear', 'rebrandino') . '</button></div>';
            echo '<div class="rebrandino-media-preview">' . ($kind === 'image' && $value ? '<img src="' . esc_url($value) . '" alt="" />' : '') . '</div>';
        } else {
            $type = in_array($kind, array('color','url','number'), true) ? $kind : 'text';
            echo '<input class="' . ($type === 'color' ? 'rebrandino-color' : 'regular-text') . '" id="' . esc_attr($id) . '" type="' . esc_attr($type) . '" name="' . esc_attr($name . '[' . $key . ']') . '" value="' . esc_attr($value) . '" ' . ($type === 'number' ? 'min="1" max="500"' : '') . ' />';
        }
        if ($description) { echo '<p class="description">' . esc_html($description) . '</p>'; }
        echo '</div>';
    }
    private function select($key, $label, $options) {
        $current = REBRANDINO_Store::setting($key, '');
        echo '<div class="rebrandino-field"><label for="rebrandino-' . esc_attr($key) . '">' . esc_html($label) . '</label><select id="rebrandino-' . esc_attr($key) . '" name="rebrandino_admin[' . esc_attr($key) . ']">';
        foreach ($options as $value => $name) { echo '<option value="' . esc_attr($value) . '" ' . selected($current, $value, false) . '>' . esc_html($name) . '</option>'; }
        echo '</select></div>';
    }
    private function login_view() {
        $this->section(__('Login screen', 'rebrandino'), __('Authentication stays entirely inside WordPress.', 'rebrandino'));
        $this->field('login','logo_url',__('Login logo','rebrandino'),'image');
        $this->field('login','logo_link',__('Logo destination','rebrandino'),'url');
        $this->field('login','logo_title',__('Logo alternative text','rebrandino'));
        $this->field('login','form_title',__('Heading','rebrandino'));
        $this->field('login','form_subtitle',__('Description','rebrandino'));
        $this->field('login','accent_color',__('Accent color','rebrandino'),'color');
        $this->field('login','font_url',__('Custom font (local recommended)','rebrandino'),'font',__('The site font is used by default when available from WordPress typography settings. Selecting a custom font overrides it on the entire login screen.', 'rebrandino'));
        $this->field('login','hide_language_switcher',__('Hide language selector on login page','rebrandino'),'checkbox');
        $this->field('login','hide_back_to_site',__('Hide return-to-site link on login page','rebrandino'),'checkbox');
        $this->field('login','logo_width',__('Logo width (px)','rebrandino'),'number');
        $this->field('login','logo_height',__('Logo height (px)','rebrandino'),'number');
        echo '<p><a class="button" href="' . esc_url(wp_login_url()) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Preview login page', 'rebrandino') . '</a></p>';
        $this->end_section();
    }
    private function branding_view() {
        $this->section(__('Site and agency identity', 'rebrandino'));
        $this->field('admin','developer_name',__('Agency name','rebrandino'));
        $this->field('admin','developer_url',__('Agency website','rebrandino'),'url');
        $this->field('admin','custom_page_title',__('Administration browser title','rebrandino'));
        $this->field('admin','hide_wordpress_logo_and_links',__('Hide WordPress toolbar logo','rebrandino'),'checkbox');
        $this->field('admin','hide_wp_version',__('Hide footer version label','rebrandino'),'checkbox');
        $this->end_section();
        $this->section(__('Toolbar identity', 'rebrandino'));
        $this->field('admin','admin_bar_logo',__('Toolbar logo','rebrandino'),'image');
        $this->field('admin','admin_bar_url',__('Toolbar logo link','rebrandino'),'url');
        $this->field('admin','admin_bar_alt_text',__('Logo accessible name','rebrandino'));
        $this->field('admin','admin_bar_howdy_text',__('Account greeting','rebrandino'));
        $this->field('admin','admin_bar_logo_width',__('Logo width','rebrandino'),'number');
        $this->field('admin','developer_icon_admin_bar',__('Use agency icon in toolbar','rebrandino'),'checkbox');
        $this->field('admin','developer_icon',__('Agency icon','rebrandino'),'image');
        $this->end_section();
        $this->section(__('Sidebar and editor', 'rebrandino'));
        $this->field('admin','side_menu_image',__('Sidebar image','rebrandino'),'image');
        $this->field('admin','collapsed_side_menu_image',__('Collapsed sidebar image','rebrandino'),'image');
        $this->field('admin','side_menu_link_url',__('Sidebar image link','rebrandino'),'url');
        $this->field('admin','side_menu_alt_text',__('Sidebar image description','rebrandino'));
        $this->field('admin','developer_side_menu_image',__('Agency sidebar image','rebrandino'),'image');
        $this->field('admin','use_developer_side_menu_image',__('Use agency sidebar image','rebrandino'),'checkbox');
        $this->select('gutenberg_exit_icon',__('Block editor exit icon','rebrandino'),array(''=>__('Default','rebrandino'),'exit-icon'=>__('Default exit icon','rebrandino'),'admin-bar-logo'=>__('Toolbar logo','rebrandino'),'custom-icon'=>__('Custom icon','rebrandino')));
        $this->field('admin','gutenberg_exit_custom_icon',__('Custom editor icon','rebrandino'),'image');
        $this->end_section();
        $this->section(__('Footer identity', 'rebrandino'));
        $this->field('admin','footer_text',__('Footer text','rebrandino'));
        $this->field('admin','footer_html',__('Footer HTML','rebrandino'),'html',__('Permitted HTML is filtered for safety.','rebrandino'));
        $this->field('admin','footer_image',__('Footer image','rebrandino'),'image');
        $this->field('admin','footer_url',__('Footer link','rebrandino'),'url');
        $this->field('admin','use_developer_icon_footer',__('Use agency icon in footer','rebrandino'),'checkbox');
        $this->field('admin','developer_icon_footer_url',__('Agency footer link','rebrandino'),'url');
        $this->field('admin','developer_branding_footer',__('Use agency name as footer credit','rebrandino'),'checkbox');
        $this->end_section();
    }
    private function role_checkboxes($name, $selected) {
        echo '<div class="rebrandino-checkbox-grid">';
        foreach (wp_roles()->roles as $key => $role) {
            echo '<label><input type="checkbox" name="' . esc_attr($name . '[]') . '" value="' . esc_attr($key) . '" ' . checked(in_array($key, (array) $selected, true), true, false) . ' /> ' . esc_html(translate_user_role($role['name'])) . '</label>';
        }
        echo '</div>';
    }
    private function dashboard_view() {
        $a = REBRANDINO_Store::admin();
        $this->section(__('Dashboard layout', 'rebrandino'));
        $this->field('admin','dashboard_title',__('Dashboard heading','rebrandino'));
        $this->field('admin','dashboard_icon',__('Dashboard icon','rebrandino'),'image');
        foreach (array('dashboard_role_stat'=>__('Apply dashboard widget rules by role','rebrandino'), 'hide_all_dashboard_panels'=>__('Hide all regular dashboard widgets','rebrandino'), 'hide_at_a_glance'=>__('Hide At a Glance','rebrandino'), 'hide_activities'=>__('Hide Activity','rebrandino'), 'hide_recent_comments'=>__('Hide Recent Comments','rebrandino'), 'hide_quick_press'=>__('Hide Quick Draft','rebrandino'), 'hide_news_and_events'=>__('Hide WordPress Events and News','rebrandino'), 'remove_empty_dash_panel'=>__('Remove unused widget placeholder borders','rebrandino')) as $key=>$name) { $this->field('admin',$key,$name,'checkbox'); }
        echo '<div class="rebrandino-field"><strong>' . esc_html__('Roles affected by dashboard rules', 'rebrandino') . '</strong>';
        $this->role_checkboxes('rebrandino_admin[dashboard_widgets_visibility_roles]', $a['dashboard_widgets_visibility_roles']);
        echo '</div>';
        $widget_names = array('wp_dashboard_site_health'=>__('Site Health','rebrandino'),'wp_dashboard_right_now'=>__('At a Glance','rebrandino'), 'dashboard_activity'=>__('Activity','rebrandino'),'dashboard_quick_press'=>__('Quick Draft','rebrandino'), 'dashboard_primary'=>__('Events and News','rebrandino'));
        echo '<div class="rebrandino-field"><strong>' . esc_html__('Additional widgets to hide', 'rebrandino') . '</strong><div class="rebrandino-checkbox-grid">';
        foreach ($widget_names as $id=>$title) { echo '<label><input type="checkbox" name="rebrandino_admin[dashboard_widgets][]" value="' . esc_attr($id) . '" ' . checked(in_array($id, (array) $a['dashboard_widgets'], true), true, false) . ' /> ' . esc_html($title) . '</label>'; }
        foreach ((array) $a['dashboard_widgets'] as $id) { if (!isset($widget_names[$id])) { echo '<label><input type="checkbox" name="rebrandino_admin[dashboard_widgets][]" value="' . esc_attr($id) . '" checked /> ' . esc_html($id) . '</label>'; } }
        echo '</div></div>';
        $this->end_section();
        $this->section(__('Welcome panels', 'rebrandino'), __('Two optional panels may show HTML or content from an existing page.', 'rebrandino'));
        echo '<p class="description">' . esc_html__('Dismissed panels can be restored for your account.', 'rebrandino') . '</p>';
        for ($i=0; $i<2; $i++) { $this->panel_editor($i, $a['welcome_panel'][$i]); }
        $this->end_section();
        $this->section(__('RSS feed widget', 'rebrandino'), __('When enabled, the server requests the specified feed provider.', 'rebrandino'));
        $this->field('admin','add_own_rss_panel',__('Enable optional RSS widget','rebrandino'),'checkbox');
        $this->field('admin','rss_feed_address',__('Feed URL','rebrandino'),'url');
        $this->field('admin','rss_title',__('Widget title','rebrandino'));
        $this->field('admin','rss_logo',__('Feed icon','rebrandino'),'image');
        $this->field('admin','rss_introduction',__('Introduction','rebrandino'),'html');
        $this->field('admin','rss_feed_number_of_item',__('Number of entries','rebrandino'),'number');
        $this->field('admin','show_post_content',__('Show excerpts','rebrandino'),'checkbox');
        $this->end_section();
    }
    private function panel_editor($i, $p) {
        echo '<fieldset class="rebrandino-panel"><legend>' . esc_html(__('Panel', 'rebrandino') . ' ' . ($i+1)) . '</legend>';
        foreach (array('is_active'=>__('Enable panel','rebrandino'),'show_title'=>__('Show title','rebrandino'),'dismissible'=>__('Allow dismissal','rebrandino'),'is_fullwidth'=>__('Full width','rebrandino')) as $key=>$name) {
            echo '<label class="rebrandino-inline-check"><input type="checkbox" name="rebrandino_admin[welcome_panel][' . esc_attr($i) . '][' . esc_attr($key) . ']" value="1" ' . checked(!empty($p[$key]), true, false) . ' /> ' . esc_html($name) . '</label>';
        }
        echo '<div class="rebrandino-field"><label>' . esc_html__('Panel title','rebrandino') . '</label><input class="regular-text" name="rebrandino_admin[welcome_panel][' . esc_attr($i) . '][title]" value="' . esc_attr($p['title']) . '" /></div>';
        echo '<div class="rebrandino-field"><label>' . esc_html__('Content type','rebrandino') . '</label><select name="rebrandino_admin[welcome_panel][' . esc_attr($i) . '][template_type]">';
        foreach (array('html'=>__('HTML','rebrandino'),'page'=>__('WordPress page','rebrandino'),'Elementor'=>'Elementor','Beaver Builder'=>'Beaver Builder') as $type=>$name) { echo '<option value="' . esc_attr($type) . '" ' . selected($p['template_type'], $type, false) . '>' . esc_html($name) . '</option>'; }
        echo '</select></div><div class="rebrandino-field"><label>' . esc_html__('Panel HTML','rebrandino') . '</label><textarea class="large-text code" rows="5" name="rebrandino_admin[welcome_panel][' . esc_attr($i) . '][description]">' . esc_textarea($p['description']) . '</textarea></div>';
        $pages = get_posts(array('post_type'=>'page','post_status'=>'publish','posts_per_page'=>100,'orderby'=>'title','order'=>'ASC','suppress_filters'=>false));
        foreach (array('page_id_page'=>__('Page for regular content','rebrandino'),'page_id_elementor'=>__('Elementor page','rebrandino'),'page_id_beaver'=>__('Beaver Builder page','rebrandino')) as $key=>$name) {
            echo '<div class="rebrandino-field"><label>' . esc_html($name) . '</label><select name="rebrandino_admin[welcome_panel][' . esc_attr($i) . '][' . esc_attr($key) . ']"><option value="0">' . esc_html__('Choose a page','rebrandino') . '</option>';
            foreach ($pages as $page) { echo '<option value="' . esc_attr($page->ID) . '" ' . selected(absint($p[$key]), $page->ID, false) . '>' . esc_html($page->post_title) . '</option>'; }
            echo '</select></div>';
        }
        echo '<div class="rebrandino-field"><strong>' . esc_html__('Visible to roles','rebrandino') . '</strong>';
        $this->role_checkboxes('rebrandino_admin[welcome_panel][' . $i . '][visible_to]', $p['visible_to']);
        echo '</div><button type="button" class="button rebrandino-preview-panel">' . esc_html__('Preview panel content', 'rebrandino') . '</button><div class="rebrandino-panel-preview" aria-live="polite"></div></fieldset>';
    }
    private function menus_view() {
        $s = REBRANDINO_Store::admin();
        $this->section(__('Menu visibility', 'rebrandino'), __('Hiding menu items changes the interface only, not permissions.', 'rebrandino'));
        $this->field('admin','menu_rules_enabled',__('Enable menu visibility rules','rebrandino'),'checkbox');
        echo '<div class="rebrandino-field"><strong>' . esc_html__('Exempt administrator accounts', 'rebrandino') . '</strong><p class="description">' . esc_html__('Selected users see all menus regardless of the visibility rules.', 'rebrandino') . '</p><div class="rebrandino-checkbox-grid">';
        $users = get_users(array('role'=>'administrator','orderby'=>'display_name','number'=>200));
        foreach ($users as $user) { echo '<label><input type="checkbox" name="rebrandino_admin[menu_exempt_users][]" value="' . esc_attr($user->ID) . '" ' . checked(in_array($user->ID, array_map('absint',(array)$s['menu_exempt_users']), true), true, false) . ' /> ' . esc_html($user->display_name) . '</label>'; }
        echo '</div></div>';
        echo '<h3>' . esc_html__('Sidebar menus to hide', 'rebrandino') . '</h3><p class="description">' . esc_html__('Checked menus will be hidden from non-exempt accounts.', 'rebrandino') . '</p>';
        $catalog = REBRANDINO_Menu_Visibility::sidebar_catalog();
        echo '<div class="rebrandino-menu-grid">';
        foreach ($catalog as $slug=>$section) {
            echo '<div class="rebrandino-menu-group"><label><input type="checkbox" name="rebrandino_admin[admin_menus][main][]" value="' . esc_attr($slug) . '" ' . checked(in_array($slug, (array)$s['admin_menus']['main'], true), true, false) . ' ' . disabled(in_array($slug,array('index.php','options-general.php'),true),true,false) . ' /> <strong>' . esc_html($section['name']) . '</strong></label>';
            foreach ($section['children'] as $child) {
                $id = $slug . '::' . $child['slug'];
                echo '<label class="rebrandino-sub"><input type="checkbox" name="rebrandino_admin[admin_menus][sub][]" value="' . esc_attr($id) . '" ' . checked(in_array($id, (array) $s['admin_menus']['sub'], true), true, false) . ' ' . disabled($slug === 'options-general.php',true,false) . ' /> ' . esc_html($child['name']) . '</label>';
            }
            echo '</div>';
        }
        echo '</div>';
        echo '<h3>' . esc_html__('Toolbar items to hide', 'rebrandino') . '</h3><div class="rebrandino-checkbox-grid">';
        $catalog = REBRANDINO_Menu_Visibility::toolbar_catalog();
        if (!$catalog) { $catalog = array('wp-logo'=>'WordPress','updates'=>'Updates','comments'=>'Comments','new-content'=>'New content','site-name'=>'Site'); }
        foreach ($catalog as $id=>$title) {
            if (in_array($id,array('my-account','user-actions','logout','top-secondary'),true)) { continue; }
            echo '<label><input type="checkbox" name="rebrandino_admin[admin_bar_menus][]" value="' . esc_attr($id) . '" ' . checked(in_array($id,(array)$s['admin_bar_menus'],true),true,false) . ' /> ' . esc_html($title ?: $id) . '</label>';
        }
        echo '</div>';
        $this->end_section();
    }
    private function settings_view() {
        $this->section(__('Administration options', 'rebrandino'));
        $this->field('admin','hide_admin_bar_all',__('Hide frontend toolbar','rebrandino'),'checkbox');
        $this->field('admin','hide_help_box',__('Hide contextual help','rebrandino'),'checkbox');
        $this->field('admin','hide_screen_options',__('Hide Screen Options','rebrandino'),'checkbox');
        $this->field('admin','hide_nag_messages',__('Hide noncritical maintenance notices','rebrandino'),'checkbox');
        $this->end_section();
        $this->section(__('Edit screen panels', 'rebrandino'), __('These choices affect only the edit screen interface.', 'rebrandino'));
        $s = REBRANDINO_Store::admin();
        $boxes = array('slugdiv'=>__('Slug','rebrandino'),'postexcerpt'=>__('Excerpt','rebrandino'),'postcustom'=>__('Custom fields','rebrandino'),'commentstatusdiv'=>__('Discussion','rebrandino'),'commentsdiv'=>__('Comments','rebrandino'),'authordiv'=>__('Author','rebrandino'),'revisionsdiv'=>__('Revisions','rebrandino'),'trackbacksdiv'=>__('Trackbacks','rebrandino'),'tagsdiv-post_tag'=>__('Tags','rebrandino'),'categorydiv'=>__('Categories','rebrandino'));
        foreach (array('post'=>__('Posts','rebrandino'),'page'=>__('Pages','rebrandino')) as $post_type=>$label) {
            echo '<h3>' . esc_html($label) . '</h3><div class="rebrandino-checkbox-grid">';
            foreach ($boxes as $id=>$name) {
                $key = 'metabox_' . $post_type . '_' . $id;
                echo '<label><input type="checkbox" name="rebrandino_admin[' . esc_attr($key) . ']" value="1" ' . checked(!empty($s[$key]),true,false) . ' /> ' . esc_html($name) . '</label>';
            }
            echo '</div>';
        }
        $this->end_section();
    }
    private function wizard_view() {
        $this->section(__('Quick setup', 'rebrandino'), __('Set your company identity across the toolbar, dashboard, sidebar and footer.', 'rebrandino'));
        $this->field('admin','developer_name',__('Company or agency name','rebrandino'));
        $this->field('admin','developer_url',__('Company website','rebrandino'),'url');
        $this->field('admin','custom_page_title',__('Dashboard and browser title','rebrandino'));
        $this->field('admin','admin_bar_logo',__('Company logo','rebrandino'),'image');
        $this->end_section();
    }
    private function transfer_view() {
        $this->section(__('Backup settings', 'rebrandino'), __('Export both the login page and administration settings as JSON.', 'rebrandino'));
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="rebrandino_export" />';
        wp_nonce_field('rebrandino_export','rebrandino_nonce');
        echo '<button type="submit" class="button button-primary">' . esc_html__('Export JSON', 'rebrandino') . '</button></form>';
        $this->end_section();
        $this->section(__('Restore settings', 'rebrandino'), __('Import a ReBrandino backup, or an administration settings JSON file from an earlier version.', 'rebrandino'));
        echo '<form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="rebrandino_import" />';
        wp_nonce_field('rebrandino_import', 'rebrandino_nonce');
        echo '<input type="file" name="rebrandino_file" required accept=".json,application/json" /> <button class="button button-primary">' . esc_html__('Import JSON', 'rebrandino') . '</button></form>';
        $this->end_section();
        $this->section(__('Reset settings', 'rebrandino'), __('Reset a single area. Existing backups and old database values are not deleted.', 'rebrandino'));
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="rebrandino-reset-form"><input type="hidden" name="action" value="rebrandino_reset" />';
        wp_nonce_field('rebrandino_reset', 'rebrandino_nonce');
        echo '<select name="rebrandino_scope"><option value="admin">' . esc_html__('Administration only','rebrandino') . '</option><option value="login">' . esc_html__('Login only','rebrandino') . '</option></select> <button class="button" type="submit">' . esc_html__('Reset selected area','rebrandino') . '</button></form>';
        $this->end_section();
    }
}
