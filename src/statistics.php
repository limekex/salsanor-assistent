<?php
declare(strict_types=1);
namespace SalsaNor\Assistant;

const SEARCH_RETENTION_DAYS = 30;
// Only this domain vocabulary may be retained as a phrase. Unknown text is counted without text.
const SEARCH_VOCABULARY = 'jeg du vi dere er det en et pa i til og om for med kan ma har ha skal vil meg deg seg som a hva hvordan hvilke hvilket hvor nar hvem noen noe trenger bor finn finne finnes onske onsker gjerne ta begynne begynner danse passer leter ser etter vis neste starter starte start kurs kurset kursene nybegynner nybegynnere nybegynnerkurs nybegynnerkurset intro introkurs salsa rueda casino son bachata merengue kizomba mambo chachacha cha cubansk cubanske nivaa niva ovet videregaende avansert apent litt dans danser dansekurs salsakurs kursleder instruktor instruktorer underviser undervisning undervisningen leder kursstart kurskveld time tid tidspunkt dag dato mandag tirsdag onsdag torsdag fredag lordag sondag helg helgen i dag morgen januar februar mars april mai juni juli august september oktober november desember vinter var sommer host oslo trondheim norge salsanor medlem medlemskap medlemskapet medlemspris pris priser koster kostnad ung alder gyldig gyldighet melde meld pamelding registrering venteliste full fullt ledig ledige plass plasser partner partnere dansepartner partnerbytte alene sko klaer antrekk musikk takten takt rytme rytmesans rytmer clave guiro conga campana tumbao cowbell spill spille beat prove kontakt kontaktinformasjon kalender arrangement arrangementer festival kongress rueda congress kurssted adresse sted finner komme kommer hvordan hvem hvorfor betaling betale betaler bytte niva avlyst avmeld avmelde refusjon avbestilling rabatt student uten ikke utenom ogsa denne dets annet ny nytt nye oss dere meg takk the an you we is are do does can must to in of on and have how what which need should my me be at it who when where why find a course courses class classes register for would like want show dance beginner beginners introduction intermediate advanced improver improvers next starts starting start lesson lessons session sessions level levels shoes clothing clothes partner partners alone music rhythm rhythms beat play practice price prices cost costs membership member members valid validity age young student discount waiting list cancellation cancel refund contact event events calendar weekend monday tuesday wednesday thursday friday saturday sunday january february march april may june july august september october november december today tomorrow norway cuban open full available place places join up sign registration instructor teacher teachers teaches teaching dress wear no not without change help cuanto cuesta cuando quien quienes que como donde cual cuales necesito puedo tengo hay es son el la los las un una de del para por proximo proxima quiero buscar encontrar empieza comienza soy curso cursos clase clases principiante principiantes iniciacion basico intermedio avanzado avanzados nivel niveles baile bailar musica ritmo pareja solo sola zapatos ropa precio precios socio socios afiliacion contacto correo evento eventos calendario fin semana lunes martes miercoles jueves viernes sabado domingo enero febrero marzo abril mayo junio julio agosto septiembre octubre noviembre diciembre hoy manana noruega profesora profesor profesores ensena enseña inscripcion inscribirme inscribir inscribirse ayuda gracias con sin no y o';

function search_stats_table(): string
{
    global $wpdb;
    return $wpdb->prefix . 'sa_search_stats';
}

function install_search_stats(): void
{
    if (get_option('sa_search_stats_schema') === '1') return;
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = search_stats_table();
    dbDelta("CREATE TABLE $table (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        bucket_hash varchar(64) NOT NULL,
        day date NOT NULL,
        lang varchar(8) NOT NULL,
        phrase varchar(200) NOT NULL,
        outcome varchar(24) NOT NULL,
        hits bigint(20) unsigned NOT NULL DEFAULT 1,
        PRIMARY KEY  (id),
        UNIQUE KEY bucket_hash (bucket_hash),
        KEY day (day)
    ) " . $wpdb->get_charset_collate() . ';');
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table) {
        update_option('sa_search_stats_schema', '1', false);
    }
}

function prune_search_stats(): void
{
    if (get_option('sa_search_stats_schema') !== '1') return;
    global $wpdb;
    $wpdb->query($wpdb->prepare('DELETE FROM ' . search_stats_table() . ' WHERE day < %s', now()->modify('-29 days')->format('Y-m-d')));
}

/** Conservative contact-data filter, not a guarantee that a phrase is anonymous. */
function measurable_phrase(string $phrase): ?string
{
    $phrase = trim((string) preg_replace('/\s+/u', ' ', plain($phrase)));
    if (mb_strlen($phrase) < 2 || mb_strlen($phrase) > 200) return null;
    if (preg_match('/@|https?:|www\.|\b(jeg heter|my name|me llamo|min adresse|my address|mi direccion|fodselsnummer)\b/u', search_text($phrase))
        || preg_match_all('/\d/u', $phrase) >= 7) return null;
    $words = explode(' ', normalized_phrase($phrase));
    static $allowed;
    $allowed ??= array_fill_keys(explode(' ', SEARCH_VOCABULARY), true);
    foreach ($words as $word) if (!isset($allowed[$word]) && !preg_match('/^\d{1,4}$/D', $word)) return null;
    return implode(' ', $words);
}

function search_outcome(array $data, int $status): string
{
    if ($status >= 400) return 'error';
    if (!empty($data['courses']['items'])) return 'courses';
    return in_array($data['type'] ?? '', ['answer', 'choices', 'actions', 'no_match', 'contextual'], true) ? $data['type'] : 'no_match';
}

