<?php
/* Copyright (C) 2004-2018  Laurent Destailleur     <eldy@users.sourceforge.net>
 * Copyright (C) 2018-2019  Nicolas ZABOURI         <info@inovea-conseil.com>
 * Copyright (C) 2019-2024  Frédéric France         <frederic.france@free.fr>
 * Copyright (C) 2026       Nicolas Silobre         <contact@ns-info.fr>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 *  \defgroup   nscodepostaux     Module Codes postaux
 *  \brief      Descripteur du module Codes postaux
 *
 *  \file       htdocs/nscodepostaux/core/modules/modNscodepostaux.class.php
 *  \ingroup    nscodepostaux
 *  \brief      Description et activation du module Codes postaux
 */
include_once DOL_DOCUMENT_ROOT . '/core/modules/DolibarrModules.class.php';

/**
 *  Classe de description et d'activation du module Codes postaux
 */
class modNscodepostaux extends DolibarrModules
{
	/**
	 * Constructeur : noms, constantes, répertoires, droits, menus
	 *
	 * @param DoliDB $db Gestionnaire de base de données
	 */
	public function __construct($db)
	{
		global $langs, $conf;
		$this->db = $db;
		$this->numero = 136531;
		$this->rights_class = 'nscodepostaux';
		$this->family = "NS INFO";
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = "NscodepostauxDescription";
		$this->descriptionlong = "NscodepostauxDescription";

		// Auteur
		$this->editor_name = 'NS INFO';
		$this->editor_url = 'https://www.ns-info.fr';

		$this->version = trim(file_get_contents(__DIR__.'/../../VERSION'));
		$this->const_name = 'MAIN_MODULE_' . strtoupper($this->name);
		$this->picto = 'nscodepostaux@nscodepostaux';

		// Fonctions prises en charge par le module
		$this->module_parts = array(
			'triggers' => 1,
			'css' => array('/nscodepostaux/css/nscodepostaux.css.php', '/nscodepostaux/framework/css/nsinfo.css.php', '/nscodepostaux/framework/css/nsfa.css.php'),
			/* BEGIN MODULEBUILDER HOOKSCONTEXTS */
			'hooks' => array(),
			/* END MODULEBUILDER HOOKSCONTEXTS */
		);
		$this->dirs = array("/nscodepostaux/temp");
		$this->config_page_url = array("setup.php@nscodepostaux");
		$this->hidden = false;
		$this->depends = array();	// Le framework NSINFO est intégré dans framework/
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array("nscodepostaux@nscodepostaux");

		// Prérequis
		$this->phpmin = array(7, 4); // Version minimale de PHP
		$this->need_dolibarr_version = array(20, 0); // Version minimale de Dolibarr
		$this->need_javascript_ajax = 0;

		// Messages à l'activation
		$this->warnings_activation = array();
		$this->warnings_activation_ext = array();

		$this->const = array(
			array('NSCODEPOSTAUX_RECORDS', 'chaine', '1', 'Présentation appliquée aux fiches enregistrées', 0, 'current', 0),
		);

		if (!isModEnabled("nscodepostaux")) {
			$conf->nscodepostaux = new stdClass();
			$conf->nscodepostaux->enabled = 0;
		}

		// Garder les balises MODULEBUILDER : ModuleBuilder s'en sert pour ajouter objets, droits, menus...
		/* BEGIN MODULEBUILDER TABS */
		$this->tabs = array();
		/* END MODULEBUILDER TABS */

		/* BEGIN MODULEBUILDER DICTIONARIES */
		$this->dictionaries = array();
		/* END MODULEBUILDER DICTIONARIES */

		/* BEGIN MODULEBUILDER WIDGETS */
		$this->boxes = array();
		/* END MODULEBUILDER WIDGETS */

		/* BEGIN MODULEBUILDER CRON */
		$this->cronjobs = array();
		/* END MODULEBUILDER CRON */

		// Droits du module
		$this->rights = array();
		$r = 0;
		/* BEGIN MODULEBUILDER PERMISSIONS */
		$this->rights[$r][0] = $this->numero.'01';
		$this->rights[$r][1] = 'Mettre à jour les codes postaux';
		$this->rights[$r][4] = 'ziptown';
		$this->rights[$r][5] = 'write';
		$r++;
		/* END MODULEBUILDER PERMISSIONS */

		// Menus du module
		$this->menu = array();
		$r = 0;
		/* BEGIN MODULEBUILDER TOPMENU */
		/* END MODULEBUILDER TOPMENU */

		/* BEGIN MODULEBUILDER LEFTMENU NSCODEPOSTAUXIMPORT */
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=tools',
			'type' => 'left',
			'titre' => 'NscodepostauxArea',
			'prefix' => img_picto('', 'fa-map-marked-alt_fas_#3879B2', 'class="pictofixedwidth valignmiddle"'),
			'mainmenu' => 'tools',
			'leftmenu' => 'nscodepostaux',
			'url' => '/nscodepostaux/nscodepostauxindex.php?mainmenu=tools&leftmenu=nscodepostaux',
			'langs' => 'nscodepostaux@nscodepostaux',
			'position' => 1200,
			'enabled' => 'isModEnabled("nscodepostaux")',
			'perms' => '$user->hasRight("nscodepostaux", "ziptown", "write")',
			'target' => '',
			'user' => 0,
			'object' => 'NsCodePostauxImport'
		);
		/* END MODULEBUILDER LEFTMENU NSCODEPOSTAUXIMPORT */

		// Profils d'export
		$r = 0;
		/* BEGIN MODULEBUILDER EXPORT MYOBJECT */
		/* END MODULEBUILDER EXPORT MYOBJECT */

		// Profils d'import
		$r = 0;
		/* BEGIN MODULEBUILDER IMPORT MYOBJECT */
		/* END MODULEBUILDER IMPORT MYOBJECT */
	}

	/**
	 *  Activation du module : tables, constantes, droits et menus
	 *
	 * @param string $options Options
	 * @return     int                1 si réussi, 0 si erreur
	 */
	public function init($options = '')
	{
		$result = $this->_load_tables('/nscodepostaux/sql/');
		if ($result < 0) {
			return -1;
		}

		// Droits
		$this->remove($options);

		$sql = array();

		return $this->_init($sql, $options);
	}

	/**
	 *  Désactivation du module : retire constantes, droits et menus. Les codes postaux restent dans Dolibarr
	 *
	 * @param string $options Options
	 * @return     int                 1 si réussi, 0 si erreur
	 */
	public function remove($options = '')
	{
		$sql = array();
		return $this->_remove($sql, $options);
	}
}
