<?php
/* Copyright (C) 2026 jazzmasterdonkey (https://github.com/jazzmasterdonkey)
 * SPDX-License-Identifier: GPL-3.0-or-later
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
 */

/**
 * \file       core/modules/modSimpleQrBill.class.php
 * \brief      Module descriptor of SimpleQrBill
 */
include_once DOL_DOCUMENT_ROOT . '/core/modules/DolibarrModules.class.php';

/**
 * Description and activation class for module SimpleQrBill
 */
class modSimpleQrBill extends DolibarrModules
{
	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		global $langs, $conf;
		$this->db = $db;

		$this->numero = 500731;	// unique id of this module; change it if it collides with another custom module
		$this->rights_class = 'simpleqrbill';
		// Family (section of the module list): "financial" by default. To group the module in a section of your own,
		// create the constant SIMPLEQRBILL_FAMILY with the section label (Home > Setup > Other setup).
		$this->family = 'financial';
		$family = trim(getDolGlobalString('SIMPLEQRBILL_FAMILY'));
		$familykey = strtolower(preg_replace('/[^A-Za-z0-9_]/', '', $family));
		if ($familykey !== '') {
			$this->family = $familykey;
			$this->familyinfo = array($familykey => array('position' => '000', 'label' => $family));
		}
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = 'Ajoute un bulletin de versement QR suisse (QR-facture) aux PDF de facture, avec un IBAN classique';
		$this->descriptionlong = 'Ajoute au PDF des factures une dernière page « Section paiement + Récépissé » avec QR code suisse (adresses structurées, référence SCOR), sans QR-IBAN ni bibliothèque externe.';
		$this->editor_name = 'SimpleQrBill';
		$this->version = '1.1.0';
		$this->const_name = 'MAIN_MODULE_' . strtoupper($this->name);
		$this->picto = 'bill';

		$this->module_parts = array(
			'triggers' => 0,
			'hooks' => array('data' => array('pdfgeneration'), 'entity' => '0'),
		);

		$this->dirs = array();
		$this->config_page_url = array('setup.php@simpleqrbill');
		$this->hidden = false;
		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array('simpleqrbill@simpleqrbill');
		$this->phpmin = array(7, 4);
		$this->need_dolibarr_version = array(19, 0);
		$this->warnings_activation = array();
		$this->warnings_activation_ext = array();

		// Settings are not declared here on purpose: they must survive a disable/enable cycle.
		$this->const = array();
		$this->boxes = array();
		$this->cronjobs = array();
		$this->rights = array();
		$this->menu = array();
	}

	/**
	 * Function called when module is enabled.
	 *
	 * @param  string $options Options when enabling module ('', 'noboxes')
	 * @return int             1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		return $this->_init(array(), $options);
	}

	/**
	 * Function called when module is disabled.
	 *
	 * @param  string $options Options when disabling module ('', 'noboxes')
	 * @return int             1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		return $this->_remove(array(), $options);
	}
}
