<?php
// Render test: builds a fake 2-page invoice, appends the slip in several variants, writes PDFs + payloads to TESTOUT.
// decode.py then checks that the QR code in each PDF decodes to the exact payload.
require __DIR__.'/bootstrap.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';
$pdf = pdf_getInstance(array(210, 297));
$pdf->setPrintHeader(false); $pdf->setPrintFooter(false); $pdf->SetAutoPageBreak(false); $pdf->SetMargins(0, 0, 0);
$pdf->AddPage();
$pdf->SetFillColor(60, 90, 160); $pdf->Rect(10, 10, 60, 28, 'F');
$pdf->SetFont('helvetica', 'B', 13); $pdf->Text(120, 10, 'Facture FA2601-0001');
$pdf->SetFont('helvetica', '', 9);
$pdf->Text(120, 17, 'Date facturation : 08.01.2027'); $pdf->Text(120, 21, "Date d'echeance : 07.02.2027");
$pdf->Text(10, 42, 'Exemple SA'); $pdf->Text(10, 46, 'Rue de la Gare 1'); $pdf->Text(10, 50, '1200 Geneve');
$pdf->Rect(118, 40, 82, 38); $pdf->Text(122, 45, 'Marie Modele'); $pdf->Text(122, 49, 'Route du Test 12'); $pdf->Text(122, 53, '1000 Lausanne');
$pdf->SetFont('helvetica', '', 10);
for ($i = 0; $i < 14; $i++) { $pdf->Text(12, 95 + $i * 10, "LIGNE-CORPS-$i  Produit exemple   12   34.50   414.00"); }
$pdf->Text(10, 280, 'FOOTER Exemple SA - CHE-000.000.000'); $pdf->Text(95, 288, '1/2');
$pdf->AddPage(); $pdf->Text(12, 30, 'PAGE-DEUX contenu suite'); $pdf->Text(95, 288, '2/2');
$base = TESTOUT.'/invoice.pdf';
$pdf->Output($base, 'F');

$d = array('iban' => T_IBAN, 'creditor' => t_creditor(), 'amount' => 428.0, 'currency' => 'CHF', 'debtor' => t_debtor(),
	'reftype' => 'SCOR', 'ref' => SimpleQrBill::creditorReference('FA2601-0001'), 'message' => 'Facture FA2601-0001', 'lang' => 'fr');
$variants = array();
$variants['v1_fr_scor'] = array($d, '85', '0');
$long = $d; $long['lang'] = 'de'; $long['debtor'] = null; $long['reftype'] = 'NON'; $long['ref'] = ''; $long['amount'] = 1234567.8; $long['message'] = 'Rechnung FA2601-0001';
$long['creditor']['name'] = "Association des amis du Petit Marche de l'Exemple Sarl & Cie"; $long['creditor']['street'] = 'Chemin de la Grande Fontaine du Test'; $long['creditor']['no'] = '18b';
$variants['v2_de_long_nodebtor_cutlines'] = array($long, '85', '1');
$it = $d; $it['lang'] = 'it'; $it['currency'] = 'EUR'; $it['amount'] = 0.05; $it['debtor'] = array('name' => "Cafe de l'Union - Muller & Sohne GmbH", 'street' => 'Hauptstrasse', 'no' => '12', 'zip' => '8001', 'town' => 'Zurich', 'country' => 'DE');
$variants['v3_it_eur_foreign_noheader'] = array($it, '0', '0');
foreach ($variants as $name => $v) {
	$TESTCONF['SIMPLEQRBILL_HEADER_HEIGHT'] = $v[1]; $TESTCONF['SIMPLEQRBILL_CUTLINES'] = $v[2];
	$f = TESTOUT.'/'.$name.'.pdf';
	copy($base, $f);
	SimpleQrBill::appendSlipPage($f, $v[0], 210, 297, array('title' => 'FA2601-0001'));
	file_put_contents(TESTOUT.'/'.$name.'.payload', SimpleQrBill::buildPayload($v[0]));
	echo "rendered $name\n";
}
