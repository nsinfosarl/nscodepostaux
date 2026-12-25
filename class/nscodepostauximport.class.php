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
 * \file        class/nscodepostauximport.class.php
 * \ingroup     nscodepostaux
 * \brief       Journal des mises à jour du dictionnaire des codes postaux, une ligne par pays et par mise à jour
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';

/**
 * Mise à jour des codes postaux d'un pays
 */
class NsCodePostauxImport extends CommonObject
{
	/** @var string Module */
	public $module = 'nscodepostaux';

	/** @var string Élément */
	public $element = 'nscodepostauximport';

	/** @var string Table, sans préfixe */
	public $table_element = 'nscodepostaux_nscodepostauximport';

	/** @var int Gestion multisociété */
	public $ismultientitymanaged = 1;

	/** @var int Attributs supplémentaires */
	public $isextrafieldmanaged = 0;

	/** @var string Picto */
	public $picto = 'fa-map-marked-alt_fas_#3879B2';

	// BEGIN MODULEBUILDER PROPERTIES
	/**
	 * @var array<string,array<string,mixed>> Champs de la table
	 */
	public $fields = array(
		"rowid" => array("type" => "integer", "label" => "TechnicalID", "enabled" => "1", 'position' => 1, 'notnull' => 1, "visible" => "0", "index" => "1",),
		"entity" => array("type" => "integer", "label" => "Entity", "enabled" => "1", 'position' => 5, 'notnull' => 1, "visible" => "0", "default" => "1", "index" => "1",),
		"country_code" => array("type" => "varchar(2)", "label" => "Country", "enabled" => "1", 'position' => 10, 'notnull' => 1, "visible" => "1", "index" => "1",),
		"source" => array("type" => "varchar(64)", "label" => "CpSource", "enabled" => "1", 'position' => 20, 'notnull' => 1, "visible" => "1",),
		"nb_read" => array("type" => "integer", "label" => "CpRead", "enabled" => "1", 'position' => 30, 'notnull' => 1, "visible" => "1", "default" => "0",),
		"nb_added" => array("type" => "integer", "label" => "CpAdded", "enabled" => "1", 'position' => 40, 'notnull' => 1, "visible" => "1", "default" => "0",),
		"nb_updated" => array("type" => "integer", "label" => "CpUpdated", "enabled" => "1", 'position' => 50, 'notnull' => 1, "visible" => "1", "default" => "0",),
		"nb_disabled" => array("type" => "integer", "label" => "CpDisabled", "enabled" => "1", 'position' => 60, 'notnull' => 1, "visible" => "1", "default" => "0",),
		"date_creation" => array("type" => "datetime", "label" => "DateCreation", "enabled" => "1", 'position' => 500, 'notnull' => 1, "visible" => "2",),
		"tms" => array("type" => "timestamp", "label" => "DateModification", "enabled" => "1", 'position' => 501, 'notnull' => 0, "visible" => "0",),
		"fk_user_creat" => array("type" => "integer:User:user/class/user.class.php", "label" => "UserAuthor", "enabled" => "1", 'position' => 510, 'notnull' => 1, "visible" => "2",),
		"fk_user_modif" => array("type" => "integer:User:user/class/user.class.php", "label" => "UserModif", "enabled" => "1", 'position' => 511, 'notnull' => 0, "visible" => "0",),
	);
	public $rowid;
	public $entity;
	public $country_code;
	public $source;
	public $nb_read;
	public $nb_added;
	public $nb_updated;
	public $nb_disabled;
	public $date_creation;
	public $tms;
	public $fk_user_creat;
	public $fk_user_modif;
	// END MODULEBUILDER PROPERTIES

	/**
	 * Constructeur
	 *
	 * @param	DoliDB	$db		Gestionnaire de base de données
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Enregistre la mise à jour
	 *
	 * @param	User	$user		Utilisateur
	 * @param	int		$notrigger	1 = sans déclencheur
	 * @return	int					Id, <0 si erreur
	 */
	public function create($user, $notrigger = 0)
	{
		return $this->createCommon($user, $notrigger);
	}

	/**
	 * Charge une mise à jour
	 *
	 * @param	int		$id		Id
	 * @return	int				1 si trouvée, 0 sinon, <0 si erreur
	 */
	public function fetch($id)
	{
		return $this->fetchCommon($id);
	}

	/**
	 * Supprime la ligne du journal
	 *
	 * @param	User	$user		Utilisateur
	 * @param	int		$notrigger	1 = sans déclencheur
	 * @return	int					<0 si erreur
	 */
	public function delete($user, $notrigger = 0)
	{
		return $this->deleteCommon($user, $notrigger);
	}
}
