<?php
/* Copyright (C) 2026		Nicolas Silobre					<contact@ns-info.fr>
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
 * \file    nscodepostaux/lib/nscodepostaux.lib.php
 * \ingroup nscodepostaux
 * \brief   Fonctions communes du module Codes postaux
 */

// Framework NSINFO : zone de dépôt, pictos, fonctions de Dolibarr 23 pour les versions plus anciennes
dol_include_once('/nscodepostaux/framework/lib/nscodepostauxfw.lib.php');

/**
 * Onglets des réglages
 *
 * @return array
 */
function nscodepostauxAdminPrepareHead()
{
	global $db, $langs, $conf;

	$langs->loadLangs(array("admin", "nscodepostauxfw@nscodepostaux", "nscodepostaux@nscodepostaux"));

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/nscodepostaux/admin/setup.php", 1);
	$head[$h][1] = nscodepostauxfw_nsinfoFaIcon('cogs', '#5A2D82', 'solid', 'paddingright pictofixedwidth valignmiddle') . $langs->trans("Settings");
	$head[$h][2] = 'settings';
	$h++;

	$head[$h][0] = dol_buildpath("/nscodepostaux/framework/admin/config_module.php?namemodule=nscodepostaux", 1);
	$head[$h][1] = nscodepostauxfw_nsinfoFaIcon('save', '#2E9E5B', 'solid', 'paddingright pictofixedwidth valignmiddle') . $langs->trans("NsinfoCfgTab");
	$head[$h][2] = 'configmodule';
	$h++;

	$head[$h][0] = dol_buildpath("/nscodepostaux/framework/admin/changelog_module.php?namemodule=nscodepostaux", 1);
	$head[$h][1] = nscodepostauxfw_nsinfoFaIcon('code-branch', '#3879B2', 'solid', 'paddingright pictofixedwidth valignmiddle') . $langs->trans("NSINFOChangeLog");
	$head[$h][2] = 'changelog';
	$h++;


	$head[$h][0] = dol_buildpath("/nscodepostaux/framework/admin/about_module.php?namemodule=nscodepostaux", 1);
	$head[$h][1] = nscodepostauxfw_nsinfoFaIcon('readme', '#14182B', 'brands', 'paddingright pictofixedwidth valignmiddle') . $langs->trans("About");
	$head[$h][2] = 'about';
	$h++;

	complete_head_from_modules($conf, $langs, null, $head, $h, 'nscodepostaux');

	return $head;
}
