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
 * \file        nscodepostauxindex.php
 * \ingroup     nscodepostaux
 * \brief       Codes postaux : pays du dictionnaire, mise à jour, essai de la saisie automatique
 */

$res = 0;
foreach (array('../main.inc.php', '../../main.inc.php', '../../../main.inc.php') as $file) {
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
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formcompany.class.php';
dol_include_once('/nscodepostaux/lib/nscodepostaux.lib.php');
dol_include_once('/nscodepostaux/class/nscodepostauxservice.class.php');

$langs->loadLangs(array('admin', 'dict', 'companies', 'nscodepostaux@nscodepostaux'));
if (!isModEnabled('nscodepostaux') || $user->socid > 0 || !$user->hasRight('nscodepostaux', 'ziptown', 'write')) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');
$country = GETPOST('country', 'aZ09');
$service = new NsCodePostauxService($db);
$self = $_SERVER['PHP_SELF'];

/*
 * Actions
 */
if (in_array($action, array('file', 'confirm_remove'))) {
	if (GETPOST('token', 'alpha') === '' || GETPOST('token', 'alpha') !== currentToken()) {
		accessforbidden('Bad token');
	}
	if ($action == 'confirm_remove' && GETPOST('confirm', 'alpha') == 'yes') {
		$count = $service->remove($country);
		setEventMessages($count >= 0 ? $langs->trans('CpRemoved', $count) : $service->error, null, $count >= 0 ? 'mesgs' : 'errors');
	} elseif ($action == 'file') {
		$files = isset($_FILES['cpfile']['tmp_name']) ? (array) $_FILES['cpfile']['tmp_name'] : array();
		foreach ($files as $i => $path) {
			$name = (string) $_FILES['cpfile']['name'][$i];
			$content = is_uploaded_file($path) ? (string) file_get_contents($path) : '';
			$log = $service->load($name, $content, $user);
			setEventMessages(dol_escape_htmltag($log ? $langs->transnoentitiesnoconv('Country'.$log->country_code).' : '.$langs->transnoentitiesnoconv('CpResult', $log->nb_added, $log->nb_updated, $log->nb_disabled) : $service->error), null, $log ? 'mesgs' : 'errors');
		}
	}
	header('Location: '.$self);
	exit;
}

/*
 * Affichage
 */
$form = new Form($db);
$formcompany = new FormCompany($db);
llxHeader('', $langs->trans('NscodepostauxArea'), '', '', 0, 0, array('/nscodepostaux/js/update.js'), '', '', 'mod-nscodepostaux page-index');
$setup = $user->admin ? '<a class="button" href="'.dol_buildpath('/nscodepostaux/admin/setup.php', 1).'">'.$langs->trans('Settings').'</a>' : '';
print load_fiche_titre($langs->trans('NscodepostauxArea'), $setup, 'fa-map-marked-alt_fas_#3879B2');
if ($action == 'remove' && in_array($country, NsCodePostauxService::COUNTRIES, true)) {
	print $form->formconfirm($self.'?country='.$country, $langs->trans('CpRemove'), $langs->trans('CpRemoveAsk', $langs->transnoentitiesnoconv('Country'.$country)), 'confirm_remove', '', 0, 1);
}
if (!getDolGlobalInt('MAIN_USE_ZIPTOWN_DICTIONNARY') && getDolGlobalInt('NSCODEPOSTAUX_INIT')) {
	print '<div class="warning">'.$langs->trans('CpNotUsed').'</div>';
}
print '<p class="opacitymedium">'.$langs->trans('CpIntro').'</p>';

print '<div id="nscp-countries" class="div-table-responsive" data-url="'.dol_buildpath('/nscodepostaux/ajax/update.php', 1).'" data-token="'.newToken().'" data-back="'.dol_escape_htmltag($self).'" data-working="'.dol_escape_htmltag($langs->transnoentitiesnoconv('CpWorking')).'" data-error="'.dol_escape_htmltag($langs->transnoentitiesnoconv('CpErrorAnswer')).'">';
print '<table class="noborder centpercent"><tr class="liste_titre"><td class="width25"><input type="checkbox" class="nscp-all" aria-label="'.dol_escape_htmltag($langs->transnoentitiesnoconv('SelectAll')).'"></td><td>'.$langs->trans('Country').'</td><td class="right">'.$langs->trans('CpCount').'</td><td>'.$langs->trans('CpLast').'</td><td></td></tr>';
foreach ($service->countries() as $code => $line) {
	$name = $langs->trans('Country'.$code);
	$last = '';
	if ($line['last']) {
		$last = dol_print_date($db->jdate($line['last']->date_creation), 'dayhour', 'tzuserrel').' <span class="opacitymedium">'.$langs->trans('CpResult', (int) $line['last']->nb_added, (int) $line['last']->nb_updated, (int) $line['last']->nb_disabled).'</span>';
	} elseif ($line['count']) {
		$last = '<span class="opacitymedium">'.$langs->trans('CpAlready').'</span>';
	}
	print '<tr class="oddeven"><td><input type="checkbox" class="nscp-check" id="nscp-'.$code.'" value="'.$code.'"></td><td><label for="nscp-'.$code.'">'.picto_from_langcode($code, 'class="marginrightonly"').$name.'</label>'.($line['active'] ? '' : ' <span class="opacitymedium">'.$langs->trans('CpCountryOff').'</span>').'</td>';
	print '<td class="right">'.($line['count'] ? price($line['count'], 0, $langs, 0, 0, 0) : '<span class="opacitymedium">0</span>').'</td><td><span id="nscp-state-'.$code.'">'.$last.'</span></td>';
	print '<td class="right">'.($line['count'] ? '<a href="'.$self.'?action=remove&country='.$code.'&token='.newToken().'" title="'.dol_escape_htmltag($langs->transnoentitiesnoconv('CpRemove')).'">'.img_delete($langs->transnoentitiesnoconv('CpRemove')).'</a>' : '').'</td></tr>';
}
print '</table></div>';
print '<div class="center margintoponly"><button type="button" class="button button-save" id="nscp-update" disabled>'.$langs->trans('CpUpdate').'</button></div>';

print load_fiche_titre($langs->trans('CpTry'), '', '');
print '<p class="opacitymedium">'.$langs->trans('CpTryHelp').'</p><p>';
print '<label for="zipcode">'.$langs->trans('Zip').'</label> '.$formcompany->select_ziptown('', 'zipcode', array('town'), 8).' <label for="town">'.$langs->trans('Town').'</label> '.$formcompany->select_ziptown('', 'town', array('zipcode'), 30).'</p>';

print load_fiche_titre($langs->trans('CpFile'), '', '');
print '<p class="opacitymedium">'.$langs->trans('CpFileHelp').'</p>';
print nscodepostauxfw_nsinfoDropZone('cpfile', $self, 'file', array(), $langs->trans('CpFileDrop'), '.zip,.txt,.json');
print '<p class="opacitymedium small">'.$langs->trans('CpLicence').'</p>';

llxFooter();
$db->close();
