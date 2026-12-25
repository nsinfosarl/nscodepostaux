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
 * \file        class/nscodepostauxservice.class.php
 * \ingroup     nscodepostaux
 * \brief       Remplit, complète et met à jour le dictionnaire des codes postaux de Dolibarr
 */

require_once DOL_DOCUMENT_ROOT.'/core/lib/geturl.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
dol_include_once('/nscodepostaux/class/nscodepostauxformat.class.php');
dol_include_once('/nscodepostaux/class/nscodepostauximport.class.php');

/**
 * Service des codes postaux
 */
class NsCodePostauxService
{
	/** Pays proposés : zone euro, micro-États qui utilisent l'euro et Suisse. GeoNames ne publie pas les codes postaux de la Grèce. */
	const COUNTRIES = array('FR', 'AD', 'AT', 'BE', 'BG', 'CH', 'CY', 'DE', 'EE', 'ES', 'FI', 'HR', 'IE', 'IT', 'LT', 'LU', 'LV', 'MC', 'MT', 'NL', 'PT', 'SI', 'SK', 'SM', 'VA');

	/** Source de la France : communes et codes postaux, Licence Ouverte */
	const URL_FRANCE = 'https://geo.api.gouv.fr/communes?fields=nom,code,codesPostaux&format=json';

	/** Source des autres pays, licence CC BY 4.0 */
	const URL_GEONAMES = 'https://download.geonames.org/export/zip/%s.zip';

	/** @var DoliDB Gestionnaire de base de données */
	public $db;

	/** @var string Message d'erreur */
	public $error = '';

	/** @var string Table du dictionnaire */
	private $table;

	/**
	 * Constructeur
	 *
	 * @param	DoliDB	$db		Gestionnaire de base de données
	 */
	public function __construct($db)
	{
		$this->db = $db;
		$this->table = $db->prefix().'c_ziptown';
	}

	/**
	 * Garde une erreur
	 *
	 * @param	string	$key	Clé de traduction
	 * @param	string	$param	Paramètre
	 * @return	null
	 */
	private function fail($key, $param = '')
	{
		global $langs;

		$this->error = $langs->transnoentitiesnoconv($key, $param);

		return null;
	}

	/**
	 * Pays proposés, avec ce que contient le dictionnaire
	 *
	 * @return	array<string,array<string,mixed>>	Code => id, active, count, last
	 */
	public function countries()
	{
		$list = array();
		$codes = "'".implode("','", self::COUNTRIES)."'";
		$resql = $this->db->query("SELECT c.rowid, c.code, c.active, COUNT(z.rowid) as nb FROM ".$this->db->prefix()."c_country as c LEFT JOIN ".$this->table." as z ON z.fk_pays = c.rowid AND z.active = 1 WHERE c.code IN (".$codes.") GROUP BY c.rowid, c.code, c.active");
		$found = array();
		while ($resql && ($obj = $this->db->fetch_object($resql))) {
			$found[$obj->code] = array('id' => (int) $obj->rowid, 'active' => (int) $obj->active, 'count' => (int) $obj->nb, 'last' => null);
		}
		$resql = $this->db->query("SELECT t.country_code, t.date_creation, t.nb_added, t.nb_updated, t.nb_disabled FROM ".$this->db->prefix()."nscodepostaux_nscodepostauximport as t WHERE t.rowid IN (SELECT MAX(rowid) FROM ".$this->db->prefix()."nscodepostaux_nscodepostauximport GROUP BY country_code)");
		while ($resql && ($obj = $this->db->fetch_object($resql))) {
			if (isset($found[$obj->country_code])) {
				$found[$obj->country_code]['last'] = $obj;
			}
		}
		foreach (self::COUNTRIES as $code) {
			if (isset($found[$code])) {
				$list[$code] = $found[$code];
			}
		}

		return $list;
	}

	/**
	 * Id d'un pays proposé
	 *
	 * @param	string	$code	Code du pays
	 * @return	int				0 si inconnu
	 */
	private function countryId($code)
	{
		if (!in_array($code, self::COUNTRIES, true)) {
			return 0;
		}
		$resql = $this->db->query("SELECT rowid FROM ".$this->db->prefix()."c_country WHERE code = '".$this->db->escape($code)."'");
		$obj = $resql ? $this->db->fetch_object($resql) : null;

		return $obj ? (int) $obj->rowid : 0;
	}

