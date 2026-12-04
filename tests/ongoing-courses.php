<?php
use function SalsaNor\Assistant\{project_courses,ask_response};
use const SalsaNor\Assistant\REST;
if (!defined('ABSPATH') || wp_get_environment_type() !== 'local' || !str_contains(ABSPATH, 'salsanor-phase-b-wp')) {
    throw new RuntimeException('Isolated WordPress fixture required');
}
require_once __DIR__ . '/course-search-fixture.php';
$checks = 0;
function ongoing_check(bool $ok, string $message): void {
    global $checks; $checks++;
    if (!$ok) throw new RuntimeException($message);
}
$now = strtotime('2026-12-03T12:00:00+01:00');
$make = static function (int $id, string $first, string $last, string $status): array {
    return ['id'=>$id, 'period_id'=>1, 'title'=>'Salsa', 'level_name'=>'Nybegynner', 'dance_style'=>'Salsa',
        'status'=>$status, 'first'=>$first, 'last'=>$last, 'dropin_only'=>$status === 'dropin',
        'registration_url'=>'https://example.org/register/' . $id,
        'sessions'=>[['starts_at'=>$first, 'ends_at'=>date(DATE_ATOM, strtotime($first) + 3600), 'timezone'=>'Europe/Oslo'],
            ['starts_at'=>date(DATE_ATOM, strtotime($last) - 3600), 'ends_at'=>$last, 'timezone'=>'Europe/Oslo']]];
};
$groups = [];
foreach (['available','full','closed','dropin'] as $i=>$status) {
    $groups[] = $make(110+$i, '2026-11-01T18:00:00+01:00', '2026-12-10T19:00:00+01:00', $status);
}
$groups[] = $make(120, '2027-01-05T18:00:00+01:00', '2027-02-09T19:00:00+01:00', 'available');
foreach (['ended','cancelled'] as $i=>$status) $groups[] = $make(130+$i, '2026-11-01T18:00:00+01:00', '2026-12-10T19:00:00+01:00', $status);
$groups[] = $make(132, '2026-10-01T18:00:00+02:00', '2026-11-01T19:00:00+01:00', 'available');
$catalog = ['now'=>$now,'expires_at'=>null,'periods'=>[1=>['title'=>'Kurs']], 'groups'=>$groups];
$detail = static fn ($period,$id) => 'https://example.org/course/' . $id;
$project = static fn ($filters=[], $data=null, $lang='nb') => project_courses($data ?? $catalog, $filters, $lang, $detail);
$normal = $project(['q'=>'nybegynner']);
$current = $project(['q'=>'nybegynner','show_ongoing'=>true]);
ongoing_check($normal['items'][0]['id'] === 120, 'Upcoming start outranks next evening of an ongoing series');
ongoing_check(array_slice(array_column($current['items'],'id'),0,4) === [110,111,112,113], 'Checked option prioritizes ongoing series across registration statuses');
ongoing_check($normal['total'] === $current['total'], 'The option changes priority without hiding valid catalog results');
foreach ($current['items'] as $item) {
    ongoing_check($item['ongoing'] === in_array($item['id'],[110,111,112,113],true), 'Accurate lifecycle badge for ' . $item['id']);
    if (in_array($item['status'],['full','closed','ended','cancelled','dropin'],true)) {
        ongoing_check(!in_array('registration',array_column($item['actions'],'kind'),true), 'Badge does not create registration eligibility');
    }
}
ongoing_check($normal['expires_at'] === strtotime('2026-12-10T19:00:00+01:00'), 'Refresh when a series ends');
$next = $project(['q'=>'Når er neste nybegynnerkurs?', 'show_ongoing'=>true]);
ongoing_check(array_column($next['items'],'id') === [120], 'Explicit next-start question stays future-only');

$boundary = $catalog; $boundary['groups'] = [$groups[0]];
$boundary['now'] = strtotime($groups[0]['first']);
ongoing_check($project([], $boundary)['items'][0]['ongoing'], 'Inclusive start boundary');
$boundary['now'] = strtotime($groups[0]['last']);
ongoing_check(!$project([], $boundary)['items'][0]['ongoing'], 'Exclusive end boundary');
$boundary['now'] = $now; unset($boundary['groups'][0]['last']);
ongoing_check($project([], $boundary)['items'][0]['ongoing'], 'Legacy catalog derives end from real evenings');
$boundary['groups'][0]['sessions'][1]['status'] = 'cancelled';
ongoing_check(!$project([], $boundary)['items'][0]['ongoing'], 'Cancelled remaining evening cannot keep a series ongoing');
$boundary['groups'][0]['first'] = null;
ongoing_check(!$project([], $boundary)['items'][0]['ongoing'], 'Missing start does not imply ongoing');

$GLOBALS['sa_course_fixture'] = $catalog; $GLOBALS['sa_course_page'] = 0;
$responses = [];
foreach (['nb','en','es'] as $lang) {
    foreach (['false','true'] as $value) {
        $request = new WP_REST_Request('POST','/' . REST . '/courses');
        $request->set_query_params(['lang'=>$lang,'show_ongoing'=>$value]);
        $request->set_header('Content-Type','application/json');
        $request->set_body(wp_json_encode(['q'=>'nybegynner']));
        $response = rest_do_request($request);
        ongoing_check($response->get_status() === 200, 'REST accepts boolean option in ' . $lang);
        $responses[$lang][$value] = $response->get_data();
        ongoing_check($response->get_data()['items'][0]['id'] === ($value === 'true' ? 110 : 120), 'REST applies explicit ' . $value . ' in ' . $lang);
    }
}
ongoing_check(ask_response('nybegynner','nb','nb')->get_data()['courses']['items'][0]['id'] === 120, 'Unified question search also prioritizes new starts');
$out = getcwd() . '/verification/0.7.1'; if (!is_dir($out)) mkdir($out,0777,true);
file_put_contents($out . '/course-responses.json', wp_json_encode($responses,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) . "\n");
$report = ['passed'=>true,'checks'=>$checks,'source'=>'Synthetic RegiNor first/last/sessions contract'];
file_put_contents($out . '/php-tests.json', wp_json_encode($report,JSON_PRETTY_PRINT) . "\n");
echo wp_json_encode($report) . "\n";
