<?php
/**
 * Plugin Name: SalsaNor-assistent
 * Description: Kurs, medlemskap og kontakt for SalsaNor.
 * Version: 0.2.0
 * Requires at least: 6.8
 * Requires PHP: 8.2
 * Text Domain: salsanor-assistent
 */

declare(strict_types=1);

namespace SalsaNor\Assistant;

if (!defined('ABSPATH')) {
    exit;
}

const FILE = __FILE__;
foreach (['languages', 'navigation', 'settings', 'courses', 'panel'] as $module) {
    require __DIR__ . '/src/' . $module . '.php';
}

add_action('init', static function (): void {
    add_shortcode('salsanor_assistent', __NAMESPACE__ . '\\render_panel');
});
add_action('wp_enqueue_scripts', __NAMESPACE__ . '\\assets');
add_filter('wp_headers', __NAMESPACE__ . '\\panel_cache_headers', PHP_INT_MAX);
add_action('wp_footer', static function (): void {
    echo render_panel(); // All dynamic markup is escaped in the renderer.
});
add_action('rest_api_init', __NAMESPACE__ . '\\register_routes');
add_action('admin_init', __NAMESPACE__ . '\\register_settings');
add_action('admin_init', __NAMESPACE__ . '\\register_wpml_strings');
add_action('update_option_' . OPTION, __NAMESPACE__ . '\\register_wpml_strings');
add_action('add_option_' . OPTION, __NAMESPACE__ . '\\register_wpml_strings');
add_action('admin_enqueue_scripts', static function (string $hook): void {
    if ($hook === 'settings_page_salsanor-assistent') {
        wp_enqueue_style('salsanor-assistent-settings', plugins_url('assets/settings.css', FILE), [], (string) filemtime(__DIR__ . '/assets/settings.css'));
    }
});
add_action('admin_menu', static function (): void {
    add_options_page('SalsaNor-assistent', 'SalsaNor-assistent', 'manage_options', 'salsanor-assistent', __NAMESPACE__ . '\\settings_page');
});