	/**
	 * Télécharge la liste officielle d'un pays, puis complète et met à jour le dictionnaire. Aucune donnée de Dolibarr n'est envoyée.
	 *
	 * @param	string	$code	Code du pays
	 * @param	User	$user	Utilisateur
	 * @return	NsCodePostauxImport|null
	 */
	public function update($code, $user)
	{
		if (!in_array($code, self::COUNTRIES, true)) {
			return $this->fail('CpErrorCountry');
		}
		$url = $code == 'FR' ? self::URL_FRANCE : sprintf(self::URL_GEONAMES, $code);
		$answer = getURLContent($url, 'GET', '', 1, array(), array('https'), 0);
		if ((int) ($answer['http_code'] ?? 0) !== 200 || empty($answer['content'])) {
			return $this->fail('CpErrorDownload', (string) parse_url($url, PHP_URL_HOST));
		}

		return $this->load($code == 'FR' ? 'communes.json' : $code.'.zip', $answer['content'], $user);
	}

	/**
	 * Lit une liste, téléchargée ou déposée, et met le dictionnaire à jour
	 *
	 * @param	string	$name		Nom du fichier : .zip ou .txt de GeoNames, .json de geo.api.gouv.fr
	 * @param	string	$content	Contenu
	 * @param	User	$user		Utilisateur
	 * @return	NsCodePostauxImport|null
	 */
	public function load($name, $content, $user)
	{
		$json = json_decode($content, true, 8);
		if (is_array($json)) {
			$code = 'FR';
			$rows = $this->readFrance($json);
			$source = 'geo.api.gouv.fr';
		} else {
			$text = strncmp($content, "PK\x03\x04", 4) === 0 ? $this->unzip($content) : $content;
			$code = $text !== null && preg_match('/^([A-Z]{2})\t/', $text, $reg) ? $reg[1] : '';
			$rows = $code !== '' ? $this->readGeonames($text, $code) : array();
			$source = 'geonames.org';
		}
		if (!$rows) {
			return $this->fail('CpErrorFile', dol_sanitizeFileName($name));
		}

		return $this->merge($code, $rows, $source, $user);
	}

	/**
	 * Extrait la liste d'une archive de GeoNames
	 *
	 * @param	string	$content	Archive
	 * @return	string|null
	 */
	private function unzip($content)
	{
		$text = null;
		$file = tempnam(sys_get_temp_dir(), 'nscp');
		if ($file && file_put_contents($file, $content) !== false && class_exists('ZipArchive')) {
			$zip = new ZipArchive();
			if ($zip->open($file) === true) {
				for ($i = 0; $i < $zip->numFiles; $i++) {
					$stat = $zip->statIndex($i);
					// Un seul fichier utile, XX.txt ; la taille limite évite une archive piégée
					if ($stat && preg_match('/^[A-Z]{2}\.txt$/', $stat['name']) && $stat['size'] < 80000000) {
						$text = (string) $zip->getFromIndex($i);
						break;
					}
				}
				$zip->close();
			}
		}
		if ($file) {
			dol_delete_file($file, 0, 1, 1);
		}

		return $text;
	}

	/**
	 * Lignes de la France : code postal, ville, code INSEE, département
	 *
	 * @param	array<int,mixed>	$json	Communes
	 * @return	array<int,array<int,mixed>>
	 */
	private function readFrance($json)
	{
		$rows = array();
		foreach ($json as $town) {
			if (!is_array($town) || empty($town['nom']) || empty($town['codesPostaux']) || !is_array($town['codesPostaux']) || !is_string($town['nom'])) {
				continue;
			}
			$insee = isset($town['code']) ? (string) $town['code'] : '';
			$state = strncmp($insee, '97', 2) === 0 ? substr($insee, 0, 3) : substr($insee, 0, 2);
			foreach ($town['codesPostaux'] as $zip) {
				$rows[] = array((string) $zip, $town['nom'], $insee, array(), array($state));
			}
		}

		return $rows;
	}

	/**
	 * Lignes d'un pays de GeoNames
	 *
	 * @param	string	$text	Contenu, colonnes séparées par des tabulations
	 * @param	string	$code	Code du pays attendu
	 * @return	array<int,array<int,mixed>>
	 */
	private function readGeonames($text, $code)
	{
		$rows = array();
		foreach (explode("\n", $text) as $line) {
			$cells = explode("\t", rtrim($line, "\r"));
			if (count($cells) < 9 || $cells[0] !== $code || $cells[1] === '' || $cells[2] === '') {
				continue;
			}
			// Du plus précis au plus large : province, puis région
			$rows[] = array($cells[1], $cells[2], '', array($cells[5], $cells[3], $cells[7]), array($cells[6], $cells[4]));
		}

		return $rows;
	}

