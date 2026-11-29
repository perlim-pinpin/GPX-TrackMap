<?php

/**
 * @package      GPX-TrackMap
 * @author       Perlimpinpin - https://www.perlimpinpin.fr
 * @copyright    Copyright (c) 2026 Perlimpin.fr All rights reserved
 * @license      GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Perlimpinpin\Plugin\Content\Gpxtm\Field;

// Empêche l'accès direct au fichier
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

/**
 * Envoi d'un fichier .gpx dans un dossier déjà présent de /images/ (depuis l'administration du plugin).
 * Le fichier est envoyé par com_ajax (événement onAjaxGpxtm du plugin) : jeton de sécurité, droits et contenu sont vérifiés côté serveur.
 */
class GpxUploadField extends FormField
{
	protected $type = 'GpxUpload';

	protected function getLabel()
	{
		return '';
	}

	protected function getInput(): string
	{
		$app = Factory::getApplication();
		$app->getLanguage()->load('plg_content_gpxtm', JPATH_ADMINISTRATOR);

		$folder = (string) ($this->form ? $this->form->getValue('gpxpath', 'params', 'gpx') : 'gpx');
		$id     = 'gpxtm_upload';
		$e      = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

		$text = [
			'choose'  => Text::_('GPXTM_UP_ERR_NOFILE'),
			'sending' => Text::_('GPXTM_UP_SENDING'),
			'files'   => Text::_('GPXTM_UP_FILES'),
			'none'    => Text::_('GPXTM_UP_NONE'),
			'root'    => Text::_('GPXTM_UP_ROOT'),
			'error'   => Text::_('GPXTM_UP_ERR_GENERIC'),
		];

		$config = [
			'url'    => Uri::base(true) . '/index.php?option=com_ajax&plugin=gpxtm&group=content&format=json',
			'token'  => Session::getFormToken(),
			'folder' => $folder,
			'field'  => 'jform_params_gpxpath',
			'text'   => $text,
		];

		$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

		$js = 'document.addEventListener("DOMContentLoaded",function(){var C=' . json_encode($config, $flags) . ';' . <<<'JS'
var box=document.getElementById("gpxtm_upload");if(!box){return;}
var sel=box.querySelector("select"),inp=box.querySelector("input[type=file]"),btn=box.querySelector("button"),msg=box.querySelector(".gpxtm-up-msg"),list=box.querySelector(".gpxtm-up-list");
function say(t,ok){msg.textContent=t||"";msg.className="gpxtm-up-msg "+(ok?"text-success":"text-danger");}
function post(fd){fd.append("token","1");fd.append(C.token,"1");fd.append("folder",sel.value);
return fetch(C.url,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json();}).then(function(r){var d=Array.isArray(r.data)?r.data[0]:r.data;if(r.success===false&&!d){d={ok:false,error:r.message||C.text.error};}return d||{ok:false,error:C.text.error};});}
function show(d){if(!d||!d.files){return;}list.textContent=(d.files.length?C.text.files:C.text.none).replace("%s",d.dir)+(d.files.length?" "+d.files.join(", "):"");}
function refresh(){var fd=new FormData();fd.append("action","list");post(fd).then(show);}
function fill(d){var cur=C.folder.replace(/^\/+|\/+$/g,"");var all=[""].concat((d&&d.folders)||[]);if(cur&&all.indexOf(cur)<0){cur="";}
sel.innerHTML="";all.forEach(function(f){var o=document.createElement("option");o.value=f;o.textContent=f===""?C.text.root:"/images/"+f;if(f===cur){o.selected=true;}sel.appendChild(o);});refresh();}
function send(over){var fd=new FormData();fd.append("action","upload");fd.append("gpxfile",inp.files[0]);if(over){fd.append("overwrite","1");}say(C.text.sending,true);btn.disabled=true;
post(fd).then(function(d){btn.disabled=false;
if(d.ok){say(d.message,true);inp.value="";show(d);return;}
if(d.code==="exists"&&window.confirm(d.error)){send(true);return;}
say(d.code==="exists"?"":d.error,false);}).catch(function(){btn.disabled=false;say(C.text.error,false);});}
btn.addEventListener("click",function(e){e.preventDefault();if(!inp.files.length){say(C.text.choose,false);return;}send(false);});
sel.addEventListener("change",function(){say("",true);refresh();});
var f=document.getElementById(C.field);if(f){f.addEventListener("change",function(){C.folder=f.value;var found=false;Array.prototype.forEach.call(sel.options,function(o){if(o.value===f.value.replace(/^\/+|\/+$/g,"")){sel.value=o.value;found=true;}});if(found){refresh();}});}
var fd0=new FormData();fd0.append("action","folders");post(fd0).then(fill);
JS . '});';

		Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineScript($js);

		return '<div id="' . $id . '" class="gpxtm-upload">'
			. '<label class="form-label fw-bold" for="gpxtm_up_folder">' . $e(Text::_('GPXTM_UP_FOLDER')) . '</label>'
			. '<select id="gpxtm_up_folder" class="form-select mb-2" style="max-width:36em"></select>'
			. '<div class="input-group mb-2" style="max-width:36em">'
			. '<input type="file" class="form-control" accept=".gpx,application/gpx+xml,text/xml">'
			. '<button type="button" class="btn btn-primary">' . $e(Text::_('GPXTM_UP_BUTTON')) . '</button>'
			. '</div>'
			. '<div class="gpxtm-up-msg" role="status"></div>'
			. '<div class="gpxtm-up-list small text-muted mt-1"></div>'
			. '<div class="small mt-2">' . Text::_('GPXTM_UP_HELP') . '</div>'
			. '<div class="alert alert-info small mt-2 mb-0">' . Text::_('GPXTM_UP_EXAMPLE') . '</div>'
			. '</div>';
	}
}
