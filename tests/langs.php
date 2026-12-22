<?php
// Language files: same keys and placeholders everywhere, every key used in the code exists, and Dolibarr's own
// Translate class resolves de_CH -> de_DE and it_CH -> it_IT.
require __DIR__.'/bootstrap.php';
$root = dirname(__DIR__);
function readlang($code) {
	global $root;
	$t = array();
	foreach (file($root.'/langs/'.$code.'/simpleqrbill.lang', FILE_IGNORE_NEW_LINES) as $l) {
		if ($l === '' || $l[0] === '#') { continue; }
		list($k, $v) = explode(' = ', $l, 2);
		ok("$code: no duplicate or empty $k", !isset($t[$k]) && trim($v) !== '');
		$t[$k] = $v;
	}
	return $t;
}
$en = readlang('en_US');
foreach (array('fr_FR', 'de_DE', 'it_IT') as $code) {
	$t = readlang($code);
	ok("$code: same keys, same order as en_US", array_keys($t) === array_keys($en));
	foreach ($en as $k => $v) { ok("$code: placeholders of $k", isset($t[$k]) && substr_count($t[$k], '%s') === substr_count($v, '%s')); }
	$full[$code] = $t;
}
$ch = readlang('de_CH');
ok('de_CH: only known keys', !array_diff_key($ch, $en));
ok('de_CH: only differences with de_DE', !array_intersect_assoc($ch, $full['de_DE']));
ok('de_CH: never shows an eszett or German quotes', !preg_match('/[ß„“]/u', implode('', $ch + $full['de_DE'])));
$src = '';
foreach (array('admin/setup.php', 'class/actions_simpleqrbill.class.php', 'class/simpleqrbill.class.php', 'core/modules/modSimpleQrBill.class.php') as $f) { $src .= file_get_contents($root.'/'.$f); }
preg_match_all("/'((?:Module)?SimpleQrBill[A-Z]\w+)'/", $src, $m);
$used = array_unique($m[1]);
ok('every key used in the code exists', !array_diff($used, array_keys($en)));
ok('every key is used in the code', !array_diff(array_keys($en), $used));

// Real Dolibarr resolution, module placed in a "custom" folder
function isModEnabled($m) { return false; }
function dol_osencode($s) { return $s; }
if (!defined('LOG_DEBUG')) { define('LOG_DEBUG', 7); }
require getenv('DOLIBARR_SRC').'/htdocs/core/class/translate.class.php';
$custom = TESTOUT.'/custom';
@mkdir($custom, 0777, true);
@symlink($root, $custom.'/simpleqrbill');
$conf = new stdClass; $conf->global = new stdClass; $conf->file = new stdClass; $conf->file->character_set_client = 'UTF-8'; $conf->file->dol_document_root = array();
$db = null;
function tr($code) { global $conf, $custom; $l = new Translate('', $conf); $l->dir = array($custom); $l->setDefaultLang($code); return $l; }
foreach (array('de_CH' => 'Das Konto «X» hat keine gültige Schweizer IBAN', 'de_DE' => 'Das Konto „X“ hat keine gültige Schweizer IBAN', 'de_AT' => 'Das Konto „X“ hat keine gültige Schweizer IBAN',
	'it_IT' => 'Il conto «X» non ha un IBAN svizzero valido', 'it_CH' => 'Il conto «X» non ha un IBAN svizzero valido', 'fr_CH' => "Le compte « X » n'a pas d'IBAN suisse valide", 'es_ES' => 'Account "X" has no valid Swiss IBAN') as $code => $exp) {
	$langs = tr($code);
	ok("message in $code", SimpleQrBill::msg('SimpleQrBillErrorAccountIban', 'X') === $exp);
}
$langs = tr('de_CH'); $langs->load('simpleqrbill@simpleqrbill');
ok('de_CH completed by de_DE', $langs->transnoentitiesnoconv('SimpleQrBillNoIban') === 'keine IBAN');
exit($fail ? 1 : 0);