	/**
	 * Départements ou provinces d'un pays dans Dolibarr
	 *
	 * @param	int		$countryid	Pays
	 * @return	array<string,array<string,int>>		names et codes => id
	 */
	private function states($countryid)
	{
		$states = array('names' => array(), 'codes' => array());
		$resql = $this->db->query("SELECT d.rowid, d.code_departement, d.nom FROM ".$this->db->prefix()."c_departements as d INNER JOIN ".$this->db->prefix()."c_regions as r ON r.code_region = d.fk_region WHERE d.active = 1 AND r.fk_pays = ".((int) $countryid));
		while ($resql && ($obj = $this->db->fetch_object($resql))) {
			$states['names'][NsCodePostauxFormat::key((string) $obj->nom)] = (int) $obj->rowid;
			$states['codes'][(string) $obj->code_departement] = (int) $obj->rowid;
		}

		return $states;
	}

	/**
	 * Département d'une ligne
	 *
	 * @param	array<int,mixed>					$row		Ligne lue
	 * @param	array<string,array<string,int>>		$states		Départements du pays
	 * @param	bool								$france		Codes numériques sûrs
	 * @return	int											0 si inconnu
	 */
	private function stateOf($row, $states, $france)
	{
		foreach ($row[3] as $name) {
			if ($name !== '' && isset($states['names'][NsCodePostauxFormat::key($name)])) {
				return $states['names'][NsCodePostauxFormat::key($name)];
			}
		}
		foreach ($row[4] as $code) {
			// Un code numérique de GeoNames n'est pas celui de Dolibarr, sauf en France
			if ($code !== '' && ($france || !preg_match('/^\d+$/', $code)) && isset($states['codes'][$code])) {
				return $states['codes'][$code];
			}
		}

		return 0;
	}

	/**
	 * Complète et met à jour le dictionnaire. Les lignes absentes de la source sont gardées telles quelles.
	 *
	 * @param	string						$code		Code du pays
	 * @param	array<int,array<int,mixed>>	$rows		Lignes lues
	 * @param	string						$source		Source
	 * @param	User						$user		Utilisateur
	 * @return	NsCodePostauxImport|null
	 */
	private function merge($code, $rows, $source, $user)
	{
		$countryid = $this->countryId($code);
		if (!$countryid) {
			return $this->fail('CpErrorCountry');
		}
		@set_time_limit(600);
		$states = $this->states($countryid);
		// Lignes en place, regroupées par code postal et ville, quelle que soit l'écriture
		$known = array();
		$resql = $this->db->query("SELECT rowid, code, fk_county, zip, town, active FROM ".$this->table." WHERE fk_pays = ".$countryid." ORDER BY active DESC, rowid");
		if (!$resql) {
			$this->error = $this->db->lasterror();
			return null;
		}
		while ($obj = $this->db->fetch_object($resql)) {
			$known[$obj->zip.'|'.NsCodePostauxFormat::key($obj->town)][] = array((int) $obj->rowid, (string) $obj->town, (int) $obj->fk_county, (string) $obj->code, (int) $obj->active);
		}
		$log = new NsCodePostauxImport($this->db);
		$log->country_code = $code;
		$log->source = $source;
		$log->nb_read = count($rows);
		$log->nb_added = $log->nb_updated = $log->nb_disabled = 0;
		$this->db->begin();
		$seen = array();
		$values = array();
		foreach ($rows as $row) {
			$zip = trim($row[0]);
			$key = $zip.'|'.NsCodePostauxFormat::key($row[1]);
			if (isset($seen[$key]) || strlen($zip) > 10) {
				continue;
			}
			$seen[$key] = 1;
			$town = dol_trunc(NsCodePostauxFormat::town($row[1], $code), 180, 'right', 'UTF-8', 1);
			$state = $this->stateOf($row, $states, $code == 'FR');
			$insee = strlen($row[2]) <= 5 ? $row[2] : '';
			if (isset($known[$key])) {
				if (!$this->refresh($known[$key], $town, $state, $insee, $log)) {
					return $this->abort();
				}
				continue;
			}
			$values[] = "(".($insee !== '' ? "'".$this->db->escape($insee)."'" : "NULL").", ".($state ?: "NULL").", ".$countryid.", '".$this->db->escape($zip)."', '".$this->db->escape($town)."', '".$this->db->escape(mb_strtoupper(NsCodePostauxFormat::unaccent($town), 'UTF-8'))."', 1)";
			if (count($values) >= 500 && !$this->insert($values, $log)) {
				return $this->abort();
			}
		}
		if (($values && !$this->insert($values, $log)) || $log->create($user, 1) <= 0) {
			return $this->abort($log->error);
		}
		$this->db->commit();
		$this->useDictionary();

		return $log;
	}

