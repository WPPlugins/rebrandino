<?php
/**
 * Plugin Name: ReBrandino
 * Description: Customize the login screen, dashboard, and WordPress admin branding.
 * Version: 1.0.3
 * Author: Kleadi
 * Author URI: https://kleadi.com/
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: rebrandino
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('REBRANDINO_VERSION', '1.0.3');
define('REBRANDINO_PATH', plugin_dir_path(__FILE__));
define('REBRANDINO_URL', plugin_dir_url(__FILE__));

require_once REBRANDINO_PATH . 'includes/class-rebrandino-store.php';
require_once REBRANDINO_PATH . 'includes/class-rebrandino-login.php';
require_once REBRANDINO_PATH . 'includes/class-rebrandino-admin-effects.php';
require_once REBRANDINO_PATH . 'includes/class-rebrandino-dashboard.php';
require_once REBRANDINO_PATH . 'includes/class-rebrandino-menu-visibility.php';
require_once REBRANDINO_PATH . 'includes/class-rebrandino-admin-page.php';

final class REBRANDINO_Plugin {
    private static $instance;

    public static function instance() {
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array('REBRANDINO_Store', 'migrate_once'), 9);
        new REBRANDINO_Login();
        new REBRANDINO_Admin_Effects();
        new REBRANDINO_Dashboard();
        new REBRANDINO_Menu_Visibility();
        new REBRANDINO_Admin_Page();
        add_filter('plugin_action_links_' . plugin_basename(__FILE__), array($this, 'plugin_links'));
    }

    public function plugin_links($links) {
        array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=rebrandino-settings')) . '">' . esc_html__('Settings', 'rebrandino') . '</a>');
        return $links;
    }

}
register_activation_hook(__FILE__, array('REBRANDINO_Store', 'migrate_once'));
add_action('plugins_loaded', array('REBRANDINO_Plugin', 'instance'), 9);
