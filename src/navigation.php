<?php

declare(strict_types=1);

namespace SalsaNor\Assistant;

const OPTION = 'salsanor_assistent';
const REST = 'salsanor-assistent/v1';

function language(): string
{
    $locale = (string) (apply_filters('wpml_current_language', null) ?: determine_locale());
    return str_starts_with(strtolower($locale), 'en') ? 'en' : 'nb';
}

function label(string $lang, string $nb, string $en): string
{
    // Both supported languages ship with the plugin, including sites without WPML.
    return translate($lang === 'en' ? $en : $nb, 'salsanor-assistent');
}

function oslo(): \DateTimeZone
{
    return new \DateTimeZone('Europe/Oslo');
}

function now(): \DateTimeImmutable
{
    return apply_filters('salsanor_assistent_now', new \DateTimeImmutable('now', oslo()));
}

function defaults(): array
{
    return [
        'enabled' => true,
        'audience' => 'everyone',
        'figure' => 'Guiro',
        'pages' => [],
        'memberships' => [
            ['type' => 'regular', 'year' => 2027, 'rule_nb' => '', 'rule_en' => '',
                'from' => '2026-12-01', 'until' => '2028-01-01', 'confirmed' => '2026-12-01',
                'url' => 'https://www.letsreg.com/no/register/salsanormedlem2027'],
            ['type' => 'ung', 'year' => 0, 'rule_nb' => 'Medlemskapet gjelder til og med året du fyller 23.',
                'rule_en' => 'Membership is valid through the year you turn 23.',
                'from' => '', 'until' => '', 'confirmed' => '2026-12-01',
                'url' => 'https://www.letsreg.com/no/register/SN_UNG#/'],
        ],
        'contacts' => ['norway' => 'post@salsanor.no', 'oslo' => 'oslo@salsanor.no', 'trondheim' => 'kontakt@salsanortrondheim.no'],
    ];
}

function options(): array
{
    return wp_parse_args(get_option(OPTION, []), defaults());
}

function https_url(string $url): string
{
    $parts = wp_parse_url($url);
    return $parts && strtolower($parts['scheme'] ?? '') === 'https' && !empty($parts['host'])
        && !isset($parts['user']) && !isset($parts['pass']) && ($parts['port'] ?? 443) === 443
        ? esc_url_raw($url, ['https']) : '';
}

function landing(string $key, string $lang): array
{
    $base = 'https://www.salsanor.no';
    $about = '/en/about-salsanor-building-the-joy-of-dance-in-norway-since-1999/';
    $paths = [
        'courses' => ['nb' => '/kurs/', 'en' => '/en/course/'],
        'membership' => ['nb' => '/om-oss/medlemskap-hos-salsanor/', 'en' => $about . 'become-a-member-of-salsanor-benefits-discounts-and-a-dance-network/'],
        'contact' => ['nb' => '/om-oss/kontakt-oss/', 'en' => $about . 'contact-us/'],
    ];
    $pages = options()['pages'][$key] ?? [];
    $nb = (int) ($pages['nb'] ?? 0);
    $id = (int) ($pages[$lang] ?? 0);
    if (!$id && $lang === 'en' && $nb && has_filter('wpml_object_id')) {
        $id = (int) apply_filters('wpml_object_id', $nb, 'page', false, 'en');
        if ($id === $nb) {
            $id = 0;
        }
    }

    $permalink = static function (int $id): string {
        return $id && get_post_type($id) === 'page' && get_post_status($id) === 'publish'
            && get_post_field('post_password', $id) === '' ? (string) get_permalink($id) : '';
    };
    if ($url = $permalink($id)) {
        return ['url' => $url, 'norwegian' => false];
    }
    if ($lang === 'en' && ($url = $permalink($nb))) {
        return ['url' => $url, 'norwegian' => true];
    }
    return ['url' => $base . $paths[$key][$lang], 'norwegian' => false];
}

function navigation(string $lang, ?\DateTimeImmutable $now = null): array
{
    $settings = options();
    $clock = ($now ?? now())->setTimezone(oslo());
    $today = $clock->format('Y-m-d');
    $expires = null;
    $primary = [
        'courses' => label($lang, 'Finn kurs og meld deg på', 'Find a course and register'),
        'membership' => label($lang, 'Bli medlem', 'Become a member'),
        'contact' => label($lang, 'Kontakt oss', 'Contact us'),
    ];
    foreach ($primary as $key => $title) {
        $primary[$key] = ['label' => $title] + landing($key, $lang);
    }
    $memberships = [];
    foreach ($settings['memberships'] as $product) {
        foreach ([$product['from'], $product['until']] as $boundary) {
            if ($boundary > $today) {
                $time = (new \DateTimeImmutable($boundary, oslo()))->getTimestamp();
                $expires = $expires ? min($expires, $time) : $time;
            }
        }
        if (($product['from'] && $today < $product['from']) || ($product['until'] && $today >= $product['until'])) {
            continue;
        }
        $ung = $product['type'] === 'ung';
        $memberships[] = [
            'type' => $product['type'],
            'label' => $ung ? 'SalsaNor UNG' : sprintf(label($lang, 'Ordinært medlemskap %d', 'Regular membership %d'), $product['year']),
            'year' => $ung ? null : $product['year'],
            'rule' => $product['rule_' . $lang] ?: $product['rule_nb'],
            'norwegian' => $lang === 'en' && !$product['rule_en'] && $product['rule_nb'] !== '',
            'url' => $product['url'],
            'host' => wp_parse_url($product['url'], PHP_URL_HOST),
        ];
    }
    $roles = [
        'norway' => label($lang, 'Norge · generelle henvendelser', 'Norway · general enquiries'),
        'oslo' => label($lang, 'Oslo · kurs', 'Oslo · courses'),
        'trondheim' => label($lang, 'Trondheim · lokallag', 'Trondheim · local branch'),
    ];
    $contacts = [];
    foreach ($settings['contacts'] as $key => $email) {
        $contacts[] = ['id' => $key, 'label' => $roles[$key], 'email' => $email, 'url' => 'mailto:' . $email];
    }

    return ['lang' => $lang, 'now' => $clock->getTimestamp(), 'expires_at' => $expires,
        'items' => ['primary' => $primary, 'memberships' => $memberships, 'contacts' => $contacts]];
}
