<?php
/* Copyright (C) 2026 Evarisk <technique@evarisk.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 *  \file       htdocs/custom/mgl/class/actions_mgl.class.php
 *  \ingroup    mgl
 *  \brief      Hook overload that moves Shipments and Receptions left-menu
 *              blocks from the Products top menu to the Commercial top menu.
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/commonhookactions.class.php';

/**
 * Class ActionsMgl
 *
 * Discovered by HookManager as /mgl/class/actions_mgl.class.php with class
 * name ActionsMgl (controlclassname = 'Actions'.ucfirst($module)).
 */
class ActionsMgl extends CommonHookActions
{
	/** @var DoliDB */
	public $db;

	/** @var string */
	public $error = '';

	/** @var string[] */
	public $errors = array();

	/** @var array<int,array<string,mixed>> Hook results merged into $hookmanager->resArray */
	public $results = array();

	/** @var ?string */
	public $resprints;

	/** @var int */
	public $priority;

	/**
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * menuLeftMenuItems hook.
	 *
	 * Triggered at the end of the left-menu build (eldy.lib.php / auguria.lib.php).
	 * - On mainmenu == 'products': removes the "Shipments" and "Receptions" blocks.
	 * - On mainmenu == 'commercial': appends the same blocks; positionfull sort
	 *   then places them according to their level-0 position (250 / 450).
	 *
	 * @param array<string,mixed>          $parameters   Hook metadata (mainmenu, ...)
	 * @param array<int,array<string,mixed>>|object $object Menu array passed by ref
	 * @param ?string                      $action       Current action
	 * @param HookManager                  $hookmanager  Hook manager
	 * @return int Returns 0 to keep menu unchanged, 1 to replace it with $this->results
	 */
	public function menuLeftMenuItems($parameters, &$object, &$action, $hookmanager)
	{
		$mainmenu = isset($parameters['mainmenu']) ? $parameters['mainmenu'] : '';
		if ($mainmenu !== 'products' && $mainmenu !== 'commercial') {
			return 0;
		}

		$menu = is_array($object) ? $object : array();

		if ($mainmenu === 'products') {
			$this->results = $this->removeBlocks($menu, array('sendings', 'receptions'));
			return 1;
		}

		// mainmenu === 'commercial'
		$additions = $this->buildCommercialAdditions($mainmenu);
		if (empty($additions)) {
			return 0;
		}
		$this->results = array_merge($menu, $additions);
		return 1;
	}

	/**
	 * Drop every entry whose top-level block matches one of $leftmenusToRemove.
	 * A block starts on a level-0 entry and continues until the next level-0 entry.
	 *
	 * @param array<int,array<string,mixed>> $menu
	 * @param string[]                       $leftmenusToRemove
	 * @return array<int,array<string,mixed>>
	 */
	private function removeBlocks(array $menu, array $leftmenusToRemove)
	{
		$out = array();
		$skip = false;
		foreach ($menu as $item) {
			$level = isset($item['level']) ? (int) $item['level'] : 0;
			if ($level === 0) {
				$leftmenu = isset($item['leftmenu']) ? $item['leftmenu'] : '';
				$skip = in_array($leftmenu, $leftmenusToRemove, true);
				if ($skip) {
					continue;
				}
			}
			if ($skip) {
				continue;
			}
			$out[] = $item;
		}
		return $out;
	}

