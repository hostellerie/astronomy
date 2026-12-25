<?php
/**
 * Astronomy | Presentation and locale smoke tests (GPL-2.0-only).
 * @package Astronomy
 */
$mockLanguage = 'english';
function COM_getLanguage()
{
    global $mockLanguage;
    return $mockLanguage;
}
function COM_getCharset()
{
    return 'iso-8859-1';
}
require dirname(__DIR__) . '/lib/render.php';
function astronomy_test_render($ok, $label)
{
    if (!$ok) {
        fwrite(STDERR, "FAIL $label\n");
        exit(1);
    }
    echo "PASS $label\n";
}
$en = require dirname(__DIR__) . '/language/en.php';
$fr = require dirname(__DIR__) . '/language/fr.php';
astronomy_test_render(array_keys($en) === array_keys($fr), 'English/French translation parity');
astronomy_test_render(astronomy_ui_h('A & "B" {current page}') === 'A &amp; &quot;B&quot; &#123;current page&#125;', 'escape text and template tokens');
astronomy_test_render(astronomy_ui_charset('Été • 🌙') === '&#201;t&#233; &#8226; &#127769;', 'legacy document preserves accents and visual markers');
$_CONF = array('site_url' => 'http://127.0.0.1', 'language' => 'french_france_utf-8', 'timezone' => 'Asia/Bangkok');
$mockLanguage = 'french_france_utf-8';
astronomy_test_render(astronomy_ui_language() === 'fr', 'effective Geeklog French locale');
$mockLanguage = 'english';
astronomy_test_render(astronomy_ui_language() === 'en', 'public presentation follows effective Geeklog English locale');
$mockLanguage = 'french_france_utf-8';
$zone = astronomy_ui_zone(array('timezone' => ''));
astronomy_test_render($zone->getName() === 'Asia/Bangkok', 'use site IANA time zone');
$now = new DateTimeImmutable('2026-12-20T12:00:00+07:00');
astronomy_test_render(astronomy_ui_month(array('x'), $now) === '2026-12', 'invalid array month uses current');
astronomy_test_render(astronomy_ui_month('2051-01', $now) === '2026-12', 'unsupported month uses current');
astronomy_test_render(astronomy_ui_month('2024-02', $now) === '2024-02', 'accept leap February');
$cal = astronomy_ui_calendar(strtotime('2024-02-12 UTC'), new DateTimeZone('UTC'), $fr, '2024-02', true);
astronomy_test_render(strpos($cal, 'février 2024') !== false && strpos($cal, '<td>29</td>') !== false
    && strpos($cal, 'scope="col"') !== false && strpos($cal, 'month=2024-03') !== false,
    'month grid, legend and accessible adjacent links');
$cfg = array('hemisphere' => 'auto', 'latitude' => -33.9, 'longitude' => 151.2);
astronomy_test_render(astronomy_ui_south($cfg), 'southern hemisphere from latitude');
$seasons = astronomy_ui_seasons(strtotime('2026-01-01 UTC'), new DateTimeZone('UTC'), $cfg, $fr);
astronomy_test_render(strpos($seasons, 'Équinoxe de mars · Automne') !== false, 'southern season names');
$moon = astronomy_ui_moon(strtotime('2026-01-01 UTC'), $zone, $cfg, $fr);
astronomy_test_render(strpos($moon, '<svg') !== false && strpos($moon, 'Prochaine nouvelle lune') !== false
    && strpos($moon, 'https://') === false, 'Moon card uses inline SVG and labels without network resources');
