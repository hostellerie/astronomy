<?php
/**
 * Astronomy | lib/sun.php
 *
 * Local solar transit, horizon crossings and astronomical seasons.
 * SPDX-License-Identifier: GPL-2.0-only
 *
 * @package Astronomy
 */

/**
 * Evaluate a polynomial written from its constant term to highest degree.
 *
 * @param array $coefficients Terms in ascending order.
 * @param float $x            Independent variable.
 * @return float
 */
function astronomy_sun_polynomial(array $coefficients, $x)
{
    $value = 0.0;
    foreach (array_reverse($coefficients) as $coefficient) {
        $value = $value * $x + $coefficient;
    }
    return $value;
}

/**
 * Return apparent solar declination and the equation of time.
 *
 * The compact Meeus solar formulae are also documented in NOAA's Solar
 * Calculator spreadsheets. This implementation uses UTC as an approximation
 * to UT1 for daily events; the atmosphere is handled by the separate horizon.
 *
 * @param float $timestamp UTC Unix seconds.
 * @return array Declination (radians), equation of time (minutes).
 * @see https://gml.noaa.gov/grad/solcalc/calcdetails.html
 */
function astronomy_sun_position($timestamp)
{
    $t = ($timestamp / 86400.0 + 2440587.5 - 2451545.0) / 36525.0;
    $l = deg2rad(fmod(astronomy_sun_polynomial(array(280.46646, 36000.76983, 0.0003032), $t), 360.0));
    $m = deg2rad(fmod(astronomy_sun_polynomial(array(357.52911, 35999.05029, -0.0001537), $t), 360.0));
    $ecc = astronomy_sun_polynomial(array(0.016708634, -0.000042037, -0.0000001267), $t);
    $center = astronomy_sun_polynomial(array(1.914602, -0.004817, -0.000014), $t) * sin($m)
        + (0.019993 - 0.000101 * $t) * sin(2 * $m) + 0.000289 * sin(3 * $m);
    $omega = deg2rad(125.04 - 1934.136 * $t);
    $longitude = $l + deg2rad($center - 0.00569 - 0.00478 * sin($omega));
    $obliquity = 23.0 + 26.0 / 60 + astronomy_sun_polynomial(array(21.448, -46.815, -0.00059, 0.001813), $t) / 3600;
    $e = deg2rad($obliquity + 0.00256 * cos($omega));
    $q = pow(tan($e / 2), 2);
    $equation = $q * sin(2 * $l) - 2 * $ecc * sin($m)
        + 4 * $ecc * $q * sin($m) * cos(2 * $l)
        - 0.5 * $q * $q * sin(4 * $l) - 1.25 * $ecc * $ecc * sin(2 * $m);
    return array(asin(sin($e) * sin($longitude)), 4.0 * rad2deg($equation));
}

/**
 * Find a zero of a continuous function between opposite signs.
 *
 * @param callable $function Continuous function.
 * @param float    $left     Lower bound in seconds.
 * @param float    $right    Upper bound in seconds.
 * @return float Root approximated to substantially less than one second.
 */
function astronomy_sun_zero($function, $left, $right)
{
    $a = $function($left);
    if ($a == 0.0) {
        return $left;
    }
    if ($function($right) == 0.0) {
        return $right;
    }
    while ($right - $left > 0.05) {
        $middle = ($left + $right) / 2;
        $b = $function($middle);
        if ($b == 0.0) {
            return $middle;
        }
        if (($a < 0) === ($b < 0)) {
            $left = $middle;
            $a = $b;
        } else {
            $right = $middle;
        }
    }
    return ($left + $right) / 2;
}

/**
 * Find the first recognized instant of a civil calendar date.
 *
 * During a fold at midnight PHP may choose the later offset; explicitly test
 * the recorded timezone offsets and select the earliest matching instant.
 * For a skipped midnight use the timezone library's normalized local date.
 *
 * @param string       $date Local ISO date.
 * @param DateTimeZone $zone Calculation timezone.
 * @return int UTC Unix seconds.
 */
