<?php

declare(strict_types=1);
namespace SalsaNor\Assistant;

const BEAT_BASE = 'https://beat.salsanor.no';
const BEAT_CATALOG = 'sa_beat_catalog';
const BEAT_MACHINES = ['salsa', 'merengue'];

function parse_beat_machine(string $xml, string $machine): array
{
    if (!in_array($machine, BEAT_MACHINES, true) || strlen($xml) > 1048576 || preg_match('/<!\s*(DOCTYPE|ENTITY)/i', $xml)) {
        throw new \RuntimeException('Invalid Beat source');
    }
    $previous = libxml_use_internal_errors(true);
    try { $document = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA); }
    finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
    if ($document === false) throw new \RuntimeException('Invalid Beat XML');
    $nodes = $document->xpath('/*[local-name()="Machine"]/*[local-name()="instrumentList"]/*');
    if (!$nodes || count($nodes) > 64) throw new \RuntimeException('Invalid instrument list');
    $instruments = [];
    foreach ($nodes as $node) {
        $id = strtolower($node->getName()); $title = trim((string) $node['title']);
        if (!preg_match('/^[a-z][a-z0-9_-]{0,40}$/D', $id) || !$title) throw new \RuntimeException('Invalid instrument');
        $programs = $node->xpath('./*[local-name()="programs"]/*[local-name()="Program"]');
        if (!$programs || count($programs) > 128) continue;
        $rows = [];
        foreach ($programs as $index => $program) {
            $name = trim((string) $program['title']);
            if (!$name || mb_strlen($name) > 200) throw new \RuntimeException('Invalid program');
            $rows[] = ['index' => $index, 'title' => plain($name), 'key' => substr(hash('sha256', $name), 0, 16)];
        }
        $instruments[] = ['id' => $id, 'title' => plain($title), 'programs' => $rows];
    }
    if (!$instruments) throw new \RuntimeException('No Beat programs');
    return ['id' => $machine, 'title' => ucfirst($machine), 'revision' => hash('sha256', $xml), 'instruments' => $instruments];
}

function refresh_beat_catalog(): ?array
{
    if (get_transient('sa_beat_retry')) return null;
    try {
        $machines = [];
        foreach (BEAT_MACHINES as $machine) {
            $result = wp_safe_remote_get(BEAT_BASE . '/assets/machines/' . $machine . '.xml', [
                'timeout' => 5, 'redirection' => 0, 'limit_response_size' => 1048577,
                'headers' => ['Accept' => 'application/xml'],
            ]);
            if (is_wp_error($result) || wp_remote_retrieve_response_code($result) !== 200) throw new \RuntimeException('Beat unavailable');
            $machines[] = parse_beat_machine(wp_remote_retrieve_body($result), $machine);
        }
        $data = ['updated_at' => time(), 'machines' => $machines];
        update_option(BEAT_CATALOG, $data, false); source_read('beat');
        return $data;
    } catch (\Throwable $error) {
        set_transient('sa_beat_retry', 1, 15 * MINUTE_IN_SECONDS);
        return null;
    }
}

function beat_response(): \WP_REST_Response
{
    $data = get_option(BEAT_CATALOG, []);
    if (empty($data['updated_at']) || time() - $data['updated_at'] > DAY_IN_SECONDS) $data = refresh_beat_catalog() ?? $data;
    if (empty($data['machines']) || time() - ($data['updated_at'] ?? 0) > 7 * DAY_IN_SECONDS) return response(['error' => 'beat_unavailable', 'fallback_url' => BEAT_BASE], 503);
    return response($data + ['stale' => time() - $data['updated_at'] > DAY_IN_SECONDS, 'fallback_url' => BEAT_BASE]);
}

function register_beat(): void
{
    register_rest_route(REST, '/rhythms', ['methods' => 'GET, POST', 'permission_callback' => '__return_true', 'callback' => __NAMESPACE__ . '\\beat_response']);
}
