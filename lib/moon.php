<?php
/**
 * Astronomy | lib/moon.php
 *
 * Offline geocentric lunar phases, approximate illumination and diagram.
 * Distributed under the plugin's LICENSE; independently written from published astronomical methods.
 * See docs/moon.md for formulas, attribution and scope.
 *
 * @package Astronomy
 */

/**
 * Compute an approximate UT offset versus dynamical time.
 *
 * @param float $year Approximate decimal year.
 * @return float Delta T in seconds.
 */
function astronomy_lunar_delta_t($year)
{
    if ($year < 1986) {
        $t = $year - 1975;
        return 45.45 + 1.067 * $t - $t * $t / 260.0 - $t * $t * $t / 718.0;
    }
    if ($year < 2005) {
        $t = $year - 2000;
        return 63.86 + $t * (0.3345 + $t * (-0.060374 + $t * (0.0017275
            + $t * (0.000651814 + $t * 0.00002373599))));
    }
    if ($year < 2050) {
        $t = $year - 2000;
        return 62.92 + $t * (0.32217 + $t * 0.005589);
    }
    // Espenak/Meeus 2050–2150 approximation (only the edge of supported range).
    return -20 + 32 * pow(($year - 1820) / 100.0, 2) - 0.5628 * (2150 - $year);
}

/**
 * Compute a principal lunar phase with Meeus's periodic corrections.
 *
 * @param int $lunation Integer lunation index, epoch January 2000.
 * @param int $phase Index 0=new, 1=first quarter, 2=full, 3=last quarter.
 * @return int UTC Unix timestamp, nearest second (not a precision claim).
 */
