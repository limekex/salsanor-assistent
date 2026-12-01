<?php

declare(strict_types=1);

namespace SalsaNor\Assistant;

const OPTION = 'salsanor_assistent';
const REST = 'salsanor-assistent/v1';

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
        'corner' => 'bottom-right',
        'offset_x' => 16,
        'offset_y' => 16,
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
    $target = site_language($lang);
    $id = (int) ($pages[$lang] ?? 0);
    $otherLang = $lang === 'en' ? 'nb' : 'en';
    $otherId = (int) ($pages[$otherLang] ?? 0);
    $permalink = static function (int $pageId, string $code): string {
        if (!$pageId || get_post_type($pageId) !== 'page' || get_post_status($pageId) !== 'publish' || get_post_field('post_password', $pageId) !== '') {
            return '';
        }
        return with_site_language($code, static function () use ($pageId, $code): string {
            $url = get_permalink($pageId);
            return $url ? (string) apply_filters('wpml_permalink', $url, $code, true) : '';
        });
    };
    if ($url = $permalink($id, $target)) {
        return ['url' => $url, 'norwegian' => false];
    }
    if ($otherId && has_filter('wpml_object_id')) {
        $translation = (int) apply_filters('wpml_object_id', $otherId, 'page', false, $target);
        if ($translation !== $otherId && ($url = $permalink($translation, $target))) {
            return ['url' => $url, 'norwegian' => false];
        }
    }
    if ($lang === 'en' && ($url = $permalink($otherId, site_language('nb')))) {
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
        'courses' => label($lang, 'Find a course and register'),
        'membership' => label($lang, 'Become a member'),
        'contact' => label($lang, 'Contact us'),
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
        $rule = $product['rule_' . $lang];
        $norwegian = false;
        if ($lang === 'en' && $rule === '' && $product['rule_nb'] !== '') {
            $rule = (string) apply_filters('wpml_translate_single_string', $product['rule_nb'], STRING_CONTEXT, rule_name($product), site_language($lang));
            $norwegian = $rule === $product['rule_nb'];
        }
        $memberships[] = [
            'type' => $product['type'],
            'label' => $ung ? 'SalsaNor UNG' : sprintf(label($lang, 'Regular membership %d'), $product['year']),
            'year' => $ung ? null : $product['year'],
            'rule' => $rule,
            'norwegian' => $norwegian,
            'url' => $product['url'],
            'host' => wp_parse_url($product['url'], PHP_URL_HOST),
        ];
    }
    $roles = [
        'norway' => label($lang, 'Norway · general enquiries'),
        'oslo' => label($lang, 'Oslo · courses'),
        'trondheim' => label($lang, 'Trondheim · local branch'),
    ];
    $contacts = [];
    foreach ($settings['contacts'] as $key => $email) {
        $contacts[] = ['id' => $key, 'label' => $roles[$key], 'email' => $email, 'url' => 'mailto:' . $email];
    }

    return ['lang' => $lang, 'now' => $clock->getTimestamp(), 'expires_at' => $expires,
        'items' => ['primary' => $primary, 'memberships' => $memberships, 'contacts' => $contacts]];
}
