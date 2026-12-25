<?php
/**
 * Astronomy 0.3.0 | Native settings and defensive normalization.
 * SPDX-License-Identifier: GPL-2.0-only
 * @package Astronomy
 */

/** @return array Setting defaults, types and native choice IDs. */
function astronomy_config_entries()
{
    return array(
        'moon_enabled' => array(1, 'select', 0),
        'sun_enabled' => array(0, 'select', 0),
        'calendar_enabled' => array(0, 'select', 0),
        'seasons_enabled' => array(0, 'select', 0),
        'block_side' => array('right', 'select', 5),
        'timezone' => array('', 'text', null),
        'latitude' => array('', 'text', null),
        'longitude' => array('', 'text', null),
        'hemisphere' => array('auto', 'select', 1),
        'size' => array('medium', 'select', 2),
        'spacing' => array('normal', 'select', 3),
        'palette' => array('night', 'select', 4),
        'detail' => array('detailed', 'select', 6),
        'sidebar_home_only' => array(0, 'select', 0),
        'sidebar_promo' => array(0, 'select', 0),
        'moon_page_enabled' => array(1, 'select', 0),
        'sun_page_enabled' => array(0, 'select', 0),
        'calendar_page_enabled' => array(0, 'select', 0),
        'seasons_page_enabled' => array(0, 'select', 0),
        'center_promo' => array(0, 'select', 0),
        'menu_link' => array(0, 'select', 0),
    );
}

/** @return array Allowed preset keys by choice ID. */
function astronomy_config_choices()
{
    return array(1 => array('auto', 'north', 'south'), 2 => array('small', 'medium', 'large'),
        3 => array('compact', 'normal', 'roomy'), 4 => array('night', 'light', 'dusk'),
        5 => array('left', 'right'), 6 => array('compact', 'detailed'));
}

/**
 * @param mixed $value Setting value.
 * @param int $limit Maximum absolute degrees.
 * @return float|string|null Valid decimal, blank or invalid.
 */
function astronomy_config_coordinate($value, $limit)
{
    if (!is_string($value) && !is_float($value) && !is_int($value)) {
        return null;
    }
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    if (!preg_match('/\A[+-]?(?:[0-9]{1,3}(?:\.[0-9]{1,12})?|\.[0-9]{1,12})\z/D', $value)) {
        return null;
    }
    $number = (float) $value;
    return abs($number) <= $limit ? $number : null;
}

/**
 * @param mixed $value Setting value.
 * @return string|null Valid IANA name, blank or invalid.
 */
function astronomy_config_timezone($value)
{
    if (!is_string($value)) {
        return null;
    }
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    static $allowed = null;
    if ($allowed === null) {
        $allowed = array_fill_keys(DateTimeZone::listIdentifiers(), true);
    }
    return isset($allowed[$value]) ? $value : null;
}

/**
 * @param array $values Settings read from the site.
 * @return array Effective settings safe for rendering.
 */
function astronomy_normalize_config(array $values)
{
    $clean = array();
    $choices = astronomy_config_choices();
    foreach (astronomy_config_entries() as $key => $entry) {
        $default = $entry[0];
        if (substr($key, -13) === '_page_enabled') {
            $legacyKey = substr($key, 0, -13) . '_enabled';
            if (isset($clean[$legacyKey])) {
                $default = $clean[$legacyKey];
            }
        }
        $raw = array_key_exists($key, $values) ? $values[$key] : $default;
        if ($entry[2] === 0) {
            $clean[$key] = in_array($raw, array(1, '1', true), true);
        } elseif ($entry[2] !== null) {
            $clean[$key] = in_array($raw, $choices[$entry[2]], true) ? $raw : $entry[0];
        } else {
            $valid = $key === 'timezone' ? astronomy_config_timezone($raw)
                : astronomy_config_coordinate($raw, $key === 'latitude' ? 90 : 180);
            $clean[$key] = $valid === null ? '' : $valid;
        }
    }
    return $clean;
}

/** @return array Normalized native settings from the current Geeklog site. */
function astronomy_get_config()
{
    $values = config::get_instance()->get_config('astronomy');
    return astronomy_normalize_config(is_array($values) ? $values : array());
}

/** @return bool True when the current native language is French. */
function astronomy_native_french()
{
    $language = function_exists('COM_getLanguage') ? COM_getLanguage() : '';
    return is_string($language) && strpos(strtolower($language), 'french') === 0;
}

/**
 * @param string $text UTF-8 string.
 * @return string Text in the selected Geeklog document charset.
 */
function astronomy_native_label($text)
{
    $charset = function_exists('COM_getCharset') ? COM_getCharset() : 'UTF-8';
    if (strtolower(str_replace('-', '', $charset)) === 'utf8') {
        return $text;
    }
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', $charset . '//TRANSLIT', $text);
        if ($converted !== false) {
            return $converted;
        }
    }
    return $text;
}