function astronomy_lunar_event($lunation, $phase)
{
    $k = $lunation + $phase / 4.0;
    $t = $k / 1236.85;
    $t2 = $t * $t;
    $jde = 2451550.09765 + 29.530588853 * $k
         + $t2 * (0.0001337 + $t * (-0.000000150 + $t * 0.00000000073));
    $e = 1 - $t * (0.002516 + $t * 0.0000074);
    $m = deg2rad(2.5534 + 29.10535670 * $k - $t2 * (0.0000014 + 0.00000011 * $t));
    $mp = deg2rad(201.5643 + 385.81693528 * $k + $t2 * (0.0107582
        + $t * (0.00001238 - 0.000000058 * $t)));
    $f = deg2rad(160.7108 + 390.67050284 * $k + $t2 * (-0.0016118
        + $t * (-0.00000227 + 0.000000011 * $t)));
    $node = deg2rad(124.7746 - 1.56375580 * $k + $t2 * (0.0020672 + 0.00000215 * $t));

    if ($phase === 0 || $phase === 2) {
        $new = $phase === 0;
        $c = ($new ? -0.40720 : -0.40614) * sin($mp)
            + ($new ? 0.17241 : 0.17302) * $e * sin($m)
            + ($new ? 0.01608 : 0.01614) * sin(2 * $mp)
            + ($new ? 0.01039 : 0.01043) * sin(2 * $f)
            + ($new ? 0.00739 : 0.00734) * $e * sin($mp - $m)
            + ($new ? -0.00514 : -0.00515) * $e * sin($mp + $m)
            + ($new ? 0.00208 : 0.00209) * $e * $e * sin(2 * $m)
            - 0.00111 * sin($mp - 2 * $f) - 0.00057 * sin($mp + 2 * $f)
            + 0.00056 * $e * sin(2 * $mp + $m) - 0.00042 * sin(3 * $mp)
            + 0.00042 * $e * sin($m + 2 * $f) + 0.00038 * $e * sin($m - 2 * $f)
            - 0.00024 * $e * sin(2 * $mp - $m) - 0.00017 * sin($node)
            - 0.00007 * sin($mp + 2 * $m) + 0.00004 * sin(2 * $mp - 2 * $f)
            + 0.00004 * sin(3 * $m) + 0.00003 * sin($mp + $m - 2 * $f)
            + 0.00003 * sin(2 * $mp + 2 * $f) - 0.00003 * sin($mp + $m + 2 * $f)
            + 0.00003 * sin($mp - $m + 2 * $f) - 0.00002 * sin($mp - $m - 2 * $f)
            - 0.00002 * sin(3 * $mp + $m) + 0.00002 * sin(4 * $mp);
    } else {
        $c = -0.62801 * sin($mp) + 0.17172 * $e * sin($m)
            - 0.01183 * $e * sin($mp + $m) + 0.00862 * sin(2 * $mp)
            + 0.00804 * sin(2 * $f) + 0.00454 * $e * sin($mp - $m)
            + 0.00204 * $e * $e * sin(2 * $m)
            - 0.00180 * sin($mp - 2 * $f) - 0.00070 * sin($mp + 2 * $f)
            - 0.00040 * sin(3 * $mp) - 0.00034 * $e * sin(2 * $mp - $m)
            + 0.00032 * $e * sin($m + 2 * $f) + 0.00032 * $e * sin($m - 2 * $f)
            - 0.00028 * $e * $e * sin($mp + 2 * $m)
            + 0.00027 * $e * sin(2 * $mp + $m) - 0.00017 * sin($node)
            - 0.00005 * sin($mp - $m - 2 * $f) + 0.00004 * sin(2 * $mp + 2 * $f)
            - 0.00004 * sin($mp + $m + 2 * $f) + 0.00004 * sin($mp - 2 * $m)
            + 0.00003 * sin($mp + $m - 2 * $f) + 0.00003 * sin(3 * $m)
            + 0.00002 * sin(2 * $mp - 2 * $f) + 0.00002 * sin($mp - $m + 2 * $f)
            - 0.00002 * sin(3 * $mp + $m);
        $w = 0.00306 - 0.00038 * $e * cos($m) + 0.00026 * cos($mp)
           - 0.00002 * cos($mp - $m) + 0.00002 * cos($mp + $m) + 0.00002 * cos(2 * $f);
        $c += $phase === 1 ? $w : -$w;
    }

    foreach (array(
        array(0.000325, 299.77, 0.107408, -0.009173),
        array(0.000165, 251.88, 0.016321, 0), array(0.000164, 251.83, 26.651886, 0),
        array(0.000126, 349.42, 36.412478, 0), array(0.000110, 84.66, 18.206239, 0),
        array(0.000062, 141.74, 53.303771, 0), array(0.000060, 207.14, 2.453732, 0),
        array(0.000056, 154.84, 7.306860, 0), array(0.000047, 34.52, 27.261239, 0),
        array(0.000042, 207.19, 0.121824, 0), array(0.000040, 291.34, 1.844379, 0),
        array(0.000037, 161.72, 24.198154, 0), array(0.000035, 239.56, 25.513099, 0),
        array(0.000023, 331.55, 3.592518, 0)
    ) as $term) {
        $c += $term[0] * sin(deg2rad($term[1] + $term[2] * $k + $term[3] * $t2));
    }

    return (int) round(($jde + $c - 2440587.5) * 86400 - astronomy_lunar_delta_t(2000 + $k / 12.3685));
}

/**
 * Locate the nearest mean lunation for a Unix instant; look around it for true events.
 *
 * @param int $timestamp UTC timestamp.
 * @return int Integer approximate lunation index.
 */
function astronomy_lunar_index($timestamp)
{
    return (int) floor(($timestamp / 86400.0 + 2440587.5 - 2451550.09765) / 29.530588853);
}

/**
 * Return the unperturbed eccentric orbital plane vector in units of semi-major axis.
 *
 * @param float $m Mean anomaly in radians.
 * @param float $e Orbital eccentricity.
 * @return array X and Y components.
 */
function astronomy_lunar_orbit_plane($m, $e)
{
    $ea = $m + $e * sin($m);
    for ($i = 0; $i < 4; $i++) {
        $ea -= ($ea - $e * sin($ea) - $m) / (1 - $e * cos($ea));
    }
    return array(cos($ea) - $e, sqrt(1 - $e * $e) * sin($ea));
}

