<?php
	/**
	 * Class to handle basic HTML GUI functions
	 *
	 * $Id: Gui.php,v 1.2 2004/06/07 20:03:22 soranzo Exp $
	 */
	 class GUI {

		/**
		 * Constructor
		 */
		function __construct() {}

		/**
		 * Prints a combo box
		 * @param $arrOptions associative array storing options and values of combo should be Option => Value
		 * @param $szName string to specify the name of the form element
		 * @param (optional) $bBlankEntry bool to specify whether or not we want a blank selection
		 * @param (optional) $szDefault string to specify the default VALUE selected
		 * @param (optional) $bMultiple bool to specify whether or not we want a multi select combo box
		 * @param (optional) $iSize int to specify the size IF a multi select combo
		 * @return string with the generated HTML select box
		 */
		static function printCombo(&$arrOptions, $szName, $bBlankEntry = true, $szDefault = '', $bMultiple = false, $iSize = 10) {
			$htmlOut = '';
			$safeName = htmlspecialchars($szName, ENT_QUOTES, 'UTF-8');
			if ($bMultiple) {
				$htmlOut .= "<select name=\"{$safeName}\" id=\"{$safeName}\" class=\"ppg-select\" data-ui=\"combo\" multiple=\"multiple\" size=\"{$iSize}\">\n";
			} else {
				$htmlOut .= "<select name=\"{$safeName}\" id=\"{$safeName}\" class=\"ppg-select\" data-ui=\"combo\">\n";
			}
			if ($bBlankEntry) {
				$htmlOut .= "<option value=\"\"></option>\n";
			}

			foreach ($arrOptions as $curKey => $curVal) {
				$curValEsc = htmlspecialchars($curVal, ENT_QUOTES, 'UTF-8');
				$curKeyEsc = htmlspecialchars($curKey, ENT_QUOTES, 'UTF-8');
				if ($curVal == $szDefault) {
					$htmlOut .= "<option value=\"{$curValEsc}\" selected=\"selected\">{$curKeyEsc}</option>\n";
				} else {
					$htmlOut .= "<option value=\"{$curValEsc}\">{$curKeyEsc}</option>\n";
				}
			}
			$htmlOut .= "</select>\n";

			return $htmlOut;
		}
	 }
?>