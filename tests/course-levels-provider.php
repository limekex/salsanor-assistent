<?php
/** Test-only adapters matching RegiNor's authenticated repository and public catalog. */
namespace SalsaNor\Tests;
if (!defined('ABSPATH') || wp_get_environment_type() !== 'local' || !str_contains(ABSPATH, 'salsanor-phase-b-wp')) throw new \RuntimeException('Disposable fixture required');
add_action('init', static fn () => register_post_type('rnl_level', ['public' => false, 'capability_type' => 'post', 'map_meta_cap' => true]));
namespace RegiNor\Lite\Domain\Publication;
interface Clock { public function now(): \DateTimeImmutable; }
namespace RegiNor\Lite\Infrastructure;
class CourseRepository {
    public function get(int $id, ?string $kind = null): array {
        if (!current_user_can('edit_post', $id) || get_post_type($id) !== 'rnl_level' || !in_array(get_post_status($id), ['draft','publish'], true)) throw new \RuntimeException('Unavailable');
        return ['data' => get_post_meta($id, '_sa_level_data', true)];
    }
}
class Wpml {
    public static function data(int $id, string $kind, array $data): array {
        return $data['translations'][apply_filters('wpml_current_language', null)] ?? $data;
    }
}
namespace RegiNor\Lite\Frontend;
class Catalog {
    public function __construct($clock) {}
    public function read(): array {
        $state = get_option('_sa_levels_fixture', []);
        if (!empty($state['fail'])) throw new \RuntimeException('Synthetic source failure');
        $catalog = $state['catalog'];
        foreach ($catalog['groups'] as &$group) {
            $level = get_post_meta($group['level_id'], '_sa_level_data', true);
            if (!in_array(get_post_status($group['level_id']), ['draft','publish'], true)) { $group['level_id']=0; $group['level_help']=''; $group['level_name']=''; continue; }
            $text = \RegiNor\Lite\Infrastructure\Wpml::data($group['level_id'], 'level', $level);
            $group['level_name'] = $text['title']; $group['level_help'] = $text['description'];
            $group['level'] = $group['prerequisites'][apply_filters('wpml_current_language', null)] ?? '';
        }
        return $catalog;
    }
}
class PublicSite {
    public static function pageId(): int { return (int) (get_option('_sa_levels_fixture')['pages'][apply_filters('wpml_current_language', null)] ?? 0); }
}