/**
 * Calculate lunar elongation and illuminated percentage from short orbital series.
 *
 * @param int $timestamp UTC timestamp.
 * @return array Signed ecliptic longitude difference in degrees (wrapped) and illuminated percentage.
 */
function astronomy_lunar_geometry($timestamp)
{
    // Schlyter's elements use 1999-12-31 00:00 UT rather than J2000.0.
    $d = $timestamp / 86400.0 - 10956;
    $mSun = deg2rad(fmod(356.0470 + 0.9856002585 * $d, 360));
    $wSun = deg2rad(fmod(282.9404 + 0.0000470935 * $d, 360));
    $sun = astronomy_lunar_orbit_plane($mSun, 0.016709 - 0.000000001151 * $d);
    $sunLon = atan2($sun[1], $sun[0]) + $wSun;
    $sunDistance = hypot($sun[0], $sun[1]) * 23454.8; // AU converted to Earth radii.
    $node = deg2rad(fmod(125.1228 - 0.0529538083 * $d, 360));
    $w = deg2rad(fmod(318.0634 + 0.1643573223 * $d, 360));
    $m = deg2rad(fmod(115.3654 + 13.0649929509 * $d, 360));
    $inc = deg2rad(5.1454);
    $moon = astronomy_lunar_orbit_plane($m, 0.054900);
    $u = atan2($moon[1], $moon[0]) + $w;
    $lon = atan2(sin($u) * cos($inc), cos($u)) + $node;
    $lat = asin(sin($u) * sin($inc));
    $meanLon = $node + $w + $m;
    $elongation = $meanLon - $mSun - $wSun;
    $arg = $meanLon - $node;
    $lon += deg2rad(-1.274 * sin($m - 2 * $elongation) + 0.658 * sin(2 * $elongation)
        - 0.186 * sin($mSun) - 0.059 * sin(2 * $m - 2 * $elongation)
        - 0.057 * sin($m - 2 * $elongation + $mSun) + 0.053 * sin($m + 2 * $elongation)
        + 0.046 * sin(2 * $elongation - $mSun) + 0.041 * sin($m - $mSun)
        - 0.035 * sin($elongation) - 0.031 * sin($m + $mSun)
        - 0.015 * sin(2 * $arg - 2 * $elongation) + 0.011 * sin($m - 4 * $elongation));
    $lat += deg2rad(-0.173 * sin($arg - 2 * $elongation) - 0.055 * sin($m - $arg - 2 * $elongation)
        - 0.046 * sin($m + $arg - 2 * $elongation) + 0.033 * sin($arg + 2 * $elongation)
        + 0.017 * sin(2 * $m + $arg));
    $rMoon = 60.2666 * hypot($moon[0], $moon[1]) - 0.58 * cos($m - 2 * $elongation)
        - 0.46 * cos(2 * $elongation);
    $diff = $lon - $sunLon;
    $cosElongation = max(-1.0, min(1.0, cos($lat) * cos($diff)));
    $sinElongation = sqrt(max(0.0, 1 - $cosElongation * $cosElongation));
    $phaseAngle = atan2($sunDistance * $sinElongation, $rMoon - $sunDistance * $cosElongation);
    return array(fmod(rad2deg($diff) + 1080, 360), 50 * (1 + cos($phaseAngle)));
}

/**
 * Return current lunar phase, age, illumination, direction and upcoming events.
 *
 * @param int $timestamp UTC timestamp.
 * @return array Phase key, illumination percentage, age in days, waxing flag and event timestamps.
 */
