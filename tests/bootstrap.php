<?php
/*
 * Test bootstrap (not part of the release zip).
 * Needs a Dolibarr source tree for TCPDF/TCPDI: DOLIBARR_SRC=/path/to/dolibarr (folder containing htdocs/).
 * No Dolibarr install, database or real data is used: everything is stubbed with fictitious values.
 */
$src = getenv('DOLIBARR_SRC');
if (!$src || !is_dir($src.'/htdocs/includes/tecnickcom/tcpdf')) {
	fwrite(STDERR, "Set DOLIBARR_SRC to a Dolibarr source tree (folder containing htdocs/)\n");
	exit(2);
}
define('DOL_DOCUMENT_ROOT', __DIR__.'/stubs');
define('TCPDF_PATH', $src.'/htdocs/includes/tecnickcom/tcpdf/');
define('TCPDI_PATH', $src.'/htdocs/includes/tcpdi/');
define('TESTOUT', getenv('TESTOUT') ?: sys_get_temp_dir().'/simpleqrbill-tests');
@mkdir(TESTOUT, 0777, true);
$TESTCONF = array();
function getDolGlobalString($k, $d = '') { global $TESTCONF; return isset($TESTCONF[$k]) ? (string) $TESTCONF[$k] : $d; }
function getDolGlobalInt($k, $d = 0) { global $TESTCONF; return isset($TESTCONF[$k]) ? (int) $TESTCONF[$k] : $d; }
function dol_syslog($m, $l = 0) { }
function dolChmod($f) { }
function dol_substr($s, $start, $length = null, $enc = 'UTF-8') { return mb_substr($s, $start, $length, $enc ?: 'UTF-8'); }
function dol_strlen($s, $enc = 'UTF-8') { return mb_strlen($s, $enc); }
function dol_strtolower($s) { return mb_strtolower($s, 'UTF-8'); }
function dol_strtoupper($s) { return mb_strtoupper($s, 'UTF-8'); }
require dirname(__DIR__).'/class/simpleqrbill.class.php';

// Fictitious data (official sample IBAN of the SIX / ISO 13616 documentation)
define('T_IBAN', 'CH93 0076 2011 6238 5295 7');
function t_creditor() { return array('name' => 'Exemple SA', 'street' => 'Rue de la Gare', 'no' => '1', 'zip' => '1200', 'town' => 'Geneve', 'country' => 'CH'); }
function t_debtor() { return array('name' => 'Marie Modele', 'street' => 'Route du Test', 'no' => '12', 'zip' => '1000', 'town' => 'Lausanne', 'country' => 'CH'); }
$fail = 0;
function ok($n, $c) { global $fail; echo ($c ? 'PASS ' : 'FAIL ').$n."\n"; if (!$c) { $fail++; } }