function astronomy_sun_civil_start($date, DateTimeZone $zone)
{
    $midnight = new DateTimeImmutable($date . ' 00:00:00', $zone);
    $nominal = new DateTimeImmutable($date . ' 00:00:00', new DateTimeZone('UTC'));
    $zero = $nominal->getTimestamp();
    $first = $midnight->getTimestamp();
    $transitions = $zone->getTransitions($zero - 172800, $zero + 172800);
    if (is_array($transitions)) {
        foreach ($transitions as $transition) {
            $candidate = $zero - $transition['offset'];
            $instant = new DateTimeImmutable('@' . $candidate);
            if ($candidate < $first && $instant->setTimezone($zone)->format('Y-m-d H:i:s') === $date . ' 00:00:00') {
                $first = $candidate;
            }
        }
    }
    return $first;
}

/**
 * Calculate conventional sea-level solar events for the local civil date.
 *
 * Times are UTC Unix seconds, regardless of the zone used to define the day.
 * A missing rise, set or transit is null, not local midnight. Daylight is time
 * physically elapsed above the horizon within this local date: polar daylight
 * on a clock-change date can last 23 or 25 hours. Uses a level horizon with
 * the geometric centre of the Sun at -0.8333° at conventional rise/set.
 *
 * @param int          $timestamp UTC Unix seconds, selecting a local date.
 * @param float        $latitude  Degrees north of the equator (-90…90).
 * @param float        $longitude Degrees east of Greenwich (-180…180).
 * @param DateTimeZone $zone       Local calendar timezone.
 * @return array date, sunrise, sunset, solar_noon, daylight (seconds), state.
 * @throws InvalidArgumentException Invalid time or coordinates.
 * @see https://aa.usno.navy.mil/faq/RST_defs
 */
function astronomy_sun_today($timestamp, $latitude, $longitude, DateTimeZone $zone)
{
    if (!is_numeric($timestamp) || !is_finite((float)$timestamp) || (float)$timestamp !== (float)(int)$timestamp
        || !is_numeric($latitude) || !is_numeric($longitude)
        || !is_finite((float)$latitude) || !is_finite((float)$longitude)
        || abs((float)$latitude) > 90 || abs((float)$longitude) > 180) {
        throw new InvalidArgumentException('Invalid timestamp, latitude or longitude.');
    }

    $utc = new DateTimeZone('UTC');
    $local = new DateTimeImmutable('@' . (int)$timestamp);
    $date = $local->setTimezone($zone)->format('Y-m-d');
    $nominal = new DateTimeImmutable($date, $utc);
    $next = $nominal->modify('+1 day');
    $start = astronomy_sun_civil_start($date, $zone);
    $end = astronomy_sun_civil_start($next->format('Y-m-d'), $zone);
    $lat = deg2rad((float)$latitude);
    $horizon = sin(deg2rad(-50.0 / 60));
    $height = function ($t) use ($lat, $longitude, $horizon) {
        list($declination, $equation) = astronomy_sun_position($t);
        $angle = deg2rad(fmod($t / 240.0 + $longitude + $equation / 4.0 - 180.0, 360.0));
        return sin($lat) * sin($declination) + cos($lat) * cos($declination) * cos($angle) - $horizon;
    };
    $slope = function ($t) use ($height) {
        return $height($t + 2.0) - $height($t - 2.0);
    };

    // Locate extrema as well as crossings so a short polar twilight gap is
    // not lost between samples. Test each resulting interval separately.
    $bounds = array($start);
    $prev = $start;
    $prevSlope = $slope($prev);
    for ($t = min($start + 1800, $end); $t > $prev; $t = min($t + 1800, $end)) {
        $currSlope = $slope($t);
        if (($currSlope < 0) !== ($prevSlope < 0)) {
            $extremum = astronomy_sun_zero($slope, $prev, $t);
            if ($extremum > $prev && $extremum < $t) {
                $bounds[] = $extremum;
            }
        }
        $bounds[] = $t;
        $prev = $t;
        $prevSlope = $currSlope;
    }

    $crossings = array($start);
    $rise = null;
    $set = null;
    for ($i = 1; $i < count($bounds); ++$i) {
        $a = $bounds[$i - 1];
        $b = $bounds[$i];
        $above = $height($a) >= 0;
        if (($height($b) >= 0) === $above) {
            continue;
        }
        $event = astronomy_sun_zero($height, $a, $b);
        // Use a half-open interval [local midnight, next local midnight).
        if ($event >= $end) {
            continue;
        }
        $crossings[] = $event;
        $second = min($end - 1, (int)round($event));
        if ($above && $set === null) {
            $set = $second;
        } elseif (!$above && $rise === null) {
            $rise = $second;
        }
    }
    $crossings[] = $end;
    $seconds = 0.0;
    for ($i = 1; $i < count($crossings); ++$i) {
        $a = $crossings[$i - 1];
        $b = $crossings[$i];
        if ($height(($a + $b) / 2) >= 0) {
            $seconds += $b - $a;
        }
    }

    // Transit is the meridian crossing, not the midpoint of rise/set.
    $angle = function ($t) use ($longitude) {
        $position = astronomy_sun_position($t);
        return $t / 240.0 + $longitude + $position[1] / 4.0 - 180.0;
    };
    $cycle = ceil($angle($start) / 360.0) * 360.0;
    $noon = null;
    if ($angle($end) > $cycle) {
        $noon = min($end - 1, (int)round(astronomy_sun_zero(function ($t) use ($angle, $cycle) {
            return $angle($t) - $cycle;
        }, $start, $end)));
    }

    $state = 'partial';
    if ($rise !== null && $set !== null) {
        $state = 'normal';
    } elseif ($rise === null && $set === null) {
        $state = $seconds > 0 ? 'polar_day' : 'polar_night';
    }
    return array('date' => $date, 'sunrise' => $rise, 'sunset' => $set, 'solar_noon' => $noon,
        'daylight' => (int)round($seconds), 'state' => $state);
}

