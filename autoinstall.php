<?php
/**
 * Astronomy 0.3.1 | Geeklog package discovery and configuration installation.
 * SPDX-License-Identifier: GPL-2.0-only
 * @package Astronomy
 */
require_once __DIR__ . '/native_config.php';

/**
 * @param string $plugin Native identifier.
 * @return array Native autoinstall metadata.
 */
function plugin_autoinstall_astronomy($plugin)
{
    return array(
        'info' => array('pi_name' => 'astronomy', 'pi_display_name' => 'Astronomy',
            'pi_version' => '0.3.1', 'pi_gl_version' => '2.2.2',
            'pi_homepage' => 'https://github.com/hostellerie/astronomy'),
        'groups' => array('Astronomy Admin' => 'Administer Astronomy and its blocks'),
        'features' => array('astronomy.admin' => 'Manage Astronomy',
            'config.astronomy.tab_main' => 'Configure Astronomy'),
        'mappings' => array('astronomy.admin' => array('Astronomy Admin'),
            'config.astronomy.tab_main' => array('Astronomy Admin')),
    );
}

/**
 * @param string $plugin Native identifier.
 * @return bool Whether both minimum versions are met.
 */
function plugin_compatible_with_this_version_astronomy($plugin)
{
    return defined('VERSION') && version_compare(VERSION, '2.2.2', '>=')
        && version_compare(PHP_VERSION, '5.6.40', '>=');
}

/**
 * Load defaults, preserving settings already present on this site.
 * @param string $plugin Native identifier.
 * @return bool Whether all settings are installed.
 */
function plugin_load_configuration_astronomy($plugin)
{
    global $_TABLES;
    $config = config::get_instance();
    $entries = array('sg_main' => array(null, 'subgroup', null),
        'tab_main' => array(null, 'tab', null), 'fs_main' => array(null, 'fieldset', null));
    $entries += astronomy_config_entries();
    // On upgrades, initialize absent page settings from the site's old sidebar configuration.
    $before = astronomy_get_config();
    foreach (array('moon', 'sun', 'calendar', 'seasons') as $module) {
        $key = $module . '_page_enabled';
        $entries[$key][0] = $before[$key] ? 1 : 0;
    }
    $sort = 0;
    foreach ($entries as $name => $entry) {
        $escaped = DB_escapeString($name);
        $result = DB_query("SELECT name FROM {$_TABLES['conf_values']} "
            . "WHERE name = '$escaped' AND group_name = 'astronomy' AND subgroup = 0", 1);
        if ($result === false || DB_error()) {
            return false;
        }
        if ((int) DB_numRows($result) === 0) {
            $config->add($name, $entry[0], $entry[1], 0, 0, $entry[2], $sort, true, 'astronomy', 0);
        }
        $sort += 10;
    }
    $config->initConfig();
    $values = $config->get_config('astronomy');
    return is_array($values) && !array_diff_key(astronomy_config_entries(), $values);
}
