<?php
// Unit tests: IBAN, creditor reference, addresses, charset, payload. Fictitious data only.
require __DIR__.'/bootstrap.php';
ok('valid sample IBAN', SimpleQrBill::isValidSwissIban(T_IBAN));
ok('altered IBAN is invalid', !SimpleQrBill::isValidSwissIban('CH93 0076 2011 6238 5295 8'));
ok('non-Swiss IBAN refused', !SimpleQrBill::isValidSwissIban('DE89370400440532013000'));
ok('QR-IBAN detected (SIX sample CH44 3199 9123 0008 8901 2)', SimpleQrBill::isQrIban('CH4431999123000889012') && SimpleQrBill::isValidSwissIban('CH4431999123000889012'));
ok('classic IBAN is not a QR-IBAN', !SimpleQrBill::isQrIban('CH9300762011623852957'));
ok('RF reference of FA2601-0001', SimpleQrBill::creditorReference('FA2601-0001') === 'RF78FA26010001');
ok('RF ISO 11649 example RF18 5390 0754 7034', SimpleQrBill::creditorReference('539007547034') === 'RF18539007547034');
ok('RF empty reference', SimpleQrBill::creditorReference('---') === '');
ok('RF keeps at most 21 characters', strlen(SimpleQrBill::creditorReference('ABCDEFGHIJKLMNOPQRSTUVWXYZ')) === 25);
ok('street + number', SimpleQrBill::splitStreet("Rte d'Exemple 104") === array("Rte d'Exemple", '104'));
ok('number with letter/dash', SimpleQrBill::splitStreet('Route de Test 12a-14') === array('Route de Test', '12a-14'));
ok('no number', SimpleQrBill::splitStreet('Chemin du Test') === array('Chemin du Test', ''));
ok('multi-line c/o', SimpleQrBill::splitStreet("c/o Dupont\nRue du Lac 5") === array('Rue du Lac', '5'));
ok('empty street', SimpleQrBill::splitStreet('') === array('', ''));
ok('typographic quotes + nbsp', SimpleQrBill::clean("L’Union\xC2\xA0Sàrl “X”", 70) === "L'Union Sàrl \"X\"");
ok('forbidden characters removed', SimpleQrBill::clean("Café 😀 日本 ok", 70) === 'Café ok');
ok('truncation', mb_strlen(SimpleQrBill::clean(str_repeat('é', 100), 70)) === 70);
ok('euro sign allowed', SimpleQrBill::clean('10 €', 70) === '10 €');
$base = array('iban' => 'CH9300762011623852957', 'creditor' => array('name' => 'A', 'street' => '', 'no' => '', 'zip' => '1200', 'town' => 'Geneve', 'country' => 'CH'),
	'amount' => 1234.5, 'currency' => 'CHF', 'debtor' => null, 'reftype' => 'NON', 'ref' => '', 'message' => 'Facture X', 'lang' => 'fr');
$l = explode("\n", SimpleQrBill::buildPayload($base));
ok('payload header SPC/0200/1', $l[0] === 'SPC' && $l[1] === '0200' && $l[2] === '1');
ok('payload has 31 lines, trailer EPD', count($l) === 31 && $l[30] === 'EPD');
ok('amount 1234.50', $l[18] === '1234.50');
ok('NON => empty reference', $l[27] === 'NON' && $l[28] === '');
ok('no debtor => 7 empty lines', implode('', array_slice($l, 20, 7)) === '');
foreach (array('qriban' => array('iban' => 'CH4431999123000889012'), 'usd' => array('currency' => 'USD'), 'zero' => array('amount' => 0.004),
	'noaddr' => array('creditor' => array('name' => 'A', 'street' => '', 'no' => '', 'zip' => '', 'town' => '', 'country' => 'CH'))) as $n => $o) {
	try { SimpleQrBill::buildPayload(array_merge($base, $o)); ok("refused: $n", false); } catch (InvalidArgumentException $e) { ok("refused: $n", true); }
}
$deb = array('name' => 'Client', 'street' => 'Rue 1', 'no' => '', 'zip' => '', 'town' => 'X', 'country' => 'CH');
$l = explode("\n", SimpleQrBill::buildPayload(array_merge($base, array('debtor' => $deb))));
ok('incomplete debtor omitted', $l[20] === '');
$m = array();
preg_match("/this->version = '([^']+)'/", file_get_contents(dirname(__DIR__).'/core/modules/modSimpleQrBill.class.php'), $m);
ok('VERSION file = version of the module descriptor', trim(file_get_contents(dirname(__DIR__).'/VERSION')) === $m[1]);
exit($fail ? 1 : 0);
