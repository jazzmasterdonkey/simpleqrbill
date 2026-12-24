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
 * \file       admin/setup.php
 * \brief      Setup page of SimpleQrBill
 */

// Load Dolibarr environment (works from htdocs/custom/ or htdocs/)
$res = 0;
if (!$res && !empty($_SERVER['CONTEXT_DOCUMENT_ROOT'])) {
	$res = @include $_SERVER['CONTEXT_DOCUMENT_ROOT'] . '/main.inc.php';
}
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1)) . '/main.inc.php')) {
	$res = @include substr($tmp, 0, ($i + 1)) . '/main.inc.php';
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1))) . '/main.inc.php')) {
	$res = @include dirname(substr($tmp, 0, ($i + 1))) . '/main.inc.php';
}
if (!$res && file_exists('../../main.inc.php')) {
	$res = @include '../../main.inc.php';
}
if (!$res && file_exists('../../../main.inc.php')) {
	$res = @include '../../../main.inc.php';
}
if (!$res) {
	die('Include of main fails');
}

require_once DOL_DOCUMENT_ROOT . '/core/lib/admin.lib.php';
require_once __DIR__ . '/../class/simpleqrbill.class.php';

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var HookManager $hookmanager
 * @var Translate $langs
 * @var User $user
 */

$langs->loadLangs(array('admin', 'banks', 'simpleqrbill@simpleqrbill'));

if (!$user->admin) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');

/*
 * Actions
 */
if ($action == 'update') {
	$accounts = GETPOST('accounts', 'array:int');
	$accounts = is_array($accounts) ? implode(',', array_filter(array_map('intval', $accounts))) : '';
	$reftype = GETPOST('reftype', 'aZ09') === 'NON' ? 'NON' : 'SCOR';
	$header = max(0, min(150, (float) price2num(GETPOST('headerheight', 'alphanohtml'), 'MU')));

	$ok = dolibarr_set_const($db, 'SIMPLEQRBILL_ACCOUNTS', $accounts, 'chaine', 0, '', $conf->entity);
	$ok = ($ok > 0) && dolibarr_set_const($db, 'SIMPLEQRBILL_REFTYPE', $reftype, 'chaine', 0, '', $conf->entity) > 0;
	$ok = $ok && dolibarr_set_const($db, 'SIMPLEQRBILL_ADDINFO', GETPOSTINT('addinfo') ? '1' : '0', 'chaine', 0, '', $conf->entity) > 0;
	$ok = $ok && dolibarr_set_const($db, 'SIMPLEQRBILL_CUTLINES', GETPOSTINT('cutlines') ? '1' : '0', 'chaine', 0, '', $conf->entity) > 0;
	$ok = $ok && dolibarr_set_const($db, 'SIMPLEQRBILL_HEADER_HEIGHT', (string) $header, 'chaine', 0, '', $conf->entity) > 0;
	if ($ok) {
		setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	} else {
		setEventMessages($langs->trans('Error'), null, 'errors');
	}
	header('Location: ' . $_SERVER['PHP_SELF']);
	exit;
}

/*
 * View
 */

// Bank accounts
$list = array();
$status = array();
$sql = "SELECT rowid, label, iban_prefix as iban FROM " . $db->prefix() . "bank_account WHERE entity IN (" . getEntity('bank_account') . ") AND clos = 0 ORDER BY label";
$resql = $db->query($sql);
if ($resql) {
	while ($o = $db->fetch_object($resql)) {
		$iban = SimpleQrBill::normalizeIban($o->iban);
		$list[$o->rowid] = dol_escape_htmltag($o->label) . ($iban !== '' ? ' - ' . trim(chunk_split($iban, 4, ' ')) : ' - ' . $langs->trans('SimpleQrBillNoIban'));
		if ($iban === '' || !SimpleQrBill::isValidSwissIban($iban)) {
			$status[$o->rowid] = $langs->trans('SimpleQrBillBadIban');
		} elseif (SimpleQrBill::isQrIban($iban)) {
			$status[$o->rowid] = $langs->trans('SimpleQrBillIsQrIban');
		}
	}
}
$selected = array_filter(array_map('intval', explode(',', getDolGlobalString('SIMPLEQRBILL_ACCOUNTS'))));

