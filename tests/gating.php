<?php
// Tests of SimpleQrBill::prepare(): when is a slip added? Fictitious data only.
require __DIR__.'/bootstrap.php';
require_once DOL_DOCUMENT_ROOT.'/compta/bank/class/account.class.php';
class FDb { function prefix() { return 'xx_'; } function query($s) { return false; } function fetch_object($r) { return null; } }
class Inv { public $fk_account = 3; public $status = 1; public $type = 0; public $multicurrency_code = 'CHF'; public $ref = 'FA2601-0001'; public $remain = 100.0; public $thirdparty;
	function getRemainToPay($m = 0) { return $this->remain; } function fetch_thirdparty() { } }
$conf = new stdClass; $conf->currency = 'CHF'; $GLOBALS['conf'] = $conf;
$mysoc = new stdClass;
foreach (array('name' => 'Exemple SA', 'address' => 'Rue de la Gare 1', 'zip' => '1200', 'town' => 'Geneve', 'country_code' => 'CH') as $k => $v) { $mysoc->$k = $v; }
Account::$rows[3] = array('iban' => T_IBAN, 'label' => 'Compte test', 'owner_name' => '', 'owner_address' => '', 'owner_zip' => '', 'owner_town' => '', 'owner_country_id' => 0);
Account::$rows[4] = array('iban' => 'CH4431999123000889012', 'label' => 'QR', 'owner_name' => 'X', 'owner_address' => '', 'owner_zip' => '1', 'owner_town' => 'Y', 'owner_country_id' => 0);
Account::$rows[5] = array('iban' => '', 'label' => 'Sans IBAN', 'owner_name' => '', 'owner_address' => '', 'owner_zip' => '', 'owner_town' => '', 'owner_country_id' => 0);
// Dolibarr 19 only knows "proprio" for the holder name
Account::$rows[6] = array('iban' => T_IBAN, 'label' => 'v19', 'proprio' => 'Titulaire Test', 'owner_address' => 'Rue du Lac 5', 'owner_zip' => '1201', 'owner_town' => 'Geneve', 'owner_country_id' => 0);
$tp = new stdClass; $tp->name = 'Marie Modele'; $tp->address = 'Route du Test 12'; $tp->zip = '1000'; $tp->town = 'Lausanne'; $tp->country_code = 'CH';
function inv($o = array()) { global $tp; $i = new Inv; $i->thirdparty = $tp; foreach ($o as $k => $v) { $i->$k = $v; } return $i; }
function thr($f) { try { $f(); return false; } catch (RuntimeException $e) { return $e->getMessage(); } }
$db = new FDb;
$TESTCONF['SIMPLEQRBILL_ACCOUNTS'] = '3,4,5,6';
$d = SimpleQrBill::prepare($db, inv(), $mysoc, 'fr_CH');
ok('configured account => data', is_array($d) && $d['amount'] == 100.0 && $d['ref'] === SimpleQrBill::creditorReference('FA2601-0001'));
ok('creditor = company when account has no holder', $d['creditor']['name'] === 'Exemple SA' && $d['creditor']['street'] === 'Rue de la Gare' && $d['creditor']['no'] === '1');
ok('debtor split', $d['debtor']['street'] === 'Route du Test' && $d['debtor']['no'] === '12');
ok('message = invoice ref', $d['message'] === 'Facture FA2601-0001');
ok('language fr', $d['lang'] === 'fr');
ok('account not configured => null', SimpleQrBill::prepare($db, inv(array('fk_account' => 9)), $mysoc, 'fr_FR') === null);
ok('no account on invoice => null', SimpleQrBill::prepare($db, inv(array('fk_account' => 0)), $mysoc, 'fr_FR') === null);
ok('draft => null', SimpleQrBill::prepare($db, inv(array('status' => 0)), $mysoc, 'fr_FR') === null);
ok('credit note => null', SimpleQrBill::prepare($db, inv(array('type' => 2)), $mysoc, 'fr_FR') === null);
ok('paid invoice => null', SimpleQrBill::prepare($db, inv(array('remain' => 0.0)), $mysoc, 'fr_FR') === null);
ok('remaining amount used (partial payment)', SimpleQrBill::prepare($db, inv(array('remain' => 57.35)), $mysoc, 'fr_FR')['amount'] == 57.35);
$m = thr(function () use ($db, $mysoc) { SimpleQrBill::prepare($db, inv(array('fk_account' => 5)), $mysoc, 'fr'); });
ok('missing IBAN => explicit error', $m !== false && strpos($m, 'IBAN') !== false);
$m = thr(function () use ($db, $mysoc) { SimpleQrBill::prepare($db, inv(array('multicurrency_code' => 'USD')), $mysoc, 'fr'); });
ok('USD => explicit error', $m !== false);
$d = SimpleQrBill::prepare($db, inv(array('fk_account' => 6)), $mysoc, 'fr');
ok('holder name from "proprio" (Dolibarr 19)', $d['creditor']['name'] === 'Titulaire Test' && $d['creditor']['zip'] === '1201');
$TESTCONF['SIMPLEQRBILL_ACCOUNTS'] = '';
ok('no account configured => inactive by default', SimpleQrBill::prepare($db, inv(), $mysoc, 'fr') === null);
$TESTCONF['SIMPLEQRBILL_ACCOUNTS'] = '3'; $TESTCONF['SIMPLEQRBILL_REFTYPE'] = 'NON';
$d = SimpleQrBill::prepare($db, inv(), $mysoc, 'de_CH');
ok('NON + German', $d['reftype'] === 'NON' && $d['ref'] === '' && $d['lang'] === 'de' && $d['message'] === 'Rechnung FA2601-0001');
$tp2 = clone $tp; $tp2->zip = '';
$d = SimpleQrBill::prepare($db, inv(array('thirdparty' => $tp2)), $mysoc, 'fr');
ok('customer without zip => no debtor', $d['debtor'] === null);
exit($fail ? 1 : 0);
