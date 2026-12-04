<?php
/** Standalone tests of production season validation and Oslo date boundaries. */
declare(strict_types=1);
namespace SalsaNor\Assistant;
require __DIR__ . '/../src/navigation.php';
require __DIR__ . '/../src/settings.php';
require __DIR__ . '/../src/languages.php';
require __DIR__ . '/../src/seasons.php';
function get_user_locale() { return 'nb_NO'; }
function determine_locale() { return 'nb_NO'; }
function translate($value, $domain) { return $value; }
function has_filter($name) { return false; }
function apply_filters($name, $value, ...$args) { return $value; }
function add_settings_error(...$args) { $GLOBALS['errors'][] = $args; }
function check($actual, $expected, $message) {
    if ($actual !== $expected) throw new \RuntimeException($message . ': ' . json_encode($actual));
    $GLOBALS['checks'] = ($GLOBALS['checks'] ?? 0) + 1;
}
$previous = ['spring' => ['enabled' => true, 'from' => '2026-03-01', 'until' => '2026-05-01']];
$input = [
    'summer' => ['enabled' => '1', 'from' => '2026-05-01', 'until' => '2026-09-01'],
    'christmas' => ['enabled' => '1', 'from' => '2026-12-01', 'until' => '2027-01-07'],
];
$seasons = sanitize_seasons($input, $previous);
check($seasons['summer']['enabled'], true, 'Valid period saved');
check($seasons['spring']['enabled'], false, 'Unchecked period disabled');
foreach ([['2026-02-30','2026-03-10'], ['2026-12-01','2026-12-01'], ['2027-01-01','2026-12-01'], [[], '2027-01-01']] as [$from,$until]) {
    check(sanitize_seasons(['summer' => ['enabled'=>1,'from'=>$from,'until'=>$until]],$previous),$previous,'Invalid range retains previous settings');
}
check(sanitize_seasons(['spring'=>['enabled'=>1,'from'=>'2026-04-01','until'=>'2026-06-01']] + $input,$previous),$previous,'Overlap rejected');
check(sanitize_seasons($previous + $input,[])['summer']['from'],'2026-05-01','Touching periods allowed');
$settings=['figure'=>'Campana','seasons'=>$seasons];
foreach ([['2026-11-30T22:59:59Z',''],['2026-11-30T23:00:00Z','christmas'],['2027-01-06T22:59:59Z','christmas'],['2027-01-06T23:00:00Z',''],['2027-12-01T12:00:00Z','']] as [$date,$season]) {
    $a=appearance(new \DateTimeImmutable($date),$settings);
    check($a['season'],$season,'Inclusive start/exclusive end and explicit year');
    check($a['figure'],'Campana','Selected figure retained');
}
$dst=['figure'=>'Guiro','seasons'=>['spring'=>['enabled'=>true,'from'=>'2026-03-29','until'=>'2026-03-30']]];
$a=appearance(new \DateTimeImmutable('2026-03-29T00:00:00+01:00'),$dst);
check($a['expires_at']-$a['now'],23*3600,'DST period is 23 real hours');
$dst['seasons']['spring']=['enabled'=>true,'from'=>'2026-10-25','until'=>'2026-10-26'];
$a=appearance(new \DateTimeImmutable('2026-10-25T00:00:00+02:00'),$dst);
check($a['expires_at']-$a['now'],25*3600,'Autumn DST period is 25 hours');
check(appearance(new \DateTimeImmutable('2026-12-01'),['figure'=>'bad','seasons'=>[]])['figure'],'Guiro','Unknown figure fallback');
foreach (['halloween','newyear','easter','winter','congress','nationalday'] as $key) {
    $saved = sanitize_seasons([$key=>['enabled'=>1,'from'=>'2027-05-17','until'=>'2027-05-18']], []);
    check($saved[$key]['enabled'], true, 'New occasion can be enabled: ' . $key);
    $settings = ['figure'=>'Sving','seasons'=>$saved];
    check(appearance(new \DateTimeImmutable('2027-05-17T00:00:00+02:00'), $settings)['season'], $key, 'New occasion starts at Oslo midnight');
    check(appearance(new \DateTimeImmutable('2027-05-18T00:00:00+02:00'), $settings)['season'], '', 'New occasion ends exclusively');
}
check(count(SEASON_PROPS), 10, 'All ten occasions available');
check(sanitize_seasons(['winter'=>['enabled'=>1,'from'=>'2026-12-01','until'=>'2027-03-01'],'christmas'=>['enabled'=>1,'from'=>'2026-12-15','until'=>'2027-01-01']],$previous),$previous,'Winter overlap preserves previous settings');
echo $GLOBALS['checks'] . " season checks passed\n";
