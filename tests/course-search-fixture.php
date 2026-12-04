<?php
// Contract fixture loaded only by the isolated CLI test, never by the plugin.
namespace RegiNor\Lite\Domain\Publication;
interface Clock { public function now(): \DateTimeImmutable; }
namespace RegiNor\Lite\Frontend;
class Catalog {
    public function __construct($clock) {}
    public function read(): array { return $GLOBALS['sa_course_fixture']; }
}
class PublicSite { public static function pageId():int { return $GLOBALS['sa_course_page']; } }
class PublicRoutes {
    public static function enabled():bool { return true; }
    public static function url($period,$group,$language):string { return 'https://example.org/course/'.$period.'/'.$group; }
}
