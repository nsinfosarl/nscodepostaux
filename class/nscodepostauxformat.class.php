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
 * \file        class/nscodepostauxformat.class.php
 * \ingroup     nscodepostaux
 * \brief       Présentation des noms de villes : casse, accents, séparateurs, apostrophes, « Saint » ou « St »
 */

/**
 * Présentation des noms de villes, selon les réglages du module
 */
class NsCodePostauxFormat
{
	/** Petits mots laissés en minuscules à l'intérieur d'un nom */
	const SMALL = '|de|du|des|d|la|le|les|l|en|sur|sous|lès|lez|et|aux|au|à|a|an|am|der|dem|den|im|in|bei|ob|vor|von|di|del|della|dei|e|el|los|las|y|do|da|dos|das|aan|op|van|het|';

	/**
	 * Valeur d'un réglage, ramenée aux choix possibles
	 *
	 * @param	string	$name	Réglage : CASE, SEPARATOR, APOSTROPHE ou SAINT
	 * @return	string
	 */
	public static function option($name)
	{
		$choices = self::choices();
		$value = getDolGlobalString('NSCODEPOSTAUX_'.$name);

		return isset($choices[$name][$value]) ? $value : (string) key($choices[$name]);
	}

	/**
	 * Choix de chaque réglage, le premier est celui par défaut
	 *
	 * @return	array<string,array<string,string>>	Réglage => valeur => clé de traduction
	 */
	public static function choices()
	{
		return array(
			'CASE' => array('source' => 'CpCaseSource', 'upper' => 'CpCaseUpper', 'words' => 'CpCaseWords', 'first' => 'CpCaseFirst', 'lower' => 'CpCaseLower'),
			'SEPARATOR' => array('source' => 'CpAsSource', 'hyphen' => 'CpSeparatorHyphen', 'space' => 'CpSeparatorSpace'),
			'APOSTROPHE' => array('straight' => 'CpApostropheStraight', 'curly' => 'CpApostropheCurly', 'space' => 'CpApostropheSpace'),
			'SAINT' => array('source' => 'CpAsSource', 'long' => 'CpSaintLong', 'short' => 'CpSaintShort'),
		);
	}

	/**
	 * Met un nom de ville en forme
	 *
	 * @param	string	$town		Nom
	 * @param	string	$country	Code du pays
	 * @return	string
	 */
	public static function town($town, $country = 'FR')
	{
		$town = trim((string) preg_replace('/\s+/u', ' ', str_replace(array('’', '`', '´'), "'", (string) $town)));
		if ($town === '') {
			return '';
		}
		$french = in_array($country, array('FR', 'MC'), true);
		$saint = self::option('SAINT');
		if ($saint == 'long') {
			$town = (string) preg_replace(array('/(?<![\pL\'])(s)te\.?(?=[\s-])/iu', '/(?<![\pL\'])(s)t\.?(?=[\s-])/iu'), array('$1ainte', '$1aint'), $town);
		} elseif ($saint == 'short') {
			$town = (string) preg_replace(array('/(?<![\pL\'])(s)ainte(?=[\s-])/iu', '/(?<![\pL\'])(s)aint(?=[\s-])/iu'), array('$1te', '$1t'), $town);
		}
		$separator = self::option('SEPARATOR');
		if ($separator == 'space') {
			$town = (string) preg_replace('/\s*-\s*/u', ' ', $town);
		} elseif ($separator == 'hyphen' && $french) {
			// « Le Havre » garde l'espace après l'article, et « Paris 15 » ou « Lyon CEDEX » restent en deux mots
			$article = preg_match('/^(le|la|les)[\s-]+(?=\pL)/iu', $town, $reg) ? $reg[1].' ' : '';
			$rest = $article === '' ? $town : dol_substr($town, dol_strlen($reg[0]));
			$town = $article.preg_replace('/\s+(?!cedex\b|\d)/iu', '-', $rest);
		}
		$town = self::letters($town);
		$apostrophe = self::option('APOSTROPHE');
		if ($apostrophe != 'straight') {
			$town = str_replace("'", $apostrophe == 'space' ? ' ' : '’', $town);
		}

		return getDolGlobalInt('NSCODEPOSTAUX_NOACCENT') ? self::unaccent($town) : $town;
	}

	/**
	 * Applique la casse choisie
	 *
	 * @param	string	$town	Nom
	 * @return	string
	 */
	private static function letters($town)
	{
		$case = self::option('CASE');
		if ($case == 'source') {
			return $town;
		}
		if ($case == 'upper') {
			return mb_strtoupper($town, 'UTF-8');
		}
		$town = mb_strtolower($town, 'UTF-8');
		if ($case == 'lower') {
			return $town;
		}
		$first = true;

		return (string) preg_replace_callback('/\pL[\pL\pM]*/u', function ($m) use (&$first, $case) {
			$word = $m[0];
			if ($word == 'cedex') {
				return 'CEDEX';
			}
			if ($first || ($case == 'words' && strpos(NsCodePostauxFormat::SMALL, '|'.$word.'|') === false)) {
				$word = mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8').mb_substr($word, 1, null, 'UTF-8');
			}
			$first = false;
			return $word;
		}, $town);
	}

	/**
	 * Retire les accents en gardant la casse
	 *
	 * @param	string	$text	Texte
	 * @return	string
	 */
	public static function unaccent($text)
	{
		static $map = null;
		if ($map === null) {
			$map = array('ß' => 'ss', 'ẞ' => 'SS', 'Œ' => 'OE', 'œ' => 'oe', 'Æ' => 'AE', 'æ' => 'ae', 'Ø' => 'O', 'ø' => 'o', 'Ł' => 'L', 'ł' => 'l', 'Đ' => 'D', 'đ' => 'd', 'ı' => 'i');
			$groups = array('A' => 'ÀÁÂÃÄÅĀĂĄ', 'C' => 'ÇĆČĊ', 'D' => 'Ď', 'E' => 'ÈÉÊËĒĖĘĚ', 'G' => 'ĢĠĞ', 'H' => 'Ħ', 'I' => 'ÌÍÎÏĪĮİ', 'K' => 'Ķ', 'L' => 'ĹĻĽ', 'N' => 'ÑŃŅŇ', 'O' => 'ÒÓÔÕÖŌŐ', 'R' => 'ŔŘ', 'S' => 'ŚŠŞȘ', 'T' => 'ŤŢȚ', 'U' => 'ÙÚÛÜŪŮŰŲ', 'Y' => 'ÝŸ', 'Z' => 'ŹŻŽ');
			foreach ($groups as $letter => $list) {
				foreach (preg_split('//u', $list, -1, PREG_SPLIT_NO_EMPTY) as $char) {
					$map[$char] = $letter;
					$map[mb_strtolower($char, 'UTF-8')] = strtolower($letter);
				}
			}
		}

		return strtr($text, $map);
	}

	/**
	 * Forme de comparaison : « ST LOUIS », « St-Louis » et « Saint-Louis » sont la même ville
	 *
	 * @param	string	$town	Nom
	 * @return	string
	 */
	public static function key($town)
	{
		$town = strtolower(self::unaccent(mb_strtolower((string) $town, 'UTF-8')));
		$town = preg_replace(array('/\bste\b/', '/\bst\b/'), array('sainte', 'saint'), $town);

		return (string) preg_replace('/[\s\'’`.\/()-]+/u', '', $town);
	}
}
