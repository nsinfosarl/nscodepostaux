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
 * \brief       Met en forme la ville des fiches enregistrées : tiers, contacts, adhérents, utilisateurs, entrepôts, dons, ressources et comptes bancaires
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
		$this->description = 'Met en forme la ville des tiers, contacts, adhérents, utilisateurs, entrepôts, dons, ressources et comptes bancaires enregistrés';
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
		// Évènement => table, colonnes du code postal, de la ville et du pays
		$targets = array(
			'COMPANY' => array('societe', 'zip', 'town', 'fk_pays'), 'CONTACT' => array('socpeople', 'zip', 'town', 'fk_pays'), 'MEMBER' => array('adherent', 'zip', 'town', 'country'), 'USER' => array('user', 'zip', 'town', 'fk_country'),
			'WAREHOUSE' => array('entrepot', 'zip', 'town', 'fk_pays'), 'DON' => array('don', 'zip', 'town', 'fk_country'), 'RESOURCE' => array('resource', 'zip', 'town', 'fk_country'), 'BANKACCOUNT' => array('bank_account', 'owner_zip', 'owner_town', 'owner_country_id'),
		);
		if (!isModEnabled('nscodepostaux') || !getDolGlobalInt('NSCODEPOSTAUX_RECORDS') || !preg_match('/^([A-Z]+)_(CREATE|MODIFY)$/', $action, $reg) || !isset($targets[$reg[1]]) || empty($object->id)) {
			return 0;
		}
		list($table, $zip, $column, $country) = $targets[$reg[1]];
		$resql = $this->db->query("SELECT ".$zip." as zip, ".$column." as town, ".$country." as country_id FROM ".$this->db->prefix().$table." WHERE rowid = ".((int) $object->id));
		$obj = $resql ? $this->db->fetch_object($resql) : null;
		if (!$obj || trim((string) $obj->town) === '') {
			return 0;
		}
		dol_include_once('/nscodepostaux/class/nscodepostauxservice.class.php');
		$service = new NsCodePostauxService($this->db);
		$town = $service->townFor((string) $obj->zip, (string) $obj->town, (int) $obj->country_id);
		// Colonne de 50 caractères dans la plupart des tables : une ville trop longue une fois mise en forme reste comme saisie
		if ($town === '' || $town === (string) $obj->town || dol_strlen($town) > 50) {
			return 0;
		}
		if (!$this->db->query("UPDATE ".$this->db->prefix().$table." SET ".$column." = '".$this->db->escape($town)."' WHERE rowid = ".((int) $object->id))) {
			$this->errors[] = $this->db->lasterror();
			return -1;
		}
		$object->$column = $town;

		return 1;
	}
}
