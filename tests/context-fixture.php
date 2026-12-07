<?php
// RegiNor public adapter contract, loaded only by context.php's isolated CLI tests.
namespace RegiNor\Lite\Domain\Publication;
interface Clock { public function now(): \DateTimeImmutable; }
namespace RegiNor\Lite\Frontend;
class Catalog {
    public function __construct($clock) {}
    public function read(): array {
        if (!empty($GLOBALS['sa_context_fail'])) throw new \RuntimeException('Synthetic source failure');
        return $GLOBALS['sa_context_catalog'];
    }
}
class PublicSite {
    public static function pageId(): int {
        if (!empty($GLOBALS['sa_context_page_fail'])) throw new \RuntimeException('Synthetic provider page error');
        return (int) ($GLOBALS['sa_context_pages'][apply_filters('wpml_current_language',null)]['courses'] ?? 0);
    }
}
class PublicRoutes {
    public static function enabled(): bool {
        if (!empty($GLOBALS['sa_context_routes_fail'])) throw new \RuntimeException('Synthetic provider rewrite error');
        return true;
    }
    public static function url(int $period, ?int $group = null, ?string $language = null): string {
        $language ??= apply_filters('wpml_current_language',null);
        $root = \SalsaNor\Assistant\context_home($language) . 'kursrekke/';
        return $root . ($period ? ($language === 'es' ? 'primavera-' : ($language === 'en' ? 'spring-' : 'var-')) . $period . '/' : '') . ($group ? 'salsa-' . $group . '/' : '');
    }
    public static function resolve(array $catalog, string $periodSlug, string $groupSlug = '', ?string $language = null): ?array {
        foreach ($catalog['periods'] as $p) {
            if (basename(rtrim(self::url($p['id'],null,$language),'/')) !== $periodSlug) continue;
            if ($groupSlug === '') return ['period'=>$p['id'],'group'=>null];
            foreach($catalog['groups'] as $g) if($g['period_id']===$p['id'] && 'salsa-'.$g['id']===$groupSlug) return ['period'=>$p['id'],'group'=>$g['id']];
        }
        return null;
    }
}