$form = new Form($db);
llxHeader('', $langs->trans('SimpleQrBillSetup'), '', '', 0, 0, '', '', '', 'mod-simpleqrbill page-admin');

$linkback = '<a href="' . DOL_URL_ROOT . '/admin/modules.php?restore_lastsearch_values=1">' . $langs->trans('BackToModuleList') . '</a>';
print load_fiche_titre($langs->trans('SimpleQrBillSetup'), $linkback, 'title_setup');

if (getDolGlobalString('INVOICE_ADD_SWISS_QR_CODE') == 'bottom') {
	print info_admin($langs->trans('SimpleQrBillCoreWarning'), 0, 0, 'warning');
}
foreach ($selected as $id) {
	if (!empty($status[$id])) {
		print info_admin($list[$id] . ' : ' . $status[$id], 0, 0, 'warning');
	}
}

print '<form method="POST" action="' . $_SERVER['PHP_SELF'] . '">';
print '<input type="hidden" name="token" value="' . newToken() . '">';
print '<input type="hidden" name="action" value="update">';

print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
print '<tr class="liste_titre"><td>' . $langs->trans('Parameter') . '</td><td>' . $langs->trans('Value') . '</td></tr>';

print '<tr class="oddeven"><td class="titlefieldmiddle">' . $langs->trans('SimpleQrBillAccounts') . '<br><span class="opacitymedium small">' . $langs->trans('SimpleQrBillAccountsHelp') . '</span></td><td>';
print $form->multiselectarray('accounts', $list, $selected, 0, 0, 'minwidth400', 0, 0);
print '</td></tr>';

print '<tr class="oddeven"><td>' . $langs->trans('SimpleQrBillRefType') . '<br><span class="opacitymedium small">' . $langs->trans('SimpleQrBillRefTypeHelp') . '</span></td><td>';
print $form->selectarray('reftype', array('SCOR' => $langs->trans('SimpleQrBillRefScor'), 'NON' => $langs->trans('SimpleQrBillRefNon')), getDolGlobalString('SIMPLEQRBILL_REFTYPE') === 'NON' ? 'NON' : 'SCOR', 0);
print '</td></tr>';

print '<tr class="oddeven"><td>' . $langs->trans('SimpleQrBillAddInfo') . '<br><span class="opacitymedium small">' . $langs->trans('SimpleQrBillAddInfoHelp') . '</span></td><td>';
print '<input type="checkbox" name="addinfo" value="1"' . (getDolGlobalInt('SIMPLEQRBILL_ADDINFO', 1) ? ' checked' : '') . '>';
print '</td></tr>';

print '<tr class="oddeven"><td>' . $langs->trans('SimpleQrBillHeaderHeight') . '<br><span class="opacitymedium small">' . $langs->trans('SimpleQrBillHeaderHeightHelp') . '</span></td><td>';
print '<input type="text" class="width75" name="headerheight" value="' . dol_escape_htmltag(getDolGlobalString('SIMPLEQRBILL_HEADER_HEIGHT', '85')) . '"> mm';
print '</td></tr>';

print '<tr class="oddeven"><td>' . $langs->trans('SimpleQrBillCutLines') . '<br><span class="opacitymedium small">' . $langs->trans('SimpleQrBillCutLinesHelp') . '</span></td><td>';
print '<input type="checkbox" name="cutlines" value="1"' . (getDolGlobalInt('SIMPLEQRBILL_CUTLINES', 0) ? ' checked' : '') . '>';
print '</td></tr>';

print '</table></div>';
print '<div class="center"><input type="submit" class="button button-save" value="' . dol_escape_htmltag($langs->trans('Save')) . '"></div>';
print '</form>';

llxFooter();
$db->close();
