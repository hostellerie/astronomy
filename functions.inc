<?php
/**
 * Astronomy 0.3.0 | Geeklog discovery, native blocks and assets.
 * SPDX-License-Identifier: GPL-2.0-only
 * @package Astronomy
 */
require_once __DIR__ . '/autoinstall.php';
require_once __DIR__ . '/config_language.php';

/** @return string Current package version. */
function plugin_chkVersion_astronomy()
{
    $meta = plugin_autoinstall_astronomy('astronomy');
    return $meta['info']['pi_version'];
}

/** @return bool Whether configuration and the site version marker are current. */
function plugin_upgrade_astronomy()
{
    global $_TABLES;
    if (!plugin_load_configuration_astronomy('astronomy')) {
        return false;
    }
    DB_change($_TABLES['plugins'], 'pi_version', plugin_chkVersion_astronomy(), 'pi_name', 'astronomy');
    return !DB_error();
}

/** @return array Native uninstall descriptor; there is no plugin SQL schema. */
function plugin_autouninstall_astronomy()
{
    $meta = plugin_autoinstall_astronomy('astronomy');
    return array('tables' => array(), 'groups' => array_keys($meta['groups']),
        'features' => array_keys($meta['features']), 'vars' => array(),
        'php_blocks' => array('phpblock_astronomy_moon', 'phpblock_astronomy_sun',
            'phpblock_astronomy_calendar', 'phpblock_astronomy_seasons'));
}

/** @return array Native admin link or an empty array without permission. */
function plugin_getadminoption_astronomy()
{
    global $_CONF;
    return SEC_hasRights('astronomy.admin')
        ? array('Astronomy', $_CONF['site_admin_url'] . '/plugins/astronomy/index.php', '')
        : array();
}

/** @return array|false Command and Control descriptor. */
function plugin_cclabel_astronomy()
{
    global $_CONF;
    if (!SEC_hasRights('astronomy.admin')) {
        return false;
    }
    $url = $_CONF['site_admin_url'] . '/plugins/astronomy/';
    return array('Astronomy', $url . 'index.php', $url . 'astronomy.svg');
}

/** @return string No raw header output is needed; register the native resource. */
function plugin_getheadercode_astronomy()
{
    global $_CONF, $_SCRIPTS, $_ASTRONOMY_NEEDS_CSS;
    $script = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
    $ownPage = strpos($script, '/astronomy/') !== false;
    if (($ownPage || !empty($_ASTRONOMY_NEEDS_CSS)) && !empty($_SCRIPTS) && !empty($_CONF['site_url'])) {
        $asset = $_CONF['path_html'] . 'astronomy/astronomy.css';
        $hash = is_readable($asset) ? sha1_file($asset) : false;
        $version = plugin_chkVersion_astronomy() . ($hash ? '-' . substr($hash, 0, 12) : '');
        $_SCRIPTS->setCSSFile('astronomy',
            rtrim($_CONF['site_url'], '/') . '/astronomy/astronomy.css?v=' . rawurlencode($version));
    }
    return '';
}

/**
 * @param string $side Requested native block column.
 * @param string $topic Native topic. Astronomy enables its blocks site-wide.
 * @return array Native descriptors for Blocks administration.
 */
function plugin_getBlocksConfig_astronomy($side, $topic = '')
{
    $config = astronomy_get_config();
    if ($side !== $config['block_side']) {
        return array();
    }
    $titles = astronomy_native_titles();
    $blocks = array();
    $order = 100;
    foreach ($titles as $module => $title) {
        $blocks[] = array('plugin' => 'Astronomy', 'name' => 'astronomy_' . $module,
            'title' => astronomy_native_label($title), 'type' => 'dynamic',
            'onleft' => $side === 'left' ? 1 : 0, 'blockorder' => $order,
            'allow_autotags' => false, 'help' => '', 'enable' => $config[$module . '_enabled'],
            'topic_option' => TOPIC_ALL_OPTION, 'topic' => array(), 'inherit' => array());
        $order += 10;
    }
    return $blocks;
}

/**
 * @param string $side Requested native block column.
 * @param string $topic Native topic.
 * @return array Rendered Astronomy dynamic blocks.
 */
function plugin_getBlocks_astronomy($side, $topic = '')
{
    $rendered = array();
    foreach (plugin_getBlocksConfig_astronomy($side, $topic) as $block) {
        if (!$block['enable']) {
            continue;
        }
        $block['content'] = astronomy_native_block(substr($block['name'], strlen('astronomy_')));
        $block['convert_newlines'] = false;
        $block['css_id'] = $block['name'];
        $block['css_classes'] = 'astronomy-native-block';
        $rendered[] = $block;
    }
    return $rendered;
}

/**
 * @param string $module Module identifier.
 * @return string Rendered HTML, blank when disabled.
 */
function astronomy_native_block($module)
{
    $config = astronomy_get_config();
    if (empty($config[$module . '_enabled'])) {
        return '';
    }
    global $_ASTRONOMY_NEEDS_CSS;
    require_once __DIR__ . '/lib/render.php';
    $html = astronomy_render_block($module);
    if ($html !== '') {
        $_ASTRONOMY_NEEDS_CSS = true;
    }
    return $html;
}

/** @return string Native Moon Today PHP-block content. */
function phpblock_astronomy_moon()
{
    return astronomy_native_block('moon');
}

/** @return string Native Sun Today PHP-block content. */
function phpblock_astronomy_sun()
{
    return astronomy_native_block('sun');
}

/** @return string Native Lunar Calendar PHP-block content. */
function phpblock_astronomy_calendar()
{
    return astronomy_native_block('calendar');
}

/** @return string Native Seasons PHP-block content. */
function phpblock_astronomy_seasons()
{
    return astronomy_native_block('seasons');
}
