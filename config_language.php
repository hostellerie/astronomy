<?php
/**
 * Astronomy 0.3.0 | Labels and context help for Geeklog Configuration.
 * SPDX-License-Identifier: GPL-2.0-only
 * @package Astronomy
 */
global $LANG_configsections, $LANG_confignames, $LANG_configsubgroups, $LANG_tab, $LANG_fs, $LANG_configselects;
$astroFr = astronomy_native_french();
$astroConfigTitle = astronomy_native_label($astroFr ? 'Configuration Astronomy' : 'Astronomy Configuration');
$LANG_configsections['astronomy'] = array('label' => 'Astronomy', 'title' => $astroConfigTitle);
$LANG_configsubgroups['astronomy'] = array('sg_main' => $astroConfigTitle);
$LANG_tab['astronomy'] = array('tab_main' => $astroConfigTitle);
$LANG_fs['astronomy'] = array('fs_main' => astronomy_native_label($astroFr
    ? 'Blocs, lieu de référence et apparence' : 'Blocks, reference location and appearance'));
$LANG_confignames['astronomy'] = array_map('astronomy_native_label', $astroFr ? array(
    'moon_enabled' => 'Afficher la Lune aujourd’hui',
    'sun_enabled' => 'Afficher le Soleil aujourd’hui',
    'calendar_enabled' => 'Afficher le calendrier lunaire',
    'seasons_enabled' => 'Afficher les saisons',
    'block_side' => 'Colonne des blocs natifs',
    'timezone' => 'Fuseau horaire (vide : réglage du site)',
    'latitude' => 'Latitude en degrés décimaux',
    'longitude' => 'Longitude en degrés décimaux',
    'hemisphere' => 'Hémisphère de référence',
    'size' => 'Taille du disque lunaire',
    'spacing' => 'Espacement des blocs',
    'palette' => 'Palette de couleurs',
    'detail' => 'Quantité de détails',
) : array(
    'moon_enabled' => 'Show Moon Today', 'sun_enabled' => 'Show Sun Today',
    'calendar_enabled' => 'Show Lunar Calendar', 'seasons_enabled' => 'Show Seasons',
    'block_side' => 'Native block column', 'timezone' => 'Time zone (empty: site setting)',
    'latitude' => 'Latitude in decimal degrees', 'longitude' => 'Longitude in decimal degrees',
    'hemisphere' => 'Reference hemisphere', 'size' => 'Moon graphic size',
    'spacing' => 'Block spacing', 'palette' => 'Color palette', 'detail' => 'Amount of detail',
));
$astroChoiceLabels = $astroFr ? array(
    array('Non', 'Oui'), array('Automatique', 'Nord', 'Sud'), array('Petit', 'Moyen', 'Grand'),
    array('Compact', 'Normal', 'Aéré'), array('Nuit', 'Claire', 'Crépuscule'),
    array('Gauche', 'Droite'), array('Compact', 'Détaillé'),
) : array(
    array('No', 'Yes'), array('Automatic', 'North', 'South'), array('Small', 'Medium', 'Large'),
    array('Compact', 'Normal', 'Roomy'), array('Night', 'Light', 'Dusk'),
    array('Left', 'Right'), array('Compact', 'Detailed'),
);
$astroChoices = array(array(0, 1)) + astronomy_config_choices();
$LANG_configselects['astronomy'] = array();
foreach ($astroChoiceLabels as $astroId => $astroLabels) {
    $LANG_configselects['astronomy'][$astroId] =
        array_combine(array_map('astronomy_native_label', $astroLabels), $astroChoices[$astroId]);
}
unset($astroFr, $astroConfigTitle, $astroChoiceLabels, $astroChoices, $astroId, $astroLabels);

/**
 * @param string $key Native option identifier.
 * @return string Localized help or blank.
 */
function plugin_getconfigtooltip_astronomy($key)
{
    $text = astronomy_native_french() ? array(
        'moon_enabled' => 'Affiche la phase, l’illumination et les prochaines lunaisons. Aucune coordonnée requise.',
        'sun_enabled' => 'Affiche le lever et le coucher lorsque les deux coordonnées sont renseignées.',
        'calendar_enabled' => 'Affiche les principales phases dans le mois local en cours.',
        'seasons_enabled' => 'Affiche les prochains équinoxes et solstices dans le fuseau choisi.',
        'block_side' => 'S’applique aux quatre blocs natifs. Le thème doit afficher la colonne choisie.',
        'timezone' => 'Exemple : Europe/Paris ou Asia/Bangkok. Laissez vide pour reprendre le fuseau du site.',
        'latitude' => 'Entre −90 et 90. Utilisez un point décimal. Les valeurs au sud sont négatives.',
        'longitude' => 'Entre −180 et 180. Utilisez un point décimal. Les valeurs à l’ouest sont négatives.',
        'hemisphere' => 'Automatique se base sur la latitude. Sans latitude, le Nord est utilisé.',
        'size' => 'Change le diamètre du disque lunaire, sans dépasser la largeur disponible.',
        'spacing' => 'Ajuste les espaces autour et entre les informations.',
        'palette' => 'Choisissez une palette conçue pour les blocs Astronomy.',
        'detail' => 'La vue compacte masque les informations secondaires.',
    ) : array(
        'moon_enabled' => 'Show the phase, illumination and upcoming lunations. No coordinates needed.',
        'sun_enabled' => 'Show sunrise and sunset when both coordinates are configured.',
        'calendar_enabled' => 'Show major phase events in the current local month.',
        'seasons_enabled' => 'Show upcoming equinoxes and solstices in the selected time zone.',
        'block_side' => 'Applies to the four native blocks. The selected theme must show that column.',
        'timezone' => 'Examples: Europe/Paris or Asia/Bangkok. Leave empty to inherit the site time zone.',
        'latitude' => 'From -90 to 90. Use a decimal point and negative values south of the equator.',
        'longitude' => 'From -180 to 180. Use a decimal point and negative values west of Greenwich.',
        'hemisphere' => 'Automatic uses latitude. Without it, the northern convention is used.',
        'size' => 'Adjust the maximum Moon graphic diameter.',
        'spacing' => 'Adjust the padding and spacing between items.',
        'palette' => 'Select a preset color palette for Astronomy.',
        'detail' => 'Compact mode hides secondary information.',
    );
    return isset($text[$key]) ? astronomy_native_label($text[$key]) : '';
}

/** @return array Current block titles, shared with the public language resources. */
function astronomy_native_titles()
{
    $file = astronomy_native_french() ? 'fr.php' : 'en.php';
    $strings = require __DIR__ . '/language/' . $file;
    return array_intersect_key($strings, array('moon' => true, 'sun' => true, 'calendar' => true, 'seasons' => true));
}