	/**
	 * Annule la mise à jour
	 *
	 * @param	string	$error	Message
	 * @return	null
	 */
	private function abort($error = '')
	{
		$this->error = $error ?: ($this->db->lasterror() ?: 'Error');
		$this->db->rollback();

		return null;
	}

	/**
	 * Complète une ville déjà présente : écriture, département, code INSEE. Ses doublons sont désactivés.
	 *
	 * @param	array<int,array<int,mixed>>	$lines	Lignes en place
	 * @param	string						$town	Nom à enregistrer
	 * @param	int							$state	Département, 0 = inconnu
	 * @param	string						$insee	Code INSEE, vide = inconnu
	 * @param	NsCodePostauxImport			$log	Compteurs
	 * @return	bool
	 */
	private function refresh($lines, $town, $state, $insee, $log)
	{
		// La ligne déjà bien écrite est gardée : deux lignes ne peuvent pas porter le même nom
		$keep = 0;
		foreach ($lines as $i => $line) {
			if ($line[1] === $town) {
				$keep = $i;
				break;
			}
		}
		// Les doublons d'abord ; une ligne désactivée à la main le reste
		foreach ($lines as $i => $line) {
			if ($i !== $keep && $line[4]) {
				if (!$this->db->query("UPDATE ".$this->table." SET active = 0 WHERE rowid = ".$line[0])) {
					return false;
				}
				$log->nb_disabled++;
			}
		}
		$line = $lines[$keep];
		$set = array();
		if ($line[1] !== $town) {
			$set[] = "town = '".$this->db->escape($town)."', town_up = '".$this->db->escape(mb_strtoupper(NsCodePostauxFormat::unaccent($town), 'UTF-8'))."'";
		}
		if ($state && $line[2] !== $state) {
			$set[] = "fk_county = ".$state;
		}
		if ($insee !== '' && $line[3] !== $insee) {
			$set[] = "code = '".$this->db->escape($insee)."'";
		}
		if (!$set) {
			return true;
		}
		$log->nb_updated++;
		if ($this->db->query("UPDATE ".$this->table." SET ".implode(', ', $set)." WHERE rowid = ".$line[0], 1)) {
			return true;
		}
		// Une ligne en double porte déjà ce nom pour la base (accents ou casse) : la ligne reste comme elle est
		$log->nb_updated--;

		return $this->db->lasterrno() == 'DB_ERROR_RECORD_ALREADY_EXISTS';
	}

	/**
	 * Ajoute des villes
	 *
	 * @param	string[]				$values		Valeurs SQL, vidées après l'ajout
	 * @param	NsCodePostauxImport		$log		Compteurs
	 * @return	bool
	 */
	private function insert(&$values, $log)
	{
		$sql = "INSERT INTO ".$this->table." (code, fk_county, fk_pays, zip, town, town_up, active) VALUES ";
		$list = $values;
		$values = array();
		if ($this->db->query($sql.implode(', ', $list), 1)) {
			$log->nb_added += count($list);
			return true;
		}
		// Deux noms identiques pour la base mais pas pour le module : ligne par ligne, sans les doublons
		foreach ($list as $value) {
			if ($this->db->query($sql.$value, 1)) {
				$log->nb_added++;
			} elseif ($this->db->lasterrno() != 'DB_ERROR_RECORD_ALREADY_EXISTS') {
				return false;
			}
		}

		return true;
	}

	/**
	 * Fait utiliser le dictionnaire par Dolibarr, au premier remplissage seulement : un choix de l'administrateur est respecté
	 *
	 * @return	void
	 */
	private function useDictionary()
	{
		global $conf;

		if (!getDolGlobalInt('NSCODEPOSTAUX_INIT')) {
			require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
			dolibarr_set_const($this->db, 'MAIN_USE_ZIPTOWN_DICTIONNARY', '1', 'chaine', 0, '', $conf->entity);
			dolibarr_set_const($this->db, 'NSCODEPOSTAUX_INIT', '1', 'chaine', 0, '', $conf->entity);
		}
	}

	/**
	 * Retire du dictionnaire tous les codes postaux d'un pays, y compris ceux ajoutés à la main
	 *
	 * @param	string	$code	Code du pays
	 * @return	int				Nombre de lignes retirées, -1 si erreur
	 */
	public function remove($code)
	{
		$countryid = $this->countryId($code);
		if (!$countryid) {
			$this->fail('CpErrorCountry');
			return -1;
		}
		$this->db->begin();
		$resql = $this->db->query("DELETE FROM ".$this->table." WHERE fk_pays = ".$countryid);
		$count = $resql ? (int) $this->db->affected_rows($resql) : 0;
		if (!$resql || !$this->db->query("DELETE FROM ".$this->db->prefix()."nscodepostaux_nscodepostauximport WHERE country_code = '".$this->db->escape($code)."'")) {
			$this->abort();
			return -1;
		}
		$this->db->commit();

		return $count;
	}