/**
 * Estimate TT minus UT (seconds) for modern season instants.
 *
 * @param float $year Decimal Gregorian year.
 * @return float
 * @see https://eclipse.gsfc.nasa.gov/SEcat5/deltatpoly.html
 */
function astronomy_seasons_delta_t($year)
{
    if ($year < 1920) {
        return astronomy_sun_polynomial(array(-2.79, 1.494119, -0.0598939, 0.0061966, -0.000197), $year - 1900);
    }
    if ($year < 1941) {
        return astronomy_sun_polynomial(array(21.20, 0.84493, -0.076100, 0.0020936), $year - 1920);
    }
    if ($year < 1961) {
        return astronomy_sun_polynomial(array(29.07, 0.407, -1 / 233, 1 / 2547), $year - 1950);
    }
    if ($year < 1986) {
        return astronomy_sun_polynomial(array(45.45, 1.067, -1 / 260, -1 / 718), $year - 1975);
    }
    if ($year < 2005) {
        return astronomy_sun_polynomial(array(63.86, 0.3345, -0.060374, 0.0017275, 0.000651814, 0.00002373599), $year - 2000);
    }
    if ($year < 2050) {
        return astronomy_sun_polynomial(array(62.92, 0.32217, 0.005589), $year - 2000);
    }
    return -20 + 32 * pow(($year - 1820) / 100, 2) - 0.5628 * (2150 - $year);
}

/**
 * Predict four equinox/solstice instants in UTC for one Gregorian year.
 *
 * Original PHP implementation of the numerical method and published
 * coefficients in Jean Meeus, Astronomical Algorithms, 2nd ed., chapter 27
 * (tables 27.B–C). JDE is Terrestrial Time; convert to estimated UT using
 * the Espenak/Meeus ΔT polynomials, then treat UT1 as approximate UTC.
 *
 * @param int $year Gregorian year in 1900–2100.
 * @return array Associative UTC Unix timestamps keyed by event.
 * @throws InvalidArgumentException Year not supported.
 */
