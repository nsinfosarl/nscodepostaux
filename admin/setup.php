<?php
/* Copyright (C) 2004-2017 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2026      Nicolas Silobre      <contact@ns-info.fr>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    nscodepostaux/admin/setup.php
 * \ingroup nscodepostaux
 * \brief   Réglages du module : saisie automatique et présentation des villes
 */

$res = 0;
foreach (array('../../main.inc.php', '../../../main.inc.php') as $file) {
	if (!$res && file_exists($file)) {
		$res = @include $file;
	}
}
if (!$res) {
	die('Include of main fails');
}
/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */

// Bibliothèques
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formother.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
dol_include_once('/nscodepostaux/lib/nscodepostaux.lib.php');
dol_include_once('/nscodepostaux/class/nscodepostauxservice.class.php');
dol_include_once('/nscodepostaux/framework/lib/nscodepostauxfw.lib.php');

// Traductions
$langs->loadLangs(array("admin", "nscodepostauxfw@nscodepostaux", "nscodepostaux@nscodepostaux"));

// Accès
if (!$user->admin) accessforbidden();

// Paramètres
$action = GETPOST('action', 'alpha');
$backtopage = GETPOST('backtopage', 'alpha');
$var = GETPOST('var', 'alpha');
$vartxt = GETPOST('vartxt', 'alpha');
$value = GETPOST($var, 'alpha');
$valuetxt = GETPOST($vartxt, 'alpha');
$varcolor = GETPOST('varcolor', 'alpha');
$varround = GETPOST('varround', 'alpha');
$value = GETPOST('value', 'alpha');
$varlist = GETPOST('varlst', 'aZ09');	// Types listsel, seltags et multilistsel de nscodepostauxfw_nsinfoSetup()


$lists = array();
foreach (NsCodePostauxFormat::choices() as $name => $choices) {
	$lists[$name] = array('type' => 'selliststring', 'arrayval' => array_map(array($langs, 'transnoentitiesnoconv'), $choices), 'css' => 'minwidth200', 'default' => (string) key($choices), 'Tooltip' => 1);
}
// Réglages de chaque sous-onglet
$settings = array(
	'entry' => array(
		'MAIN_USE_ZIPTOWN_DICTIONNARY' => array('type' => 'bool', 'default' => 1, 'Tooltip' => 1),
		'NSCODEPOSTAUX_RECORDS' => array('type' => 'bool', 'default' => 1, 'Tooltip' => 1),
	),
	'format' => array(
		'NSCODEPOSTAUX_CASE' => $lists['CASE'],
		'NSCODEPOSTAUX_SEPARATOR' => $lists['SEPARATOR'],
		'NSCODEPOSTAUX_APOSTROPHE' => $lists['APOSTROPHE'],
		'NSCODEPOSTAUX_SAINT' => $lists['SAINT'],
		'NSCODEPOSTAUX_NOACCENT' => array('type' => 'bool', 'default' => 0, 'Tooltip' => 1),
	),
);
$arrayofparameters = $settings['entry'] + $settings['format'];

$error = 0;
$setupnotempty = 0;
$defaultvalue = isset($arrayofparameters[$var]['default']) ? $arrayofparameters[$var]['default'] : '';

/*
 * Actions
 */

include DOL_DOCUMENT_ROOT.'/core/actions_setmoduleoptions.inc.php';

nscodepostauxfw_nsinfoAction($action, $var, $value, $vartxt, $varround, $valuetxt, $defaultvalue, $varcolor, $varlist, '', '', $arrayofparameters);


/*
 * Affichage
 */
$formother = new FormOther($db);
$form = new Form($db);


$page_name = "NscodepostauxSetup";
llxHeader('', $langs->trans($page_name));

