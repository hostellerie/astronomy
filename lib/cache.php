<?php
/**
 * Astronomy | Reuse validated ephemerides through the native Geeklog cache.
 * SPDX-License-Identifier: GPL-2.0-only
 * @package Astronomy
 */

/**
 * Plugin cache namespace includes the Core site URL, private directory and SQL namespace.
 *
 * @param string $slot Fixed module slot, never a request parameter.
 * @return string Native cache key.
 */
function astronomy_cache_key($slot)
{
    global $_CONF, $_DB_host, $_DB_name, $_DB_table_prefix;
    $inputs = array(
        isset($_CONF['site_url']) ? rtrim($_CONF['site_url'], '/') : '',
        isset($_CONF['path_data']) ? rtrim($_CONF['path_data'], '/\\') : '',
        isset($_DB_host) ? $_DB_host : '',
        isset($_DB_name) ? $_DB_name : '',
        isset($_DB_table_prefix) ? $_DB_table_prefix : ''
    );
    return 'astronomy-v2-' . hash('sha256', serialize($inputs)) . '-' . $slot;
}

/**
 * Calculate a civil date/month token and the next local day boundary.
 *
 * @param int $timestamp UTC seconds.
 * @param DateTimeZone $zone Effective site timezone.
 * @return array Local date, local month and Unix second of next civil day.
 */
function astronomy_cache_civil($timestamp, DateTimeZone $zone)
{
    $local = (new DateTimeImmutable('@' . $timestamp))->setTimezone($zone);
    return array($local->format('Y-m-d'), $local->format('Y-m'),
        $local->modify('tomorrow')->setTime(0, 0, 0)->getTimestamp());
}

/**
 * Return cached data or compute it once for the current snapshot and site.
 *
 * Use fixed native slots (five maximum); signatures, not key proliferation,
 * enforce config/date/month changes. Geeklog 2.2.x's filesystem expiry is
 * inclusive; the stored exclusive deadline handles exact rollover as well as
 * early invalidation at an astronomical event. Native disable/unavailable
 * falls back to request-only reuse; errors from the calculation still surface.
 *
 * @param string $slot One of the fixed plugin slots.
 * @param array $signatureParts Effective model inputs and semantic boundary tokens.
 * @param int $timestamp Snapshot time, UTC seconds.
 * @param int $ttl Default lifespan in seconds.
 * @param callable $calculate Pure numerical calculation.
 * @param callable|null $limit Optional callback returns the earliest valid-to instant, or null.
 * @return mixed Cached or freshly calculated data.
 */
function astronomy_cache_remember($slot, array $signatureParts, $timestamp, $ttl, $calculate, $limit = null)
{
    static $request = array();
    if (!in_array($slot, array('moon', 'sun', 'calendar-current', 'calendar-other', 'seasons'), true)) {
        throw new InvalidArgumentException('Unknown Astronomy cache slot');
    }
    $id = astronomy_cache_key($slot);
    $signature = hash('sha256', serialize($signatureParts));
    $native = class_exists('Geeklog\Cache') && \Geeklog\Cache::isEnabled();
    $entry = isset($request[$id]) ? $request[$id] : null;
    if (astronomy_cache_usable($entry, $signature, $timestamp)) {
        return $entry['value'];
    }
    if ($native) {
        $entry = \Geeklog\Cache::get($id);
        if (astronomy_cache_usable($entry, $signature, $timestamp)) {
            $request[$id] = $entry;
            return $entry['value'];
        }
    }
    $value = call_user_func($calculate);
    $expiry = $timestamp + $ttl;
    $boundary = $limit === null ? null : call_user_func($limit, $value);
    if (is_int($boundary) && $boundary > $timestamp) {
        $expiry = min($expiry, $boundary);
    }
    $entry = array('signature' => $signature, 'calculated' => $timestamp, 'expires' => $expiry, 'value' => $value);
    $request[$id] = $entry;
    if ($native) {
        \Geeklog\Cache::set($id, $entry, $expiry - $timestamp);
    }
    return $value;
}