function astronomy_moon_today($timestamp)
{
    $k = astronomy_lunar_index($timestamp);
    $lastNew = $lastFull = null;
    $nextNew = $nextFull = null;
    for ($i = $k - 1; $i <= $k + 2; $i++) {
        $new = astronomy_lunar_event($i, 0);
        $full = astronomy_lunar_event($i, 2);
        if ($new <= $timestamp) {
            $lastNew = $new;
        } elseif ($nextNew === null) {
            $nextNew = $new;
        }
        if ($full <= $timestamp) {
            $lastFull = $full;
        } elseif ($nextFull === null) {
            $nextFull = $full;
        }
    }
    $geometry = astronomy_lunar_geometry($timestamp);
    $names = array('new_moon', 'waxing_crescent', 'first_quarter', 'waxing_gibbous',
        'full_moon', 'waning_gibbous', 'last_quarter', 'waning_crescent');
    return array(
        'phase' => $names[(int) floor(($geometry[0] + 22.5) / 45.0) % 8],
        'illumination' => $geometry[1],
        'age' => ($timestamp - $lastNew) / 86400.0,
        'waxing' => $lastNew > $lastFull,
        'next_full' => $nextFull,
        'next_new' => $nextNew,
    );
}

/**
 * List principal events whose civil dates belong to a requested month.
 *
 * @param int $year Civil Gregorian year.
 * @param int $month Civil month, 1–12.
 * @param DateTimeZone $zone Site or configured timezone.
 * @return array Chronologically ordered entries with phase key and UTC timestamp.
 */
function astronomy_lunar_calendar($year, $month, DateTimeZone $zone)
{
    if ($year < 1970 || $year > 2050 || !checkdate($month, 1, $year)) {
        return array();
    }
    $lo = new DateTime(sprintf('%04d-%02d-01 00:00:00', $year, $month), $zone);
    $hi = clone $lo;
    $hi->modify('first day of next month');
    $start = $lo->getTimestamp();
    $end = $hi->getTimestamp();
    $names = array('new_moon', 'first_quarter', 'full_moon', 'last_quarter');
    $rows = array();
    for ($i = astronomy_lunar_index($start) - 1; $i <= astronomy_lunar_index($end) + 1; $i++) {
        foreach ($names as $phase => $label) {
            $time = astronomy_lunar_event($i, $phase);
            if ($time >= $start && $time < $end) {
                $rows[] = array('phase' => $label, 'timestamp' => $time);
            }
        }
    }
    return $rows;
}

/**
 * Draw a progressive lunar disc (simple schematic, not an observing chart).
 *
 * @param float $illumination Illuminated area, from 0 to 100 percent.
 * @param bool $waxing Northern orientation lights right if increasing.
 * @param bool $southern Mirror the diagram for a southern schematic.
 * @return string SVG markup without external references or user-controlled attributes.
 */
function astronomy_moon_svg($illumination, $waxing, $southern = false)
{
    $illumination = is_numeric($illumination) && is_finite((float) $illumination)
        ? max(0.0, min(100.0, (float) $illumination)) : 0.0;
    $svg = '<svg class="astronomy-moon-disc" viewBox="0 0 100 100" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">'
         . '<circle class="astronomy-moon-shadow" cx="50" cy="50" r="47" fill="#263448" stroke="#64748b" />';
    if ($illumination >= 99.999) {
        $svg .= '<circle class="astronomy-moon-light" cx="50" cy="50" r="47" fill="#f7e6b8" />';
    } elseif ($illumination >= 0.001) {
        // The terminator is a half-ellipse with signed width proportional to the lit area.
        $right = ((bool) $waxing !== (bool) $southern);
        $edgeSweep = $right ? 1 : 0;
        $innerSweep = ((($illumination < 50.0) ? !$right : $right) ? 1 : 0);
        $radius = number_format(abs(1 - $illumination * 0.02) * 47, 4, '.', '');
        $svg .= '<path class="astronomy-moon-light" fill="#f7e6b8" d="M50 3 A47 47 0 0 ' . $edgeSweep
              . ' 50 97 A' . $radius . ' 47 0 0 ' . $innerSweep . ' 50 3 Z" />';
    }
    return $svg . '</svg>';
}
