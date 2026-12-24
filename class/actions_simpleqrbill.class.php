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
 * \file       class/actions_simpleqrbill.class.php
 * \brief      Hook: once an invoice PDF is generated, append the Swiss QR-bill page.
 */

// Not loaded automatically by the core: needed before extending it.
require_once DOL_DOCUMENT_ROOT . '/core/class/commonhookactions.class.php';
require_once __DIR__ . '/simpleqrbill.class.php';

/**
 * Class ActionsSimpleQrBill
 */
class ActionsSimpleQrBill extends CommonHookActions
{
	/** @var DoliDB */
	public $db;

	/** @var string */
	public $error = '';

	/** @var string[] */
	public $errors = array();

	/** @var array */
	public $results = array();

	/** @var string */
	public $resprints;

	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Hook called by every PDF model right after the file has been written (context "pdfgeneration").
	 *
	 * Never makes the generation fail: any problem is logged and shown as a warning.
	 *
	 * @param  array        $parameters  file, object (the document), outputlangs
	 * @param  CommonObject $object      PDF model object
	 * @param  string       $action      Action
	 * @param  HookManager  $hookmanager Hook manager
	 * @return int                       0 always
	 */
	public function afterPDFCreation($parameters, &$object, &$action, $hookmanager)
	{
		global $langs, $mysoc, $user;

		$inv = isset($parameters['object']) ? $parameters['object'] : null;
		$file = isset($parameters['file']) ? $parameters['file'] : '';
		if (!is_object($inv) || empty($inv->element) || $inv->element !== 'facture' || $file === '' || dol_substr(dol_strtolower($file), -4) !== '.pdf') {
			return 0;
		}

		try {
			$outputlangs = isset($parameters['outputlangs']) && is_object($parameters['outputlangs']) ? $parameters['outputlangs'] : $langs;
			$d = SimpleQrBill::prepare($this->db, $inv, $mysoc, $outputlangs->defaultlang);
			if ($d === null) {
				return 0;
			}
			$w = !empty($object->page_largeur) ? (float) $object->page_largeur : 210.0;
			$h = !empty($object->page_hauteur) ? (float) $object->page_hauteur : 297.0;
			$meta = array(
				'title' => $outputlangs->convToOutputCharset($inv->ref),
				'subject' => $outputlangs->transnoentities('Invoice'),
				'author' => (is_object($user) && method_exists($outputlangs, 'convToOutputCharset')) ? $outputlangs->convToOutputCharset($user->getFullName($outputlangs)) : '',
			);
			SimpleQrBill::appendSlipPage($file, $d, $w, $h, $meta);
		} catch (Throwable $e) {
			dol_syslog('SimpleQrBill: ' . $e->getMessage(), LOG_WARNING);
			if (function_exists('setEventMessages')) {
				setEventMessages(SimpleQrBill::msg('SimpleQrBillWarning', $e->getMessage()), null, 'warnings');
			}
		}
		return 0;
	}
}