function astronomy_seasons_in_year($year)
{
    if (!is_int($year) || $year < 1900 || $year > 2100) {
        throw new InvalidArgumentException('Astronomical seasons support Gregorian years 1900 through 2100.');
    }
    static $means = array(
        'march_equinox' => array(2451623.80984, 365242.37404, 0.05169, -0.00411, -0.00057),
        'june_solstice' => array(2451716.56767, 365241.62603, 0.00325, 0.00888, -0.00030),
        'september_equinox' => array(2451810.21715, 365242.01767, -0.11575, 0.00337, 0.00078),
        'december_solstice' => array(2451900.05952, 365242.74049, -0.06223, -0.00823, 0.00032),
    );
    static $terms = array(
        array(485, 324.96, 1934.136), array(203, 337.23, 32964.467), array(199, 342.08, 20.186),
        array(182, 27.85, 445267.112), array(156, 73.14, 45036.886), array(136, 171.52, 22518.443),
        array(77, 222.54, 65928.934), array(74, 296.72, 3034.906), array(70, 243.58, 9037.513),
        array(58, 119.81, 33718.147), array(52, 297.17, 150.678), array(50, 21.02, 2281.226),
        array(45, 247.54, 29929.562), array(44, 325.15, 31555.956), array(29, 60.93, 4443.417),
        array(18, 155.12, 67555.328), array(17, 288.79, 4562.452), array(16, 198.04, 62894.029),
        array(14, 199.76, 31436.921), array(12, 95.39, 14577.848), array(12, 287.11, 31931.756),
        array(12, 320.81, 34777.259), array(9, 227.73, 1222.114), array(8, 15.45, 16859.074),
    );
    $results = array();
    $month = 3;
    foreach ($means as $event => $coefficients) {
        $mean = astronomy_sun_polynomial($coefficients, ($year - 2000) / 1000);
        $t = ($mean - 2451545.0) / 36525;
        $w = deg2rad(35999.373 * $t - 2.47);
        $correction = 0.0;
        foreach ($terms as $term) {
            $correction += $term[0] * cos(deg2rad($term[1] + $term[2] * $t));
        }
        $jde = $mean + (0.00001 * $correction) / (1 + 0.0334 * cos($w) + 0.0007 * cos(2 * $w));
        $results[$event] = (int)round(($jde - 2440587.5) * 86400 - astronomy_seasons_delta_t($year + ($month - 0.5) / 12));
        $month += 3;
    }
    return $results;
}

/**
 * List upcoming season instants, including an event exactly at the input.
 *
 * The keys use month names rather than assuming the northern hemisphere.
 * Presentation can map them to astronomical spring/summer/autumn/winter for
 * the configured hemisphere.
 *
 * @param int $timestamp UTC Unix seconds.
 * @param int $count     Number of events (0–16, fewer beyond 2100).
 * @return array Chronological event/timestamp pairs.
 * @throws InvalidArgumentException Invalid time or count.
 */
function astronomy_seasons($timestamp, $count = 4)
{
    if (!is_numeric($timestamp) || !is_finite((float)$timestamp) || (float)$timestamp !== (float)(int)$timestamp
        || !is_int($count) || $count < 0 || $count > 16) {
        throw new InvalidArgumentException('Invalid timestamp or number of seasons.');
    }
    $start = (int)gmdate('Y', (int)$timestamp);
    if ($start < 1900 || $start > 2100) {
        return array();
    }
    $result = array();
    for ($year = $start; $year <= 2100 && count($result) < $count; ++$year) {
        foreach (astronomy_seasons_in_year($year) as $event => $instant) {
            if ($instant >= $timestamp) {
                $result[] = array('event' => $event, 'timestamp' => $instant);
                if (count($result) === $count) {
                    break;
                }
            }
        }
    }
    return $result;
}