	/**
	 * Build the Shipments + Receptions menu items to inject into commercial.
	 *
	 * @param string $mainmenu
	 * @return array<int,array<string,mixed>>
	 */
	private function buildCommercialAdditions($mainmenu)
	{
		global $user, $langs;

		$items = array();
		$leftmenu = GETPOST('leftmenu', 'aZ09');
		$usemenuhider = 1;

		// Shipments
		if (isModEnabled('shipping') && !empty($user->rights->expedition->lire)) {
			$langs->load('sendings');
			$items[] = $this->mkItem('/expedition/index.php?leftmenu=sendings', $langs->trans('Shipments'), 0, $user->hasRight('expedition', 'lire'), $mainmenu, 'sendings', 250, img_picto('', 'shipment', 'class="paddingright pictofixedwidth"'));
			$items[] = $this->mkItem('/expedition/card.php?action=create2&leftmenu=sendings', $langs->trans('NewSending'), 1, $user->hasRight('expedition', 'creer'), $mainmenu, 'sendings');
			$items[] = $this->mkItem('/expedition/list.php?leftmenu=sendings', $langs->trans('List'), 1, $user->hasRight('expedition', 'lire'), $mainmenu, 'sendings');
			if ($usemenuhider || empty($leftmenu) || $leftmenu === 'sendings') {
				$items[] = $this->mkItem('/expedition/list.php?leftmenu=sendings&search_status=0', $langs->trans('StatusSendingDraftShort'), 2, $user->hasRight('expedition', 'lire'), $mainmenu, 'sendings');
				$items[] = $this->mkItem('/expedition/list.php?leftmenu=sendings&search_status=1', $langs->trans('StatusSendingValidatedShort'), 2, $user->hasRight('expedition', 'lire'), $mainmenu, 'sendings');
				$items[] = $this->mkItem('/expedition/list.php?leftmenu=sendings&search_status=2', $langs->trans('StatusSendingProcessedShort'), 2, $user->hasRight('expedition', 'lire'), $mainmenu, 'sendings');
			}
			$items[] = $this->mkItem('/expedition/stats/index.php?leftmenu=sendings', $langs->trans('Statistics'), 1, $user->hasRight('expedition', 'lire'), $mainmenu, 'sendings');
		}

		// Receptions
		if (isModEnabled('reception') && !empty($user->rights->reception->lire)) {
			$langs->load('receptions');
			$items[] = $this->mkItem('/reception/index.php?leftmenu=receptions', $langs->trans('Receptions'), 0, $user->hasRight('reception', 'lire'), $mainmenu, 'receptions', 450, img_picto('', 'dollyrevert', 'class="pictofixedwidth"'));
			$items[] = $this->mkItem('/reception/card.php?action=create2&leftmenu=receptions', $langs->trans('NewReception'), 1, $user->hasRight('reception', 'creer'), $mainmenu, 'receptions');
			$items[] = $this->mkItem('/reception/list.php?leftmenu=receptions', $langs->trans('List'), 1, $user->hasRight('reception', 'lire'), $mainmenu, 'receptions');
			if ($usemenuhider || empty($leftmenu) || $leftmenu === 'receptions') {
				$items[] = $this->mkItem('/reception/list.php?leftmenu=receptions&search_status=0', $langs->trans('StatusReceptionDraftShort'), 2, $user->hasRight('reception', 'lire'), $mainmenu, 'receptions');
				$items[] = $this->mkItem('/reception/list.php?leftmenu=receptions&search_status=1', $langs->trans('StatusReceptionValidatedShort'), 2, $user->hasRight('reception', 'lire'), $mainmenu, 'receptions');
				$items[] = $this->mkItem('/reception/list.php?leftmenu=receptions&search_status=2', $langs->trans('StatusReceptionProcessedShort'), 2, $user->hasRight('reception', 'lire'), $mainmenu, 'receptions');
			}
			$items[] = $this->mkItem('/reception/stats/index.php?leftmenu=receptions', $langs->trans('Statistics'), 1, $user->hasRight('reception', 'lire'), $mainmenu, 'receptions');
		}

		return $items;
	}

	/**
	 * Build a menu_array entry compatible with Menu::add() output.
	 *
	 * @return array<string,mixed>
	 */
	private function mkItem($url, $titre, $level, $enabled, $mainmenu, $leftmenu, $position = 0, $prefix = '')
	{
		return array(
			'url'      => $url,
			'titre'    => $titre,
			'level'    => (int) $level,
			'enabled'  => (int) (bool) $enabled,
			'target'   => '',
			'mainmenu' => $mainmenu,
			'leftmenu' => $leftmenu,
			'position' => (int) $position,
			'id'       => '',
			'idsel'    => '',
			'classname'=> '',
			'prefix'   => $prefix,
		);
	}
}
