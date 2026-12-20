<?php
/**
 * Astronomy | Native Geeklog block and page presentation. GPL-2.0-only.
 * @package Astronomy
 */
require_once __DIR__ . '/moon.php';
require_once __DIR__ . '/sun.php';

/** Return the UI language (English fallback) from the native locale. */
function astronomy_ui_language()
{
    global $_CONF;
    $language = isset($_CONF['language']) ? strtolower($_CONF['language']) : '';
    return strpos($language, 'french') === 0 || preg_match('/^fr(?:[-_]|$)/', $language) ? 'fr' : 'en';
}

/** Return the current translated text map. */
function astronomy_ui_text()
{
    static $strings = array();
    $lang = astronomy_ui_language();
    if (!isset($strings[$lang])) {
        $strings[$lang] = require dirname(__DIR__) . '/language/' . $lang . '.php';
    }
    return $strings[$lang];
}

/** Escape text and attributes as UTF-8 HTML and neutralize template markers. */
function astronomy_ui_h($text)
{
    return str_replace(array('{', '}'), array('&#123;', '&#125;'),
        htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
}

/** Preserve UTF-8 text inside Geeklog documents served with a legacy encoding. */
function astronomy_ui_charset($html)
{
    if (!function_exists('COM_getCharset') || strtolower(str_replace('-', '', COM_getCharset())) === 'utf8') {
        return $html;
    }
    $escaped = preg_replace_callback('/[^\x00-\x7f]/u', function ($match) {
        $bytes = array_values(unpack('C*', $match[0]));
        $length = count($bytes);
        $masks = array(2 => 31, 3 => 15, 4 => 7);
        $code = $bytes[0] & $masks[$length];
        for ($i = 1; $i < $length; $i++) {
            $code = ($code << 6) | ($bytes[$i] & 63);
        }
        return '&#' . $code . ';';
    }, $html);
    return $escaped === null ? $html : $escaped;
}

/** Parse a native Geeklog template with pre-escaped values or owned fragments. */
function astronomy_ui_template($file, array $vars)
{
    $template = COM_newTemplate(CTL_plugin_templatePath('astronomy', 'public'));
    $template->set_file('astro_body', $file . '.thtml');
    $template->set_var($vars);
    return $template->finish($template->parse('astro_display', 'astro_body'));
}

/** Resolve the configured site-wide IANA time zone without changing PHP globals. */
function astronomy_ui_zone(array $conf)
{
    global $_CONF;
    $zone = $conf['timezone'] !== '' ? $conf['timezone']
        : (empty($_CONF['timezone']) ? date_default_timezone_get() : $_CONF['timezone']);
    try {
        return new DateTimeZone($zone);
    } catch (Exception $e) {
        return new DateTimeZone('UTC');
    }
}

/** Convert a Unix instant into a site-local DateTimeImmutable. */
function astronomy_ui_date($timestamp, DateTimeZone $zone)
{
    return (new DateTimeImmutable('@' . $timestamp))->setTimezone($zone);
}

/** Format a site-local date or time and expose its UTC ISO instant to assistive tools. */
function astronomy_ui_time($timestamp, DateTimeZone $zone, array $t, $includeDate)
{
    if ($timestamp === null) {
        return astronomy_ui_h($t['none']);
    }
    $date = astronomy_ui_date($timestamp, $zone);
    $text = $includeDate ? $date->format('j') . ' ' . $t['months'][(int) $date->format('n') - 1]
        . ' ' . $date->format('Y') . ', ' . $date->format('H:i') : $date->format('H:i');
    return '<time datetime="' . gmdate('Y-m-d\TH:i:s\Z', $timestamp) . '">' . astronomy_ui_h($text) . '</time>';
}

/** Return a label/value row collection. Values are trusted already-rendered HTML. */
function astronomy_ui_values(array $rows)
{
    $html = '<dl class="astro-values">';
    foreach ($rows as $row) {
        $html .= '<div><dt>' . astronomy_ui_h($row[0]) . '</dt><dd>' . $row[1] . '</dd></div>';
    }
    return $html . '</dl>';
}

/** Return one escaped explanatory paragraph. */
function astronomy_ui_info($text)
{
    return '<p class="astro-info">' . astronomy_ui_h($text) . '</p>';
}

/** Cache pure calculations in a bounded native cache slot, not a data table. */
function astronomy_ui_remember($slot, array $inputs, $ttl, $calculate)
{
    global $_CONF;
    static $request = array();
    $site = isset($_CONF['site_url']) ? $_CONF['site_url'] : '';
    $id = 'astronomy-' . substr(sha1($site), 0, 16) . '-' . $slot;
    $signature = sha1(serialize(array('astronomy-0.3.0-v1', $inputs)));
    if (isset($request[$id][$signature])) {
        return $request[$id][$signature];
    }
    if ($ttl > 0 && class_exists('Geeklog\Cache')) {
        $entry = \Geeklog\Cache::get($id);
        if (is_array($entry) && isset($entry['id'], $entry['value']) && $entry['id'] === $signature) {
            $request[$id][$signature] = $entry['value'];
            return $entry['value'];
        }
    }
    $result = call_user_func($calculate);
    $request[$id][$signature] = $result;
    if ($ttl > 0 && class_exists('Geeklog\Cache')) {
        \Geeklog\Cache::set($id, array('id' => $signature, 'value' => $result), $ttl);
    }
    return $result;
}

/** Determine the conventional southern view, using latitude only in Auto. */
function astronomy_ui_south(array $conf)
{
    return $conf['hemisphere'] === 'south'
        || ($conf['hemisphere'] === 'auto' && $conf['latitude'] !== '' && $conf['latitude'] < 0);
}

/** Render the Moon card body. Recompute at most once per minute. */
function astronomy_ui_moon($timestamp, DateTimeZone $zone, array $conf, array $t)
{
    $m = astronomy_ui_remember('moon', array(floor($timestamp / 60)), 120, function () use ($timestamp) {
        return astronomy_moon_today($timestamp);
    });
    // A cached event already passed must not be labelled "next".
    if ($m['next_full'] <= $timestamp || $m['next_new'] <= $timestamp) {
        $m = astronomy_moon_today($timestamp);
    }
    $pct = number_format($m['illumination'], 0) . ' %';
    $age = number_format($m['age'], 1, astronomy_ui_language() === 'fr' ? ',' : '.', '') . ' ' . $t['days'];
    return '<div class="astro-moon">' . astronomy_moon_svg($m['illumination'], $m['waxing'], astronomy_ui_south($conf))
        . '<div><h3>' . astronomy_ui_h($t[$m['phase']]) . '</h3><p>'
        . astronomy_ui_h($t[$m['waxing'] ? 'waxing' : 'waning']) . '</p></div></div>'
        . astronomy_ui_values(array(array($t['illumination'], astronomy_ui_h($pct)),
            array($t['age'], astronomy_ui_h($age)),
            array($t['next_full'], astronomy_ui_time($m['next_full'], $zone, $t, true)),
            array($t['next_new'], astronomy_ui_time($m['next_new'], $zone, $t, true))));
}

/** Render local solar times without asking for location when it is not needed. */
function astronomy_ui_sun($timestamp, DateTimeZone $zone, array $conf, array $t)
{
    if ($conf['latitude'] === '' || $conf['longitude'] === '') {
        return astronomy_ui_info($t['coordinates']);
    }
    $date = astronomy_ui_date($timestamp, $zone)->format('Y-m-d');
    $s = astronomy_ui_remember('sun', array($date, $zone->getName(), $conf['latitude'], $conf['longitude']), 3600,
        function () use ($timestamp, $zone, $conf) {
            return astronomy_sun_today($timestamp, $conf['latitude'], $conf['longitude'], $zone);
        });
    $seconds = (int) (round($s['daylight'] / 60) * 60);
    $duration = sprintf('%d h %02d min', floor($seconds / 3600), ($seconds % 3600) / 60);
    return astronomy_ui_values(array(
        array($t['sunrise'], astronomy_ui_time($s['sunrise'], $zone, $t, false)),
        array($t['sunset'], astronomy_ui_time($s['sunset'], $zone, $t, false)),
        array($t['solar_noon'], astronomy_ui_time($s['solar_noon'], $zone, $t, false)),
        array($t['daylight'], astronomy_ui_h($duration))
    )) . ($s['state'] !== 'normal' ? astronomy_ui_info($t[$s['state']]) : '');
}

/** Resolve a bounded calendar month without treating arbitrary requests as cache entries. */
function astronomy_ui_month($month, DateTimeImmutable $current)
{
    if (is_string($month) && preg_match('/^(19[7-9][0-9]|20[0-4][0-9]|2050)-(0[1-9]|1[0-2])$/D', $month)) {
        return $month;
    }
    return $current->format('Y-m');
}

/** Render the day grid and local-time legend for the four principal lunar phases. */
function astronomy_ui_calendar($timestamp, DateTimeZone $zone, array $t, $month, $showNavigation)
{
    global $_CONF;
    $current = astronomy_ui_date($timestamp, $zone);
    $ym = astronomy_ui_month($month, $current);
    $first = new DateTimeImmutable($ym . '-01 12:00:00', $zone);
    $year = (int) $first->format('Y');
    $monthNumber = (int) $first->format('n');
    $events = astronomy_ui_remember('calendar', array($ym, $zone->getName()), $ym === $current->format('Y-m') ? 3600 : 0,
        function () use ($year, $monthNumber, $zone) { return astronomy_lunar_calendar($year, $monthNumber, $zone); });
    $dates = array();
    $legend = array();
    foreach ($events as $event) {
        $day = (int) astronomy_ui_date($event['timestamp'], $zone)->format('j');
        $dates[$day] = $t[$event['phase']];
        $legend[] = array($t[$event['phase']], astronomy_ui_time($event['timestamp'], $zone, $t, true));
    }
    $html = '<table class="astro-calendar"><caption>' . astronomy_ui_h($t['months'][$monthNumber - 1] . ' ' . $year)
        . '</caption><thead><tr>';
    foreach ($t['weekdays'] as $label) {
        $html .= '<th scope="col">' . astronomy_ui_h($label) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    $offset = (int) $first->format('N') - 1;
    $last = (int) $first->format('t');
    for ($i = 0; $i < ($offset + $last); $i += 7) {
        $html .= '<tr>';
        for ($x = 0; $x < 7; $x++) {
            $day = 1 + $i + $x - $offset;
            if ($day < 1 || $day > $last) {
                $html .= '<td></td>';
            } elseif (isset($dates[$day])) {
                $html .= '<td class="astro-calendar__phase" aria-label="' . astronomy_ui_h($day . ': ' . $dates[$day])
                    . '">' . $day . '<span class="astro-calendar__marker" aria-hidden="true">●</span></td>';
            } else {
                $html .= '<td>' . $day . '</td>';
            }
        }
        $html .= '</tr>';
    }
    $base = rtrim($_CONF['site_url'], '/') . '/astronomy/';
    $html .= '</tbody></table>' . ($legend ? astronomy_ui_values($legend) : astronomy_ui_info($t['no_phases']));
    if ($showNavigation) {
        $html .= '<nav class="astro-nav" aria-label="' . astronomy_ui_h($t['calendar']) . '">';
        foreach (array('-1 month' => 'previous', '+1 month' => 'next') as $shift => $label) {
            $target = $first->modify($shift)->format('Y-m');
            if (astronomy_ui_month($target, $current) === $target) {
                $html .= '<a href="' . astronomy_ui_h($base . '?month=' . $target . '#astronomy-calendar')
                    . '">' . astronomy_ui_h($t[$label]) . '</a>';
            }
        }
        return $html . '<a href="' . astronomy_ui_h($base . '#astronomy-calendar') . '">'
            . astronomy_ui_h($t['current']) . '</a></nav>';
    }
    return $html . '<div class="astro-nav"><a href="' . astronomy_ui_h($base . '#astronomy-calendar') . '">'
        . astronomy_ui_h($t['open_calendar']) . '</a></div>';
}

/** Render the next four seasonal events and their local hemisphere labels. */
function astronomy_ui_seasons($timestamp, DateTimeZone $zone, array $conf, array $t)
{
    $events = astronomy_ui_remember('seasons', array(floor($timestamp / 300)), 600,
        function () use ($timestamp) { return astronomy_seasons($timestamp); });
    if ($events && $events[0]['timestamp'] <= $timestamp) {
        $events = astronomy_seasons($timestamp);
    }
    $names = array('march_equinox' => array('spring', 'autumn'), 'june_solstice' => array('summer', 'winter'),
        'september_equinox' => array('autumn', 'spring'), 'december_solstice' => array('winter', 'summer'));
    $south = astronomy_ui_south($conf);
    $rows = array();
    foreach ($events as $event) {
        $code = $event['event'];
        $rows[] = array($t[$code] . ' · ' . $t[$names[$code][$south ? 1 : 0]],
            astronomy_ui_time($event['timestamp'], $zone, $t, true));
    }
    return astronomy_ui_values($rows) . astronomy_ui_info($t[$south ? 'south' : 'north']);
}

/** Render one enabled module via Geeklog's theme-aware template resolver. */
function astronomy_render_block($module, $month = null, $showNavigation = false)
{
    if (!in_array($module, array('moon', 'sun', 'calendar', 'seasons'), true)) {
        return '';
    }
    $conf = astronomy_get_config();
    if (!$conf[$module . '_enabled']) {
        return '';
    }
    $zone = astronomy_ui_zone($conf);
    $t = astronomy_ui_text();
    $now = time();
    try {
        if ($module === 'moon') {
            $body = astronomy_ui_moon($now, $zone, $conf, $t);
        } elseif ($module === 'sun') {
            $body = astronomy_ui_sun($now, $zone, $conf, $t);
        } elseif ($module === 'calendar') {
            $body = astronomy_ui_calendar($now, $zone, $t, $month, $showNavigation);
        } else {
            $body = astronomy_ui_seasons($now, $zone, $conf, $t);
        }
    } catch (InvalidArgumentException $e) {
        $body = astronomy_ui_info($t['unavailable']);
    } catch (OutOfRangeException $e) {
        $body = astronomy_ui_info($t['unavailable']);
    }
    $footer = $conf['detail'] === 'detailed'
        ? astronomy_ui_info($t['estimated'] . ' · ' . $t['zone'] . ' : ' . $zone->getName()) : '';
    $classes = 'astro-card--' . $conf['palette'] . ' astro-card--' . $conf['size'] . ' astro-card--' . $conf['spacing'];
    return astronomy_ui_charset(astronomy_ui_template('card', array(
        'classes' => astronomy_ui_h($classes), 'language' => astronomy_ui_language(),
        'tag' => astronomy_ui_h($t['astronomy']), 'title' => astronomy_ui_h($t[$module]),
        'body' => $body, 'footer' => $footer
    )));
}
