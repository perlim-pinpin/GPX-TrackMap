<?php

/**
 * @package      Perlimpinpin TrackMap
 * @author       Perlimpinpin - https://www.perlimpinpin.fr
 * @copyright    Copyright (c) 2026 Perlimpin.fr All rights reserved
 * @license      GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Perlimpinpin\Plugin\Content\Gpxtm\Field;

// Empêche l'accès direct au fichier
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Perlimpinpin\Plugin\Content\Gpxtm\Helper\Variables;

/**
 * Champ invisible : affiche sous chaque réglage de l'administration le nom de la variable correspondante de la balise
 * (même présentation que dans les tableaux des variables).
 */
class VarHintsField extends FormField
{
	protected $type = 'VarHints';

	protected function getLabel()
	{
		return '';
	}

	protected function getInput(): string
	{
		$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

		$js = 'document.addEventListener("DOMContentLoaded",function(){var H=' . json_encode(Variables::paramHints(), $flags) . ',R=' . json_encode(Variables::redHints(), $flags) . ';' . <<<'JS'
var me=document.getElementById("gpxtm_varhints");if(me){var g=me.closest(".control-group");if(g){g.style.display="none";}}
Object.keys(H).forEach(function(n){
var el=document.querySelector('[name="jform[params]['+n+']"],[name="jform[params]['+n+'][]"]')||document.getElementById("jform_params_"+n);
if(!el){return;}var grp=el.closest(".control-group");if(!grp||grp.querySelector(".gpxtm-varhint")){return;}
var box=grp.querySelector(".controls")||grp;var d=document.createElement("div");d.className="gpxtm-varhint mt-1";
var c=document.createElement("code");c.textContent=H[n];if(R.indexOf(n)>-1){c.style.color="#d62828";c.style.fontWeight="700";}d.appendChild(c);box.appendChild(d);});
JS . '});';

		Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineScript($js);

		return '<span id="gpxtm_varhints"></span>';
	}
}