// Titre
$linkback = '<a href="'.($backtopage ? $backtopage : DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'.$langs->trans("BackToModuleList").'</a>';

print load_fiche_titre($langs->trans($page_name), $linkback, 'object_nscodepostaux@nscodepostaux');

// Onglets
$head = nscodepostauxAdminPrepareHead();
print dol_get_fiche_head($head, 'settings', $langs->trans("Settings"), -1, "nscodepostaux@nscodepostaux");

print nscodepostauxfw_nsinfoDefaultsNotice($arrayofparameters);
$sections = array('entry' => array('CpSetupEntry', 'keyboard', '#3879B2'), 'format' => array('CpSetupFormat', 'font', '#5A2D82'));
$tabs = array();
foreach ($sections as $key => $section) {
	$tabs[] = array('#'.$key, nscodepostauxfw_nsinfoFaIcon($section[1], $section[2], 'solid', 'paddingright pictofixedwidth').$langs->trans($section[0]), $key);
}
nscodepostauxfw_nsinfoVerticalTabsStart($tabs, 'entry');
foreach ($settings as $key => $list) {
	print '<div class="nscp-section" id="nscp-section-'.$key.'">';
	nscodepostauxfw_nsinfoSetup(array('TABDEB' => array('type' => 'tabdeb')) + $list + array('TABFIN' => array('type' => 'tabfin')));
	print '</div>';
}
// Aperçu avec les réglages en cours
print '<div class="nscp-section" data-with="format">'.load_fiche_titre($langs->trans('CpPreview'), '', '');
print '<div id="nscp-preview"><ul>';
foreach (array("SAINT-REMY-EN-L'EAU", "L'Haÿ-les-Roses", 'Le Kremlin-Bicêtre', 'St Louis', 'Sainte-Marie-aux-Mines') as $town) {
	print '<li><span class="opacitymedium">'.dol_escape_htmltag($town).'</span> → <strong>'.dol_escape_htmltag(NsCodePostauxFormat::town($town)).'</strong></li>';
}
print '</ul></div></div>';
nscodepostauxfw_nsinfoVerticalTabsEnd();
// Après chaque réglage enregistré : l'aperçu se relit et le dictionnaire prend la nouvelle présentation
print '<div class="nscp-section" data-with="format"><p id="nscp-apply" class="opacitymedium" role="status" data-url="'.dol_buildpath('/nscodepostaux/ajax/update.php', 1).'" data-token="'.currentToken().'" data-working="'.dol_escape_htmltag($langs->transnoentitiesnoconv('CpReformatting')).'" data-error="'.dol_escape_htmltag($langs->transnoentitiesnoconv('CpErrorAnswer')).'"></p></div>';
print '<script'.(function_exists('getNonce') ? ' nonce="'.getNonce().'"' : '').'>
jQuery(function ($) {
	var zone = $("#nscp-apply"), running = false, again = false, last = "";
	function apply() {
		if (running) { again = true; return; }
		running = true;
		zone.text(zone.data("working"));
		$.ajax({url: zone.data("url"), method: "POST", dataType: "json", global: false, data: {token: zone.attr("data-token"), format: 1}}).done(function (answer) {
			// Rien de plus à changer : le dernier résultat reste affiché
			zone.text(answer.message ? (answer.ok ? "✔ " : "✖ ") + answer.message : last);
			last = zone.text();
		}).fail(function () {
			zone.text("✖ " + zone.data("error"));
		}).always(function () {
			running = false;
			if (again) { again = false; apply(); }
		});
	}
	$(document).ajaxComplete(function (event, xhr, settings) {
		if (String(settings.url).indexOf("nscppreview") < 0) {
			$("#nscp-preview").load("'.dol_escape_js($_SERVER['PHP_SELF']).'?nscppreview=1 #nscp-preview > ul");
			apply();
		}
	});
	'.(getDolGlobalString('NSCODEPOSTAUX_APPLIED') !== NsCodePostauxService::formatSignature() ? 'apply();' : '').'
});
</script>';
// Le dernier sous-onglet ouvert est retenu
print '<script'.(function_exists('getNonce') ? ' nonce="'.getNonce().'"' : '').'>
jQuery(function ($) {
	var links = $(".nsinfo-vtabs-nav a"), key = "nscodepostaux_section";
	function show(name) {
		if (!document.getElementById("nscp-section-" + name)) { name = "entry"; }
		links.removeClass("active").filter("[href=\"#" + name + "\"]").addClass("active");
		$(".nscp-section").hide().filter("#nscp-section-" + name + ", [data-with=" + name + "]").show();
		try { window.localStorage.setItem(key, name); } catch (e) {}
	}
	var start = "";
	try { start = window.localStorage.getItem(key) || ""; } catch (e) {}
	links.on("click", function (event) { event.preventDefault(); show($(this).attr("href").substring(1)); });
	show(start);
});
</script>';

// Fin de page
print dol_get_fiche_end();

llxFooter();
$db->close();
