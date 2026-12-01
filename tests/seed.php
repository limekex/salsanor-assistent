<?php
/**
 * Syntetiske A01–A05-data. Kjør med wp eval-file på en ny, lokal testinstallasjon.
 */
use RegiNor\Lite\Infrastructure\CourseRepository;

if (!defined('ABSPATH') || wp_get_environment_type() !== 'local' || get_option('sa_test_seeded')) {
    throw new RuntimeException('Bruk en ny lokal WordPress-testinstallasjon.');
}
wp_set_current_user((int) get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID'])[0]);
$repo = new CourseRepository();
$venue = $repo->create('venue', ['title' => 'Teststed', 'address' => 'Testgata 1']);
$room = $repo->create('room', ['title' => 'Sal A', 'venue_id' => $venue]);
$newVenue = $repo->create('venue', ['title' => 'Nytt teststed', 'address' => 'Nyveien 7']);
$newRoom = $repo->create('room', ['title' => 'Sal B', 'venue_id' => $newVenue]);
$course = $repo->create('course', [
    'title' => 'Salsa Intro', 'description' => 'Syntetisk kurs til lokal test.',
    'level_description' => 'Nybegynner', 'dance_style' => 'Salsa', 'partner_info' => 'Valgfri partner',
]);
$period = $repo->create('period', [
    'title' => 'Introkurs 2027', 'timezone' => 'Europe/Oslo', 'start_date' => '2027-02-13',
    'default_session_count' => 1, 'default_room_id' => $room, 'default_price_minor' => 10000,
    'default_price_basis' => 'person', 'show_as_upcoming' => true, 'cancelled' => false, 'breaks' => [],
    'visible_from' => '2026-11-30T23:00:00Z', 'visible_until' => '2027-05-01T00:00:00Z',
    'sales_from' => '2026-11-30T23:00:00Z', 'sales_until' => '2027-04-17T10:00:00Z',
]);
$seed = [
    'feb' => ['available', 'Salsa Intro', '2027-02-13', 'https://www.letsreg.com/no/register/sintro1302'],
    'apr' => ['available', 'Salsa Intro', '2027-04-17', 'https://www.letsreg.com/no/register/sintro1704'],
    'waiting' => ['waiting', 'Salsa venteliste', '2027-02-20', 'https://www.letsreg.com/no/register/test-waiting'],
    'dropin' => ['dropin', 'Salsa drop-in', '2027-02-27', ''],
    'closed' => ['closed', 'Salsa stengt', '2027-03-06', ''],
    'missing' => ['available', 'Salsa manglende lenke', '2027-03-13', 'https://www.letsreg.com/no/register/test-missing'],
    'external' => ['external', 'Salsa ekstern', '2027-03-20', 'https://example.org/register?a=1&b=2#start'],
];
$groups = [];
foreach ($seed as $key => [$status, $title, $firstDate, $url]) {
    $fields = [
        'title' => $title, 'first_date' => $firstDate, 'weekday' => 6, 'start_time' => '12:00', 'end_time' => '14:30',
        'registration_status' => $status, 'registration_url' => $url,
    ];
    if ($key === 'dropin') {
        $fields += ['dropin_enabled' => true, 'dropin_price_minor' => 10000];
    }
    if ($key === 'feb') {
        $fields += ['registration_until' => '2026-12-02T00:00:00Z'];
    }
    $id = $groups[$key] = $repo->createGroup($period, $course, $fields);
    $repo->confirm($repo->previewGroup($id, 1, []));
}
$closed = $repo->get($groups['closed'], 'group');
$session = $closed['data']['sessions'][0];
$repo->confirm($repo->previewSessionChange($groups['closed'], $closed['version'], $session['id'], [
    'date' => '2027-03-07', 'start_time' => '15:00', 'end_time' => '17:30', 'room_id' => $newRoom,
    'status' => 'moved', 'reason' => 'Flyttet for testen.',
]));
$repo->publish($repo->previewPublication($period, 1, true));
// Mimic a legacy row whose stored URL is no longer on RegiNor's allowlist.
$missing = $repo->get($groups['missing'], 'group');
$missing['data']['registration_url'] = 'https://unapproved.example/register';
update_post_meta($groups['missing'], 'rnl_state', wp_slash($missing));

$page = wp_insert_post([
    'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Lokale testkurs', 'post_content' => '[reginor_courses]',
]);
update_option('rnl_course_page_id', $page);
$shortcode = wp_insert_post([
    'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Test av assistent', 'post_content' => '[salsanor_assistent][salsanor_assistent]',
]);
$original = \SalsaNor\Assistant\defaults();
$original['memberships'][] = [
    'type' => 'regular', 'year' => 2026, 'rule_nb' => '', 'rule_en' => '', 'url' => 'https://example.org/medlem2026',
    'from' => '', 'until' => '2026-12-31', 'confirmed' => '2026-12-01',
];
update_option(\SalsaNor\Assistant\OPTION, $original);
update_option('sa_test_seeded', ['groups' => $groups, 'shortcode' => $shortcode]);
echo wp_json_encode(get_option('sa_test_seeded')), PHP_EOL;
