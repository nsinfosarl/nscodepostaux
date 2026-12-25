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
 * \file        ajax/update.php
 * \ingroup     nscodepostaux
 * \brief       Met à jour les codes postaux d'un pays, appelé pays par pays depuis la page du module
 */

// Le jeton de la page sert à tous les pays cochés
if (!defined('NOTOKENRENEWAL')) {
	define('NOTOKENRENEWAL', '1');
}
if (!defined('NOREQUIREMENU')) {
	define('NOREQUIREMENU', '1');
}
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
dol_include_once('/nscodepostaux/class/nscodepostauxservice.class.php');

$langs->loadLangs(array('dict', 'nscodepostaux@nscodepostaux'));
if (!isModEnabled('nscodepostaux') || $user->socid > 0 || (!$user->hasRight('nscodepostaux', 'ziptown', 'write') && !$user->admin)) {
	httponly_accessforbidden();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || GETPOST('token', 'alpha') === '' || !in_array(GETPOST('token', 'alpha'), array(currentToken(), newToken()), true)) {
	httponly_accessforbidden();
}
// La session n'est plus nécessaire : la garder ouverte bloquerait les autres pages pendant le téléchargement
session_write_close();

$service = new NsCodePostauxService($db);
if (GETPOSTINT('format')) {
	$count = $service->reformat();
	top_httphead('application/json');
	print json_encode(array('ok' => $count >= 0, 'message' => $count < 0 ? $service->error : ($count ? $langs->transnoentitiesnoconv('CpReformatted', $count) : '')));
	$db->close();
	exit;
}
$log = $service->update(GETPOST('country', 'aZ09'), $user);
top_httphead('application/json');
print json_encode(array('ok' => $log !== null, 'message' => $log ? $langs->transnoentitiesnoconv('CpResult', $log->nb_added, $log->nb_updated, $log->nb_disabled) : $service->error));
$db->close();
