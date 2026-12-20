<?php
/**
 * Astronomy | Native administrator help. GPL-2.0-only.
 * @package Astronomy
 */
require_once '../../../lib-common.php';
if (!in_array('astronomy', $_PLUGINS, true)) {
    COM_handle404();
    exit;
}
if (!SEC_hasRights('astronomy.admin') && !SEC_inGroup('Root')) {
    http_response_code(403);
    echo COM_createHTMLDocument('<p>Access denied.</p>', array('pagetitle' => 'Astronomy'));
    exit;
}
require_once $_CONF['path'] . 'plugins/astronomy/lib/render.php';
$t = astronomy_ui_text();
$conf = astronomy_get_config();
$enabled = '';
foreach (array('_enabled' => 'sidebar_modules', '_page_enabled' => 'page_modules') as $suffix => $heading) {
    $moduleList = '';
    foreach (array('moon', 'sun', 'calendar', 'seasons') as $key) {
        if ($conf[$key . $suffix]) {
            $moduleList .= '<li>' . astronomy_ui_h($t[$key]) . '</li>';
        }
    }
    $enabled .= '<h3>' . astronomy_ui_h($t[$heading]) . '</h3>'
        . ($moduleList === '' ? astronomy_ui_info($t['no_modules']) : '<ul>' . $moduleList . '</ul>');
}
$topics = '';
foreach (array('install', 'blocks', 'local', 'style', 'cache', 'limits', 'problems') as $topic) {
    $topics .= '<details' . ($topic === 'install' ? ' open' : '') . '><summary>'
        . astronomy_ui_h($t['step_' . $topic]) . '</summary>'
        . '<p>' . astronomy_ui_h($t[$topic . '_help']) . '</p></details>';
}
$nav = '<form method="post" action="' . astronomy_ui_h($_CONF['site_admin_url'] . '/configuration.php')
    . '"><input type="hidden" name="conf_group" value="astronomy"><button type="submit">'
    . astronomy_ui_h($t['configuration']) . '</button></form><a href="'
    . astronomy_ui_h($_CONF['site_url'] . '/astronomy/') . '">' . astronomy_ui_h($t['public_view']) . '</a>';
$html = astronomy_ui_template('help', array('language' => astronomy_ui_language(),
    'title' => astronomy_ui_h($t['astronomy'] . ' : ' . $t['help']), 'navigation' => $nav,
    'enabled_heading' => astronomy_ui_h($t['enabled']),
    'enabled' => $enabled,
    'topics' => $topics
));
echo COM_createHTMLDocument(astronomy_ui_charset($html), array(
    'pagetitle' => astronomy_ui_charset($t['astronomy']), 'what' => 'menu'
));