	/**
	 * Empreinte des réglages de présentation : change dès qu'un réglage change
	 *
	 * @return	string
	 */
	public static function formatSignature()
	{
		$values = array(getDolGlobalInt('NSCODEPOSTAUX_NOACCENT'));
		foreach (array_keys(NsCodePostauxFormat::choices()) as $name) {
			$values[] = NsCodePostauxFormat::option($name);
		}

		return implode(',', $values);
	}

	/**
	 * Applique la présentation choisie aux villes déjà dans le dictionnaire, si elle a changé
	 *
	 * @return	int		Nombre de villes modifiées, -1 si erreur
	 */
	public function reformat()
	{
		$signature = self::formatSignature();
		if (getDolGlobalString('NSCODEPOSTAUX_APPLIED') === $signature) {
			return 0;
		}
		$changes = array();
		$resql = $this->db->query("SELECT z.rowid, z.town, c.code FROM ".$this->table." as z LEFT JOIN ".$this->db->prefix()."c_country as c ON c.rowid = z.fk_pays");
		if (!$resql) {
			$this->error = $this->db->lasterror();
			return -1;
		}
		while ($obj = $this->db->fetch_object($resql)) {
			$town = NsCodePostauxFormat::town((string) $obj->town, (string) $obj->code);
			if ($town !== '' && $town !== (string) $obj->town) {
				$changes[(int) $obj->rowid] = $town;
			}
		}
		$count = 0;
		foreach (array_chunk($changes, 500, true) as $chunk) {
			if ($this->rename($chunk)) {
				$count += count($chunk);
				continue;
			}
			// Deux lignes du lot auraient le même nom : une par une, le doublon garde le sien
			foreach ($chunk as $id => $town) {
				if ($this->rename(array($id => $town))) {
					$count++;
				} elseif ($this->db->lasterrno() != 'DB_ERROR_RECORD_ALREADY_EXISTS') {
					$this->error = $this->db->lasterror();
					return -1;
				}
			}
		}
		require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
		dolibarr_set_const($this->db, 'NSCODEPOSTAUX_APPLIED', $signature, 'chaine', 0, '', 0);

		return $count;
	}

	/**
	 * Renomme des villes du dictionnaire en une requête
	 *
	 * @param	array<int,string>	$towns	Ligne => nom
	 * @return	bool
	 */
	private function rename($towns)
	{
		$town = '';
		$upper = '';
		foreach ($towns as $id => $name) {
			$town .= " WHEN ".((int) $id)." THEN '".$this->db->escape($name)."'";
			$upper .= " WHEN ".((int) $id)." THEN '".$this->db->escape(mb_strtoupper(NsCodePostauxFormat::unaccent($name), 'UTF-8'))."'";
		}

		return (bool) $this->db->query("UPDATE ".$this->table." SET town = CASE rowid".$town." END, town_up = CASE rowid".$upper." END WHERE rowid IN (".$this->db->sanitize(implode(',', array_keys($towns))).")", 1);
	}

	/**
	 * Nom à enregistrer pour une ville saisie : celui du dictionnaire si la ville y est, sinon la saisie mise en forme
	 *
	 * @param	string	$zip		Code postal
	 * @param	string	$town		Ville saisie
	 * @param	int		$countryid	Pays, 0 = inconnu
	 * @return	string
	 */
	public function townFor($zip, $town, $countryid)
	{
		$key = NsCodePostauxFormat::key($town);
		$code = '';
		if ($countryid > 0) {
			$resql = $this->db->query("SELECT code FROM ".$this->db->prefix()."c_country WHERE rowid = ".((int) $countryid));
			$obj = $resql ? $this->db->fetch_object($resql) : null;
			$code = $obj ? (string) $obj->code : '';
			$resql = trim($zip) !== '' ? $this->db->query("SELECT town FROM ".$this->table." WHERE active = 1 AND fk_pays = ".((int) $countryid)." AND zip = '".$this->db->escape(trim($zip))."'") : null;
			while ($resql && ($obj = $this->db->fetch_object($resql))) {
				if (NsCodePostauxFormat::key($obj->town) === $key) {
					return NsCodePostauxFormat::town($obj->town, $code);
				}
			}
		}

		return NsCodePostauxFormat::town($town, $code);
	}
}