function record_search(string $phrase, string $lang, array $data, int $status): bool
{
    if (!insights_enabled() || !isset(LANGUAGES[$lang])) return false;
    $phrase = measurable_phrase($phrase) ?? '';
    install_search_stats();
    if (get_option('sa_search_stats_schema') !== '1') return false;
    prune_search_stats();
    global $wpdb;
    $day = now()->format('Y-m-d'); $outcome = search_outcome($data, $status);
    $hash = hash('sha256', "$day|$lang|$outcome|$phrase"); $table = search_stats_table();
    // Atomic counts; no user ID, IP, cookie ID, referrer or exact timestamp is stored.
    $increment=$wpdb->prepare("UPDATE $table SET hits = hits + 1 WHERE bucket_hash = %s AND hits < 99999", $hash);
    if ($wpdb->query($increment)===1) return true;
    if ((int) $wpdb->get_var("SELECT COUNT(*) FROM $table") >= 1000) return false;
    $inserted=$wpdb->query($wpdb->prepare("INSERT IGNORE INTO $table (bucket_hash,day,lang,phrase,outcome,hits) VALUES (%s,%s,%s,%s,%s,1)", $hash, $day, $lang, $phrase, $outcome));
    return $inserted===1 || ($inserted===0 && $wpdb->query($increment)===1);
}

function register_search_stats(): void
{
    add_action('init', static function (): void {
        if (!wp_next_scheduled('sa_prune_search_stats')) wp_schedule_event(time() + DAY_IN_SECONDS, 'daily', 'sa_prune_search_stats');
    });
    add_action('sa_prune_search_stats', __NAMESPACE__ . '\\prune_search_stats');
    register_deactivation_hook(FILE, static fn () => wp_clear_scheduled_hook('sa_prune_search_stats'));
    add_action('admin_post_sa_delete_search_stats', static function (): void {
        if (!current_user_can('manage_options')) wp_die('Forbidden', '', ['response' => 403]);
        check_admin_referer('sa_delete_search_stats');
        global $wpdb;
        $id = absint($_POST['stat_id'] ?? 0);
        if (get_option('sa_search_stats_schema') === '1') {
            if ($id) $wpdb->delete(search_stats_table(), ['id' => $id], ['%d']);
            else $wpdb->query('DELETE FROM ' . search_stats_table());
        }
        if (!$id && get_option('sa_help_stats_schema')==='1') $wpdb->query('DELETE FROM '.insights_table());
        wp_safe_redirect(admin_url('options-general.php?page=salsanor-assistent&tab=statistics')); exit;
    });
}

function statistics_settings(array $settings, string $lang): void
{
    ?>
    <label><input type="checkbox" name="<?= esc_attr(OPTION) ?>[search_statistics]" value="1" <?php checked(!empty($settings['search_statistics'])); ?>> <?= esc_html(label($lang, 'Enable search and usage statistics')) ?></label>
    <p><?= esc_html(label($lang, 'Counts and recognized search phrases are stored locally for 30 days. Unknown words and possible personal information are counted without the phrase. No visitor identifiers or raw text are sent to Google.')) ?></p>
    <p><?= esc_html(label($lang, 'Includes page suggestions, action clicks and answer ratings. No visitor identifiers are stored.')) ?></p>
    <?php
}

function statistics_report(string $lang): void
{
    if (!current_user_can('manage_options')) return;
    insights_report($lang);
    prune_search_stats(); global $wpdb;
    $rows = get_option('sa_search_stats_schema') === '1'
        ? $wpdb->get_results('SELECT * FROM ' . search_stats_table() . ' ORDER BY hits DESC, day DESC LIMIT 100', ARRAY_A) : [];
    echo '<h2>' . esc_html(label($lang, 'Searches in the last 30 days')) . '</h2>';
    if (!$rows) { echo '<p>' . esc_html(label($lang, 'No searches yet.')) . '</p>'; editorial_report($lang); return; }
    echo '<div class="sa-report-scroll" tabindex="0" role="region" aria-label="'.esc_attr(label($lang,'Searches in the last 30 days')).'"><table class="widefat striped"><caption class="screen-reader-text">' . esc_html(label($lang, 'Searches in the last 30 days')) . '</caption><thead><tr>';
    foreach (['Question','Language','Result','Count','Date','Delete'] as $column) echo '<th scope="col">' . esc_html(label($lang, $column)) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr><th scope="row">' . esc_html($row['phrase'] ?: label($lang, 'Search text not stored')) . '</th>';
        $outcomes = ['contextual'=>'Help with this page', 'courses'=>'Courses', 'answer'=>'FAQ answer', 'choices'=>'Suggestions', 'actions'=>'Suggested action', 'no_match'=>'No results', 'error'=>'Source unavailable'];
        foreach (['lang','outcome','hits','day'] as $field) echo '<td>' . esc_html($field === 'outcome' ? label($lang, $outcomes[$row[$field]] ?? 'No results') : $row[$field]) . '</td>';
        echo '<td>'; search_stats_delete_form((int) $row['id'], $lang); echo '</td></tr>';
    }
    echo '</tbody></table></div>'; search_stats_delete_form(0, $lang); editorial_report($lang);
}

function search_stats_delete_form(int $id, string $lang): void
{
    ?><form method="post" action="<?= esc_url(admin_url('admin-post.php')) ?>">
        <input type="hidden" name="action" value="sa_delete_search_stats"><input type="hidden" name="stat_id" value="<?= $id ?>">
        <?php wp_nonce_field('sa_delete_search_stats'); ?>
        <button class="button" type="submit"><?= esc_html(label($lang, $id ? 'Delete' : 'Delete all statistics')) ?></button>
    </form><?php
}
