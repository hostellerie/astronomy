<?php
/**
 * Astronomy 0.3.0 | Fast verification of the native registration and settings contract.
 * SPDX-License-Identifier: GPL-2.0-only
 * @package Astronomy
 */

define('VERSION', '2.2.2');
define('TOPIC_ALL_OPTION', 0);
$_CONF = array('language' => 'french_france', 'site_admin_url' => 'http://example.test/admin',
    'site_url' => 'http://example.test', 'path_html' => dirname(__DIR__) . '/public_html/');
$mockRights = false;
$mockConfig = array();
$LANG_configsections = $LANG_confignames = $LANG_configsubgroups = $LANG_tab = $LANG_fs = $LANG_configselects = array();

/** @return string Legacy browser charset fixture. */
function COM_getCharset()
{
    return 'ISO-8859-1';
}

/**
 * @param string $permission Named native permission.
 * @return bool Whether the fixture user has it.
 */
function SEC_hasRights($permission)
{
    global $mockRights;
    return $mockRights && $permission === 'astronomy.admin';
}

class config
{
    /** @return config Simple native configuration fixture. */
    public static function get_instance()
    {
        return new self();
    }

    /**
     * @param string $section Native group.
     * @return array Configuration of the current fixture site.
     */
    public function get_config($section)
    {
        global $mockConfig;
        return $section === 'astronomy' ? $mockConfig : array();
    }
}

/**
 * @param bool $condition Test outcome.
 * @param string $message Failure diagnosis.
 * @return void
 */
function astronomy_native_assert($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

require dirname(__DIR__) . '/functions.inc';
require dirname(__DIR__) . '/configuration_validation.php';

$metadata = plugin_autoinstall_astronomy('astronomy');
astronomy_native_assert($metadata['info']['pi_version'] === plugin_chkVersion_astronomy(), 'Version parity');
astronomy_native_assert(!isset($metadata['tables']), 'No plugin tables');
astronomy_native_assert(plugin_compatible_with_this_version_astronomy('astronomy'), 'Minimum runtime fixture');
astronomy_native_assert(count(plugin_getBlocksConfig_astronomy('right')) === 4, 'All blocks listed');
astronomy_native_assert(count(plugin_getBlocksConfig_astronomy('left')) === 0, 'Single configured side');
astronomy_native_assert(phpblock_astronomy_sun() === '', 'Disabled module does not render');
astronomy_native_assert(plugin_getadminoption_astronomy() === array() && plugin_cclabel_astronomy() === false, 'Admin ACL');
$mockRights = true;
astronomy_native_assert(strpos(plugin_getadminoption_astronomy()[1], '/plugins/astronomy/index.php') !== false, 'Native admin URL');
$mockConfig = array('block_side' => 'left', 'latitude' => '0', 'longitude' => '-180.0',
    'timezone' => 'Asia/Bangkok', 'size' => '<script>', 'sun_enabled' => '1');
$c = astronomy_get_config();
astronomy_native_assert($c['latitude'] === 0.0 && $c['longitude'] === -180.0, 'Zero and signed coordinates');
astronomy_native_assert($c['timezone'] === 'Asia/Bangkok' && $c['size'] === 'medium', 'IANA and safe presets');
astronomy_native_assert(count(plugin_getBlocksConfig_astronomy('left')) === 4 && $c['sun_enabled'] === true, 'Config changes effective');
astronomy_native_assert(!custom_validation_astronomy_location('', array(array('latitude' => '90.0001'))), 'Latitude upper bound');
astronomy_native_assert(!custom_validation_astronomy_location('', array(array('timezone' => '+01:00'))), 'Numeric timezone rejected');
astronomy_native_assert(custom_validation_astronomy_location('', array(array('timezone' => 'UTC'))), 'UTC is allowed');
astronomy_native_assert(custom_validation_astronomy_location('', array(array('longitude' => ''))), 'Coordinate can inherit unavailable state');
astronomy_native_assert(count($LANG_confignames['astronomy']) === count(astronomy_config_entries()), 'All settings translated');
astronomy_native_assert(count($_CONF_VALIDATE['astronomy']) === count(astronomy_config_entries()), 'All settings validated');
echo "PASS native metadata, ACL hook, placement, locale labels and validated settings\n";
