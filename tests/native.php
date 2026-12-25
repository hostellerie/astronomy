<?php
/**
 * Astronomy 0.3.0 | Fast verification of the native registration and settings contract.
 * SPDX-License-Identifier: GPL-2.0-only
 * @package Astronomy
 */

define('VERSION', '2.2.2');
define('TOPIC_ALL_OPTION', 0);
define('TOPIC_HOMEONLY_OPTION', 1);
$_CONF = array('language' => 'french_france', 'site_admin_url' => 'http://example.test/admin',
    'site_url' => 'http://example.test', 'path_html' => dirname(__DIR__) . '/public_html/');
$mockRights = false;
$mockHome = false;
$mockConfig = array();
$_TABLES = array('conf_values' => 'fixture_conf_values');
$LANG_configsections = $LANG_confignames = $LANG_configsubgroups = $LANG_tab = $LANG_fs = $LANG_configselects = array();
$mockLanguage = 'french_france';

/** @return string Effective Geeklog language fixture. */
function COM_getLanguage()
{
    global $mockLanguage;
    return $mockLanguage;
}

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

/** @return bool Native fixture home page status. */
function COM_onFrontpage()
{
    global $mockHome;
    return $mockHome;
}

/**
 * @param string $value SQL value.
 * @return string Escaped fixture name.
 */
function DB_escapeString($value)
{
    return addslashes($value);
}

/**
 * @param string $query Query in the expected native install shape.
 * @param int $ignore Native DB error handling flag.
 * @return array Existing-row fixture.
 */
function DB_query($query, $ignore)
{
    global $mockConfig;
    if (!preg_match("/WHERE name = '([a-z_]+)' AND group_name = 'astronomy' AND subgroup = 0/", $query, $m)) {
        throw new RuntimeException('Unexpected DB query in native setup');
    }
    return array_key_exists($m[1], $mockConfig) ? array($m[1]) : array();
}

/** @return bool Simulate a healthy DB connection. */
function DB_error()
{
    return false;
}

/**
 * @param array $result Fixture rows.
 * @return int Result size.
 */
function DB_numRows($result)
{
    return count($result);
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

    /**
     * @param string $name Setting key.
     * @param mixed $value Initial value.
     * @param string $type Native widget.
     * @param int $subgroup Native subgroup.
     * @param int $fieldset Native fieldset.
     * @param int|null $choices Native option list.
     * @param int $order Display order.
     * @param bool $show Native widget visibility.
     * @param string $group Native configuration group.
     * @param int $tab Native tab.
     * @return void
     */
    public function add($name, $value, $type, $subgroup, $fieldset, $choices, $order, $show, $group, $tab)
    {
        global $mockConfig;
        $mockConfig[$name] = $value;
    }

    /** @return void The fixture has no persistent cache. */
    public function initConfig()
    {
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
astronomy_native_assert(astronomy_native_french(), 'native configuration uses effective Geeklog French language');
$mockLanguage = 'english';
astronomy_native_assert(!astronomy_native_french(), 'native configuration follows effective Geeklog English language');
$mockLanguage = 'french_france';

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
$mockConfig = array('moon_enabled' => 0, 'sun_enabled' => 1, 'calendar_enabled' => 1, 'seasons_enabled' => 0);
$c = astronomy_get_config();
astronomy_native_assert($c['sun_page_enabled'] && $c['calendar_page_enabled']
    && !$c['moon_page_enabled'] && !$c['seasons_page_enabled'], 'Legacy fallback mirrors sidebar flags');
astronomy_native_assert(plugin_load_configuration_astronomy('astronomy'), 'Native settings upgrade succeeds');
astronomy_native_assert($mockConfig['sun_page_enabled'] === 1 && $mockConfig['calendar_page_enabled'] === 1
    && $mockConfig['moon_page_enabled'] === 0 && $mockConfig['seasons_page_enabled'] === 0, 'Upgrade persists legacy page visibility');
$mockConfig['sun_enabled'] = 0;
$mockConfig['calendar_page_enabled'] = 0;
astronomy_native_assert(plugin_load_configuration_astronomy('astronomy'), 'Native upgrade retry succeeds');
$c = astronomy_get_config();
astronomy_native_assert(!$c['sun_enabled'] && $c['sun_page_enabled'] && $c['calendar_enabled']
    && !$c['calendar_page_enabled'], 'Sidebar and page visibility remain independent after retry');
astronomy_native_assert(!$c['sidebar_home_only'] && !$c['sidebar_promo'] && !$c['center_promo'] && !$c['menu_link'],
    'Promotion settings default off after upgrade');
astronomy_native_assert(plugin_getmenuitems_astronomy() === array() && plugin_centerblock_astronomy() === '',
    'No promotional output by default');
$mockConfig['menu_link'] = 1;
astronomy_native_assert(plugin_getmenuitems_astronomy() === array('Astronomy' => 'http://example.test/astronomy/'),
    'Enabled menu uses canonical site path');
$mockConfig['center_promo'] = 1;
$mockConfig['sidebar_home_only'] = 1;
astronomy_native_assert(plugin_getBlocks_astronomy('right') === array(), 'Home-only blocks suppressed away from home');
astronomy_native_assert(plugin_getBlocksConfig_astronomy('right')[0]['topic_option'] === TOPIC_HOMEONLY_OPTION,
    'Native block administration still lists home-only blocks');
$mockHome = true;
astronomy_native_assert(plugin_centerblock_astronomy(0) === '' && plugin_centerblock_astronomy(2) === ''
    && plugin_centerblock_astronomy(1, 2) === '' && plugin_centerblock_astronomy(1, 1, 'topic') === '',
    'Center promo never replaces content, repeats or appears on a topic');
$markup = plugin_centerblock_astronomy();
astronomy_native_assert(strpos($markup, 'class="astro-promo"') !== false && strpos($markup, '/astronomy/') !== false,
    'Native home page center promo links to full page');
$mockConfig['sun_page_enabled'] = 0;
astronomy_native_assert(plugin_getmenuitems_astronomy() === array() && plugin_centerblock_astronomy() === '',
    'Do not promote an empty overview');
echo "PASS native metadata, ACL, placement, promotion, upgrade preservation and validated settings\n";
