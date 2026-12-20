<?php
/**
 * Astronomy | Deterministic cache tests, including exact time boundaries.
 * SPDX-License-Identifier: GPL-2.0-only
 * @package Astronomy
 */

namespace Geeklog {
    /** Native-driver test double; test Astronomy's expiry even with entries kept stale. */
    final class Cache
    {
        public static $store = array();
        public static $enabled = true;
        public static $writes = array();

        public static function isEnabled()
        {
            return self::$enabled;
        }

        public static function get($key)
        {
            return isset(self::$store[$key]) ? self::$store[$key] : null;
        }

        public static function set($key, $value, $ttl)
        {
            self::$store[$key] = $value;
            self::$writes[$key] = $ttl;
        }
    }
}

namespace {
    require __DIR__ . '/../lib/cache.php';

    /** @param bool $actual Actual result. @param string $reason Failure diagnostic. */
    function check_astro_cache($actual, $reason)
    {
        if (!$actual) {
            fwrite(STDERR, "FAIL: " . $reason . "\n");
            exit(1);
        }
    }

    /** Lunar model probe; counters expose repeat calculations. */
    function astronomy_moon_today($time)
    {
        $GLOBALS['count']['moon']++;
        $event = $GLOBALS['event'];
        return array('value' => $time, 'next_full' => $time >= $event ? $event + 86400 : $event,
            'next_new' => $event + 432000);
    }

    /** Solar model probe receiving location and timezone. */
    function astronomy_sun_today($time, $latitude, $longitude, $zone)
    {
        $GLOBALS['count']['sun']++;
        return array($latitude, $longitude, $zone->getName(),
            (new DateTimeImmutable('@' . $time))->setTimezone($zone)->format('Y-m-d'));
    }

    /** Lunar month model probe. */
    function astronomy_lunar_calendar($year, $month, $zone)
    {
        $GLOBALS['count']['calendar']++;
        return array($year, $month, $zone->getName());
    }

    /** Seasonal model probe retaining the real model's inclusive event behavior. */
    function astronomy_seasons($time)
    {
        $GLOBALS['count']['seasons']++;
        $event = $GLOBALS['event'];
        return array(array('timestamp' => $time <= $event ? $event : $event + 864000));
    }

    $_CONF = array('site_url' => 'http://astro.test', 'path_data' => '/private/shared');
    $_DB_host = 'localhost';
    $_DB_name = 'test';
    $_DB_table_prefix = 'a_';
    $count = array('moon' => 0, 'sun' => 0, 'calendar' => 0, 'seasons' => 0);
    $utc = new DateTimeZone('UTC');
    $t = (new DateTimeImmutable('2026-03-20 11:00:00', $utc))->getTimestamp();
    $event = $t + 1240;
    $conf = array('latitude' => 48.8, 'longitude' => 2.3, 'palette' => 'night');
    $moonKey = astronomy_cache_key('moon');

    check_astro_cache(astronomy_cached_moon($t, $utc, $conf)['value'] === $t,
        'first moon snapshot');
    check_astro_cache(\Geeklog\Cache::$writes[$moonKey] === 900, 'nominal lunar TTL exactly 900s');
    check_astro_cache(astronomy_cached_moon($t + 899, $utc, $conf)['value'] === $t
        && $count['moon'] === 1, 'reuse until exact expiry');
    check_astro_cache(astronomy_cached_moon($t + 900, $utc, $conf)['value'] === $t + 900
        && \Geeklog\Cache::$writes[$moonKey] === 340, 'lunar expiry is exclusive and clipped to event');
    check_astro_cache(astronomy_cached_moon($event - 1, $utc, $conf)['next_full'] === $event
        && astronomy_cached_moon($event, $utc, $conf)['next_full'] > $event
        && astronomy_cached_moon($event, $utc, $conf)['value'] === $event && $count['moon'] === 3,
        'exact lunar event rollover and same-request reuse');
    echo "PASS lunar nominal TTL, event rollover and duplicate computation avoidance.\n";

