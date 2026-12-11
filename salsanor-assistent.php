<?php
/**
 * Plugin Name: SalsaNor-assistent
 * Description: Kurs, medlemskap, spørsmål og kalender for SalsaNor.
 * Version: 0.12.4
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
const VERSION = '0.12.4';
foreach (['languages', 'navigation', 'cache', 'settings', 'seasons', 'courses', 'course-levels', 'faq', 'events', 'statistics', 'insights', 'editorial', 'questions', 'beat', 'context', 'context-settings', 'context-lookup', 'context-help', 'invitations', 'invitation-settings', 'panel'] as $module) {
    require __DIR__ . '/src/' . $module . '.php';
}

register_cache();
register_search_stats();
register_insights();
register_editorial();

add_action('init', static function (): void {
    add_shortcode('salsanor_assistent', __NAMESPACE__ . '\\render_panel');
});
add_action('wp_enqueue_scripts', __NAMESPACE__ . '\\assets');
add_filter('wp_headers', __NAMESPACE__ . '\\panel_cache_headers', PHP_INT_MAX);
add_action('wp_footer', static function (): void {
    echo render_panel(); // All dynamic markup is escaped in the renderer.
});
add_action('rest_api_init', __NAMESPACE__ . '\\register_routes');
add_action('rest_api_init', __NAMESPACE__ . '\\register_context_routes');
add_action('rest_api_init', __NAMESPACE__ . '\\register_context_lookup');
add_action('rest_api_init', __NAMESPACE__ . '\\register_context_help');
add_action('rest_api_init', __NAMESPACE__ . '\\register_invitation_routes');
add_action('rest_api_init', __NAMESPACE__ . '\\register_knowledge_routes');
add_action('rest_api_init', __NAMESPACE__ . '\\register_beat');
add_action('salsanor_refresh_beat', __NAMESPACE__ . '\\refresh_beat_catalog');
add_action('init', static function (): void {
    if (!wp_next_scheduled('salsanor_refresh_beat')) wp_schedule_event(time() + 60, 'daily', 'salsanor_refresh_beat');
});
register_deactivation_hook(FILE, static fn () => wp_clear_scheduled_hook('salsanor_refresh_beat'));
register_knowledge_hooks();
add_action('admin_init', __NAMESPACE__ . '\\register_settings');
add_action('admin_init', __NAMESPACE__ . '\\register_wpml_strings');
add_action('update_option_' . OPTION, __NAMESPACE__ . '\\register_wpml_strings');
add_action('add_option_' . OPTION, __NAMESPACE__ . '\\register_wpml_strings');
add_action('admin_enqueue_scripts', static function (string $hook): void {
    if ($hook === 'settings_page_salsanor-assistent') {
        wp_enqueue_style('salsanor-assistent-settings', plugins_url('assets/settings.css', FILE), [], (string) filemtime(__DIR__ . '/assets/settings.css'));
        wp_enqueue_script('salsanor-assistent-context-lookup', plugins_url('assets/context-lookup.js', FILE), [], (string) filemtime(__DIR__ . '/assets/context-lookup.js'), true);
        wp_enqueue_script('salsanor-assistent-settings', plugins_url('assets/settings.js', FILE), ['salsanor-assistent-context-lookup'], (string) filemtime(__DIR__ . '/assets/settings.js'), true);
        wp_enqueue_script('salsanor-assistent-invitation-settings', plugins_url('assets/invitation-settings.js', FILE), ['salsanor-assistent-settings'], (string) filemtime(__DIR__ . '/assets/invitation-settings.js'), true);
    }
});
add_action('admin_menu', static function (): void {
    add_options_page('SalsaNor-assistent', 'SalsaNor-assistent', 'manage_options', 'salsanor-assistent', __NAMESPACE__ . '\\settings_page');
});
