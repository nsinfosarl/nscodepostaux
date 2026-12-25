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
 * \file        core/triggers/interface_99_modNscodepostaux_NscodepostauxTriggers.class.php
 * \ingroup     nscodepostaux
 * \brief       Met en forme la ville des fiches enregistrées : tiers, contacts, adhérents et utilisateurs
 */

require_once DOL_DOCUMENT_ROOT.'/core/triggers/dolibarrtriggers.class.php';

/**
 * Déclencheurs du module Codes postaux
 */
class InterfaceNscodepostauxTriggers extends DolibarrTriggers
{
	/**
	 * Constructeur
	 *
	 * @param	DoliDB	$db		Gestionnaire de base de données
	 */
	public function __construct($db)
	{
		parent::__construct($db);
		$this->family = 'NS INFO';
		$this->description = 'Met en forme la ville des tiers, contacts, adhérents et utilisateurs enregistrés';
		$this->version = self::VERSIONS['prod'];
		$this->picto = 'nscodepostaux@nscodepostaux';
	}

	/**
	 * Traite un évènement
	 *
	 * @param	string			$action		Code de l'évènement
	 * @param	CommonObject	$object		Objet
	 * @param	User			$user		Utilisateur
	 * @param	Translate		$langs		Traductions
	 * @param	Conf			$conf		Configuration
	 * @return	int							<0 si erreur, 0 si rien à faire, 1 si traité
	 */
	public function runTrigger($action, $object, User $user, Translate $langs, Conf $conf)
	{
		// Évènement => table et colonne du pays
		$targets = array('COMPANY' => array('societe', 'fk_pays'), 'CONTACT' => array('socpeople', 'fk_pays'), 'MEMBER' => array('adherent', 'country'), 'USER' => array('user', 'fk_country'));
		if (!isModEnabled('nscodepostaux') || !getDolGlobalInt('NSCODEPOSTAUX_RECORDS') || !preg_match('/^(COMPANY|CONTACT|MEMBER|USER)_(CREATE|MODIFY)$/', $action, $reg) || empty($object->id)) {
			return 0;
		}
		list($table, $country) = $targets[$reg[1]];
		$resql = $this->db->query("SELECT zip, town, ".$country." as country_id FROM ".$this->db->prefix().$table." WHERE rowid = ".((int) $object->id));
		$obj = $resql ? $this->db->fetch_object($resql) : null;
		if (!$obj || trim((string) $obj->town) === '') {
			return 0;
		}
		dol_include_once('/nscodepostaux/class/nscodepostauxservice.class.php');
		$service = new NsCodePostauxService($this->db);
		$town = $service->townFor((string) $obj->zip, (string) $obj->town, (int) $obj->country_id);
		if ($town === '' || $town === (string) $obj->town) {
			return 0;
		}
		if (!$this->db->query("UPDATE ".$this->db->prefix().$table." SET town = '".$this->db->escape($town)."' WHERE rowid = ".((int) $object->id))) {
			$this->errors[] = $this->db->lasterror();
			return -1;
		}
		$object->town = $town;

		return 1;
	}
}
