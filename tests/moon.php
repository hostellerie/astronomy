<?php
/**
 * Astronomy | tests/moon.php
 *
 * Offline acceptance against USNO phase and illumination fixtures.
 * Distributed under the plugin's LICENSE.
 *
 * @package Astronomy
 */
require __DIR__ . '/../lib/moon.php';

/**
 * Exit with a diagnostic when an astronomical expectation is not met.
 *
 * @param bool $condition Assertion result.
 * @param string $message Diagnostic.
 * @return void
 */
function astronomy_test_moon($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: " . $message . "\n");
        exit(1);
    }
}

/**
 * Read each non-empty reference record, ignoring provenance and header lines.
 *
 * @param string $name CSV fixture filename.
 * @return array CSV rows.
 */
function astronomy_test_moon_rows($name)
{
    $rows = array();
    foreach (file(__DIR__ . '/' . $name, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if ($line[0] !== '#' && substr($line, 0, 3) !== 'ut,') {
            $rows[] = explode(',', $line);
        }
    }
    return $rows;
}

$utc = new DateTimeZone('UTC');
$byMonth = array();
foreach (astronomy_test_moon_rows('moon-phases-usno.csv') as $row) {
    $byMonth[substr($row[0], 0, 7)][] = $row;
}
$counts = array();
$maxError = 0;
foreach ($byMonth as $ym => $expected) {
    list($y, $m) = array_map('intval', explode('-', $ym));
    $actual = astronomy_lunar_calendar($y, $m, $utc);
    astronomy_test_moon(count($actual) === count($expected), $ym . ': count differs');
    foreach ($expected as $i => $row) {
        $reference = new DateTimeImmutable($row[0], $utc);
        $delta = abs($reference->getTimestamp() - $actual[$i]['timestamp']);
        astronomy_test_moon($row[1] === $actual[$i]['phase'], $row[0] . ': out-of-order phase');
        astronomy_test_moon($delta <= 120, $row[0] . ': difference of ' . $delta . 's exceeds 120s');
        if (!isset($counts[$row[1]])) {
            $counts[$row[1]] = 0;
        }
        $counts[$row[1]]++;
        $maxError = max($maxError, $delta);
    }
}
astronomy_test_moon(count($counts) === 4 && array_sum($counts) >= 290, 'missing principal phase fixtures');
printf("PASS %d USNO principal events; maximum difference %ds (tolerance 120s).\n", array_sum($counts), $maxError);

$maxIlluminationError = 0;
$illumRows = astronomy_test_moon_rows('moon-illumination-usno.csv');
astronomy_test_moon(count($illumRows) >= 10, 'missing illumination fixtures');
foreach ($illumRows as $row) {
    $reference = new DateTimeImmutable($row[0], $utc);
    $model = astronomy_moon_today($reference->getTimestamp());
    $delta = abs($model['illumination'] - (float) $row[1]);
    astronomy_test_moon($delta <= 1.5, $row[0] . ': illumination differs by ' . $delta . ' pp');
    $maxIlluminationError = max($maxIlluminationError, $delta);
}
printf("PASS %d USNO illumination references; maximum difference %.2f pp (tolerance 1.5 pp).\n",
    count($illumRows), $maxIlluminationError);

$honolulu = new DateTimeZone('Pacific/Honolulu');
$november = astronomy_lunar_calendar(2024, 11, $honolulu);
$december = astronomy_lunar_calendar(2024, 12, $utc);
$firstDecember = $december[0]['timestamp'];
$lastNovember = end($november);
$local = new DateTimeImmutable('@' . $firstDecember);
astronomy_test_moon($firstDecember === $lastNovember['timestamp']
    && $local->setTimezone($honolulu)->format('Y-m-d') === '2024-11-30', 'local month boundary handling');
$last = 0;
foreach (astronomy_lunar_calendar(2024, 3, new DateTimeZone('America/New_York')) as $row) {
    astronomy_test_moon($row['timestamp'] > $last, 'DST month events not sorted');
    $last = $row['timestamp'];
}
astronomy_test_moon(astronomy_lunar_calendar(2024, 13, $utc) === array()
    && astronomy_lunar_calendar(1900, 1, $utc) === array(), 'calendar rejects unsupported dates');

$today = astronomy_moon_today($firstDecember);
$prior = astronomy_moon_today($firstDecember - 1);
$after = astronomy_moon_today($firstDecember + 1);
astronomy_test_moon($today['phase'] === 'new_moon' && $today['age'] === 0.0
    && $today['waxing'] === true && $prior['waxing'] === false
    && $prior['next_new'] === $firstDecember && $after['age'] > 0
    && $today['next_new'] > $firstDecember && $today['next_full'] > $firstDecember,
    'new Moon boundary, age and future-only dates');
$full = $today['next_full'];
astronomy_test_moon(astronomy_moon_today($full - 1)['waxing']
    && !astronomy_moon_today($full)['waxing']
    && astronomy_moon_today($full)['phase'] === 'full_moon',
    'full Moon instant and direction change');
$names = array();
for ($day = 0; $day < 30; $day++) {
    $data = astronomy_moon_today($firstDecember + 86400 * $day);
    $names[$data['phase']] = true;
    astronomy_test_moon($data['illumination'] >= 0 && $data['illumination'] <= 100
        && $data['age'] >= 0 && $data['age'] < 30, 'daily bounds');
}
astronomy_test_moon(count($names) === 8, 'eight named phase bins');
echo "PASS month boundary, DST, validity, age, direction and eight phase bins.\n";

$right = astronomy_moon_svg(15, true, false);
$left = astronomy_moon_svg(15, true, true);
$quarter = astronomy_moon_svg(50, true, false);
$new = astronomy_moon_svg(0, true, false);
$full = astronomy_moon_svg(100, false, false);
astronomy_test_moon(strpos($left, 'A47 47 0 0 0 50 97 A32.9000') !== false
    && strpos($right, 'A47 47 0 0 1 50 97 A32.9000') !== false
    && $right === astronomy_moon_svg(15, false, true), 'schematic hemispheres and crescent orientation');
astronomy_test_moon(strpos($quarter, 'A0.0000') !== false && strpos($new, 'astronomy-moon-light') === false
    && substr_count($full, '<circle') === 2, 'continuous terminator and edge cases');
astronomy_test_moon(strpos(astronomy_moon_svg('"><script>', true), '<script>') === false,
    'SVG accepts no active strings');
echo "PASS progressive SVG geometry, hemisphere mirror and safe interpolation.\n";
