<?php
/**
 * Astronomy 0.3.0 | Native Geeklog Configuration validation.
 * SPDX-License-Identifier: GPL-2.0-only
 * @package Astronomy
 */
require_once __DIR__ . '/native_config.php';

global $_CONF_VALIDATE;
$astroChoices = astronomy_config_choices();
foreach (astronomy_config_entries() as $astroKey => $astroEntry) {
    if ($astroEntry[2] === 0) {
        $astroRule = 'boolean';
    } elseif ($astroEntry[2] !== null) {
        $astroRule = array('inList', $astroChoices[$astroEntry[2]], true);
    } else {
        $astroRule = 'astronomy_location';
    }
    $_CONF_VALIDATE['astronomy'][$astroKey] = array('rule' => $astroRule, 'allowEmpty' => true);
}
unset($astroChoices, $astroKey, $astroEntry, $astroRule);

/**
 * @param string $rule Native validation rule identifier.
 * @param array $params Field/value map and metadata sent by Core.
 * @return bool Whether the named geographic setting is valid.
 */
function custom_validation_astronomy_location($rule, $params)
{
    $field = isset($params[0]) && is_array($params[0]) ? $params[0] : array();
    if (array_key_exists('timezone', $field)) {
        return astronomy_config_timezone($field['timezone']) !== null;
    }
    if (array_key_exists('latitude', $field)) {
        return astronomy_config_coordinate($field['latitude'], 90) !== null;
    }
    if (array_key_exists('longitude', $field)) {
        return astronomy_config_coordinate($field['longitude'], 180) !== null;
    }
    return false;
}
