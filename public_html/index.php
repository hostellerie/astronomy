<?php
/**
 * Astronomy | Read-only, themed overview and month navigation. GPL-2.0-only.
 * @package Astronomy
 */
require_once dirname(__DIR__) . '/lib-common.php';
if (!in_array('astronomy', $_PLUGINS, true)) {
    COM_handle404();
    exit;
}
require_once $_CONF['path'] . 'plugins/astronomy/lib/render.php';
$t = astronomy_ui_text();
$cards = '';
foreach (array('moon', 'sun', 'calendar', 'seasons') as $module) {
    $result = astronomy_render_block($module, isset($_GET['month']) ? $_GET['month'] : null, true, 'page');
    if ($result !== '') {
        $cards .= '<div id="astronomy-' . $module . '">' . $result . '</div>';
    }
}
if ($cards === '') {
    $cards = astronomy_ui_info($t['no_modules']);
}
$html = astronomy_ui_template('overview', array('cards' => $cards, 'title' => astronomy_ui_h($t['astronomy']),
    'language' => astronomy_ui_language()));
echo COM_createHTMLDocument(astronomy_ui_charset($html), array(
    'pagetitle' => astronomy_ui_charset($t['astronomy']), 'what' => 'none'
));
