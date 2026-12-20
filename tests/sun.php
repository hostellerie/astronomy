<?php
/**
 * Astronomy | tests/sun.php
 *
 * Offline U.S. Naval Observatory reference checks and calendar boundaries.
 * SPDX-License-Identifier: GPL-2.0-only
 *
 * @package Astronomy
 */

require dirname(__DIR__) . '/lib/sun.php';

/**
 * Stop the test when an invariant is false.
 *
 * @param bool   $condition The measured outcome.
 * @param string $label     Context for failures.
 * @return void
 */
function astronomy_test_sun_expect($condition, $label)
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
}

// USNO Complete Sun and Moon Data for One Day, nominal elevation zero, minutes
// rounded by the provider. Location order is latitude, longitude, IANA zone.
// https://aa.usno.navy.mil/api/rstt/oneday?date=DATE&coords=LAT,LON&tz=OFFSET
$references = array(
    array('2024-02-29', 48.8566, 2.3522, 'Europe/Paris', '07:34', '13:03', '18:33', 'normal'),
    array('2024-03-10', 40.7128, -74.0060, 'America/New_York', '07:15', '13:06', '18:58', 'normal'),
    array('2026-12-20', 13.7563, 100.5018, 'Asia/Bangkok', '06:36', '12:15', '17:55', 'normal'),
    array('2024-06-21', 69.6492, 18.9553, 'Europe/Oslo', null, '12:46', null, 'polar_day'),
    array('2024-12-21', 69.6492, 18.9553, 'Europe/Oslo', null, 'omitted', null, 'polar_night'),
    array('2024-05-16', 69.6492, 18.9553, 'Europe/Oslo', '01:26', '12:41', null, 'partial'),
    array('2024-10-23', 69.6492, 18.9553, 'Europe/Oslo', '08:31', '12:28', '16:24', 'normal'),
    array('2026-01-01', -36.85, 174.76, 'Pacific/Auckland', '06:05', '13:24', '20:43', 'normal'),
);
$solarMax = 0;
$solarCount = 0;
foreach ($references as $row) {
    list($day, $lat, $lon, $tz, $rise, $transit, $set, $state) = $row;
    $zone = new DateTimeZone($tz);
    $noon = new DateTimeImmutable($day . ' 12:00', $zone);
    $actual = astronomy_sun_today($noon->getTimestamp(), $lat, $lon, $zone);
    astronomy_test_sun_expect($actual['date'] === $day && $actual['state'] === $state, "$day $tz state");
    foreach (array('sunrise' => $rise, 'solar_noon' => $transit, 'sunset' => $set) as $kind => $expected) {
        if ($expected === 'omitted') {
            // USNO's continuously-below flag omits the hidden meridian transit.
            continue;
        }
        if ($expected === null) {
            astronomy_test_sun_expect($actual[$kind] === null, "$day $tz no $kind");
            continue;
        }
        $target = new DateTimeImmutable($day . ' ' . $expected, $zone);
        astronomy_test_sun_expect(is_int($actual[$kind]), "$day $tz $kind missing");
        $error = abs($actual[$kind] - $target->getTimestamp());
        $solarMax = max($solarMax, $error);
        ++$solarCount;
        astronomy_test_sun_expect($error <= 120, "$day $tz $kind error: $error sec");
    }
    if ($state === 'normal') {
        astronomy_test_sun_expect($actual['sunrise'] < $actual['solar_noon'] && $actual['solar_noon'] < $actual['sunset'],
            "$day $tz solar-event order");
        astronomy_test_sun_expect(abs($actual['daylight'] - ($actual['sunset'] - $actual['sunrise'])) <= 1,
            "$day $tz daylight length");
    } elseif ($state === 'polar_day' || $state === 'polar_night') {
        astronomy_test_sun_expect($actual['daylight'] === ($state === 'polar_day' ? 86400 : 0), "$day $tz daylight length");
    }
}
echo 'Sun: ', $solarCount, ' USNO times, maximum absolute difference ', $solarMax, " seconds; polar cases checked.\n";

$ny = new DateTimeZone('America/New_York');
$utc = new DateTimeZone('UTC');
astronomy_test_sun_expect(astronomy_sun_civil_start('2024-03-11', $ny) - astronomy_sun_civil_start('2024-03-10', $ny) === 23 * 3600,
    'DST spring transition must have a 23-hour civil day');