/**
 * Verify complete cache metadata, matching context and exclusive expiry.
 *
 * @param mixed $entry Candidate memo.
 * @param string $signature Effective model input signature.
 * @param int $timestamp Current observation instant.
 * @return bool True on a usable hit.
 */
function astronomy_cache_usable($entry, $signature, $timestamp)
{
    return is_array($entry) && isset($entry['signature'], $entry['calculated'], $entry['expires'])
        && array_key_exists('value', $entry) && $entry['signature'] === $signature
        && is_int($entry['calculated']) && is_int($entry['expires'])
        && $entry['calculated'] <= $timestamp && $timestamp < $entry['expires'];
}

/**
 * Read one lunar snapshot, ending before a civil or displayed event rollover.
 *
 * @param int $timestamp UTC seconds.
 * @param DateTimeZone $zone Site zone.
 * @param array $conf Normalized native settings.
 * @return array Lunar model results.
 */
function astronomy_cached_moon($timestamp, DateTimeZone $zone, array $conf)
{
    list($date, , $dayEnd) = astronomy_cache_civil($timestamp, $zone);
    return astronomy_cache_remember('moon', array($conf, $zone->getName(), $date), $timestamp, 900,
        function () use ($timestamp) {
            return astronomy_moon_today($timestamp);
        },
        function ($result) use ($dayEnd) {
            return min($dayEnd, $result['next_new'], $result['next_full']);
        });
}

/**
 * Read solar results, bounded by the site's civil date.
 *
 * @param int $timestamp UTC seconds.
 * @param DateTimeZone $zone Site zone.
 * @param array $conf Normalized native settings.
 * @return array Solar model results.
 */
function astronomy_cached_sun($timestamp, DateTimeZone $zone, array $conf)
{
    list($date, , $dayEnd) = astronomy_cache_civil($timestamp, $zone);
    return astronomy_cache_remember('sun', array($conf, $zone->getName(), $date), $timestamp, 86400,
        function () use ($timestamp, $zone, $conf) {
            return astronomy_sun_today($timestamp, $conf['latitude'], $conf['longitude'], $zone);
        },
        function () use ($dayEnd) {
            return $dayEnd;
        });
}

/**
 * Cache the resolved lunar month in one of two slots.
 *
 * @param int $timestamp UTC seconds.
 * @param DateTimeZone $zone Site zone.
 * @param array $conf Normalized native settings.
 * @param int $year Requested Gregorian year.
 * @param int $month Requested Gregorian month.
 * @return array Calendar phase events.
 */
function astronomy_cached_calendar($timestamp, DateTimeZone $zone, array $conf, $year, $month)
{
    list(, $current) = astronomy_cache_civil($timestamp, $zone);
    $requested = sprintf('%04d-%02d', $year, $month);
    $slot = $requested === $current ? 'calendar-current' : 'calendar-other';
    return astronomy_cache_remember($slot, array($conf, $zone->getName(), $requested), $timestamp, 30 * 86400,
        function () use ($year, $month, $zone) {
            return astronomy_lunar_calendar($year, $month, $zone);
        });
}

/**
 * Cache seasons for at most a day, omitting the event from its exact instant on.
 *
 * @param int $timestamp UTC seconds.
 * @param DateTimeZone $zone Site zone.
 * @param array $conf Normalized native settings.
 * @return array Next season events, strictly after the input instant.
 */
function astronomy_cached_seasons($timestamp, DateTimeZone $zone, array $conf)
{
    list($date, , $dayEnd) = astronomy_cache_civil($timestamp, $zone);
    return astronomy_cache_remember('seasons', array($conf, $zone->getName(), $date), $timestamp, 86400,
        function () use ($timestamp) {
            return astronomy_seasons($timestamp + 1);
        },
        function ($events) use ($dayEnd) {
            return $events ? min($dayEnd, $events[0]['timestamp']) : $dayEnd;
        });
}