    $sunKey = astronomy_cache_key('sun');
    $localMidnight = (new DateTimeImmutable('2026-03-21 00:00:00', $utc))->getTimestamp();
    astronomy_cached_sun($localMidnight - 1, $utc, $conf);
    check_astro_cache(\Geeklog\Cache::$writes[$sunKey] === 1, 'Sun clips at midnight');
    check_astro_cache(astronomy_cached_sun($localMidnight, $utc, $conf)[3] === '2026-03-21'
        && \Geeklog\Cache::$writes[$sunKey] === 86400 && $count['sun'] === 2,
        'Sun invalidates exactly at new civil day, full normal day TTL');
    $changed = $conf;
    $changed['latitude'] = 13.7;
    check_astro_cache(astronomy_cached_sun($localMidnight, $utc, $changed)[0] === 13.7
        && $count['sun'] === 3, 'latitude change invalidates');
    $changed['palette'] = 'dusk';
    astronomy_cached_sun($localMidnight, $utc, $changed);
    check_astro_cache($count['sun'] === 4, 'any effective native configuration change invalidates');
    astronomy_cached_sun($localMidnight, new DateTimeZone('Asia/Bangkok'), $changed);
    check_astro_cache($count['sun'] === 5, 'timezone change invalidates independently');
    $paris = new DateTimeZone('Europe/Paris');
    $dstStart = (new DateTimeImmutable('2026-03-29 00:00:00', $paris))->getTimestamp();
    $civil = astronomy_cache_civil($dstStart, $paris);
    check_astro_cache($civil[2] - $dstStart === 23 * 3600, 'DST boundary uses civil date, not +86400');
    echo "PASS Sun native TTL, midnight, settings and 23-hour spring time change.\n";

    $seasonKey = astronomy_cache_key('seasons');
    check_astro_cache(astronomy_cached_seasons($t, $utc, $conf)[0]['timestamp'] === $event
        && \Geeklog\Cache::$writes[$seasonKey] === 1240, 'seasons clip expiry to upcoming instant');
    astronomy_cached_seasons($event - 1, $utc, $conf);
    check_astro_cache(astronomy_cached_seasons($event, $utc, $conf)[0]['timestamp'] > $event
        && $count['seasons'] === 2, 'no stale event at exact season transition');
    astronomy_cached_seasons($localMidnight, $utc, $conf);
    check_astro_cache(\Geeklog\Cache::$writes[$seasonKey] === 86400, 'season default expiry one day');
    echo "PASS Seasons expiry and exact astronomical rollover.\n";

    $calendarCurrent = astronomy_cache_key('calendar-current');
    check_astro_cache(astronomy_cached_calendar($t, $utc, $conf, 2026, 3) === array(2026, 3, 'UTC')
        && \Geeklog\Cache::$writes[$calendarCurrent] === 30 * 86400, 'calendar default expiry 30 days');
    for ($month = 1; $month <= 12; $month++) {
        if ($month !== 3) {
            astronomy_cached_calendar($t, $utc, $conf, 2026, $month);
        }
    }
    check_astro_cache(count(\Geeklog\Cache::$store) === 5 && $count['calendar'] === 12,
        'fixed bounded native footprint for any month');
    astronomy_cached_calendar($t + 86400, $utc, $conf, 2026, 3);
    check_astro_cache($count['calendar'] === 12, 'browsing other months does not evict the current one');
    $april = (new DateTimeImmutable('2026-04-01 00:00:00', $utc))->getTimestamp();
    check_astro_cache(astronomy_cached_calendar($april, $utc, $conf, 2026, 4)[1] === 4
        && $count['calendar'] === 13, 'month change refreshes the current slot');
    $later = $t + 30 * 86400;
    astronomy_cached_calendar($t, $utc, $conf, 2025, 5);
    astronomy_cached_calendar($later - 1, $utc, $conf, 2025, 5);
    check_astro_cache($count['calendar'] === 14, 'cached historical month serves hit for exactly 30 days');
    astronomy_cached_calendar($later, $utc, $conf, 2025, 5);
    check_astro_cache($count['calendar'] === 15, 'historical month expires at 30 days');
    echo "PASS bounded calendar, current month change and 30-day expiry.\n";

    $_DB_table_prefix = 'b_';
    check_astro_cache(astronomy_cache_key('moon') !== $moonKey, 'multisite isolation with same URL/path');
    astronomy_cached_moon($t, $utc, $conf);
    check_astro_cache($count['moon'] === 4, 'site B computes independently');
    \Geeklog\Cache::$enabled = false;
    $before = count(\Geeklog\Cache::$store);
    $_DB_table_prefix = 'c_';
    astronomy_cached_moon($t, $utc, $conf);
    astronomy_cached_moon($t, $utc, $conf);
    check_astro_cache($count['moon'] === 5 && count(\Geeklog\Cache::$store) === $before,
        'native disable preserves request-only deduplication');
    echo "PASS shared-driver multisite isolation and request-only fallback.\n";
}
