<?php

declare(strict_types=1);
namespace SalsaNor\Assistant;

const CACHE_TAG = 'salsanor_assistent';

function live_headers(): array
{
    return ['Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
        'CDN-Cache-Control' => 'no-store', 'Cloudflare-CDN-Cache-Control' => 'no-store'];
}

function assistant_rest_request(\WP_REST_Request $request): bool
{
    return str_starts_with($request->get_route(), '/' . REST . '/');
}

function prevent_rest_cache($result, $server, \WP_REST_Request $request)
{
    if (assistant_rest_request($request)) {
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
        do_action('litespeed_control_set_nocache', 'SalsaNor assistant live data');
    }
    return $result;
}

function live_rest_response($result, $server, \WP_REST_Request $request)
{
    if (assistant_rest_request($request) && $result instanceof \WP_REST_Response) {
        foreach (live_headers() as $name => $value) $result->header($name, $value);
        $result->header('X-SalsaNor-Assistant-Version', VERSION);
    }
    return $result;
}

function refresh_cache_version(): void
{
    if (get_option('sa_cache_version') === VERSION) return;
    update_option('sa_cache_version', VERSION, false);
    // Includes legacy pages without our tag and LiteSpeed's generated CSS/JS.
    do_action('litespeed_purge_all', 'SalsaNor assistant version changed');
}

function purge_assistant_settings(): void
{
    do_action('litespeed_purge', CACHE_TAG);
}

function register_cache(): void
{
    add_filter('rest_pre_dispatch', __NAMESPACE__ . '\\prevent_rest_cache', -100, 3);
    add_filter('rest_post_dispatch', __NAMESPACE__ . '\\live_rest_response', PHP_INT_MAX, 3);
    add_action('init', __NAMESPACE__ . '\\refresh_cache_version', 20);
    // Tag public pages even while disabled, so enabling the assistant invalidates them too.
    add_action('wp', static function (): void {
        if (!is_admin() && !is_feed() && !is_embed()) do_action('litespeed_tag_add', CACHE_TAG);
    });
    add_action('update_option_' . OPTION, __NAMESPACE__ . '\\purge_assistant_settings');
    add_action('add_option_' . OPTION, __NAMESPACE__ . '\\purge_assistant_settings');
    register_activation_hook(FILE, static function (): void {
        delete_option('sa_cache_version'); refresh_cache_version();
    });
    register_deactivation_hook(FILE, static function (): void {
        do_action('litespeed_purge_all', 'SalsaNor assistant deactivated');
    });
}