astronomy_test_sun_expect(astronomy_sun_civil_start('2024-11-04', $ny) - astronomy_sun_civil_start('2024-11-03', $ny) === 25 * 3600,
    'DST autumn transition must have a 25-hour civil day');
$havana = new DateTimeZone('America/Havana');
astronomy_test_sun_expect(astronomy_sun_civil_start('2024-11-03', $havana) === strtotime('2024-11-03T04:00:00Z'),
    'Use earliest recognized midnight during a midnight fold');
$tromso = new DateTimeZone('Europe/Oslo');
$partial = astronomy_sun_today(strtotime('2024-05-16T12:00:00Z'), 69.6492, 18.9553, $tromso);
astronomy_test_sun_expect($partial['state'] === 'partial' && is_int($partial['sunrise']) && $partial['sunset'] === null
    && $partial['daylight'] > 22 * 3600 && $partial['daylight'] < 86400, 'Single polar crossing is not a full polar day');
$auckland = new DateTimeZone('Pacific/Auckland');
$beforeUtcNewYear = astronomy_sun_today(strtotime('2025-12-31T11:01:30Z'), -36.85, 174.76, $auckland);
astronomy_test_sun_expect($beforeUtcNewYear['date'] === '2026-01-01' && gmdate('Y-m-d', $beforeUtcNewYear['sunrise']) === '2025-12-31',
    'Local New Year must not depend on the UTC year');
foreach (array(array(90.01, 0), array(0, -180.01), array(NAN, 0), array('invalid', 0)) as $bad) {
    $rejected = false;
    try {
        astronomy_sun_today(0, $bad[0], $bad[1], $utc);
    } catch (InvalidArgumentException $exception) {
        $rejected = true;
    }
    astronomy_test_sun_expect($rejected, 'Invalid coordinates must be rejected');
}

// USNO Earth's Seasons calculator, UT, 2024 (leap), 2026 and 2027.
// https://aa.usno.navy.mil/data/Earth_Seasons
$seasonNames = array('march_equinox', 'june_solstice', 'september_equinox', 'december_solstice');
$seasonTimes = array(
    2024 => array('2024-03-20T03:06Z', '2024-06-20T20:51Z', '2024-09-22T12:44Z', '2024-12-21T09:20Z'),
    2026 => array('2026-03-20T14:46Z', '2026-06-21T08:24Z', '2026-09-23T00:05Z', '2026-12-21T20:50Z'),
    2027 => array('2027-03-20T20:25Z', '2027-06-21T14:11Z', '2027-09-23T06:02Z', '2027-12-22T02:42Z'),
);
$maxSeason = 0;
foreach ($seasonTimes as $year => $expected) {
    $data = astronomy_seasons_in_year($year);
    astronomy_test_sun_expect(array_keys($data) === $seasonNames, 'Chronological order and hemisphere-neutral labels');
    foreach ($seasonNames as $index => $key) {
        $error = abs($data[$key] - strtotime($expected[$index]));
        $maxSeason = max($maxSeason, $error);
        astronomy_test_sun_expect($error <= 120, "$year $key error: $error sec");
    }
}
$december = astronomy_seasons_in_year(2026)['december_solstice'];
$bangkok = new DateTimeZone('Asia/Bangkok');
$instant = new DateTimeImmutable('@' . $december);
astronomy_test_sun_expect($instant->setTimezone($bangkok)->format('Y-m-d') === '2026-12-22', 'Convert the season UTC date for Bangkok');
$upcoming = astronomy_seasons($december);
astronomy_test_sun_expect(count($upcoming) === 4 && $upcoming[0]['timestamp'] === $december
    && $upcoming[1]['event'] === 'march_equinox' && gmdate('Y', $upcoming[1]['timestamp']) === '2027', 'Exact boundary across years');
$following = astronomy_seasons($december + 1, 1);
astronomy_test_sun_expect($following[0]['event'] === 'march_equinox', 'Expired season must not be shown again');
astronomy_test_sun_expect(astronomy_seasons($december, 0) === array(), 'Zero is a valid result limit');
astronomy_test_sun_expect(astronomy_seasons(strtotime('2101-01-01T00:00Z')) === array(), 'Unsupported season years return no estimate');
echo 'Seasons: 12 USNO times, maximum absolute difference ', $maxSeason, " seconds; UTC/date boundaries checked.\n";
