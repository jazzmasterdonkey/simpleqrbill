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
 * \file       class/simpleqrbill.class.php
 * \brief      Swiss QR-bill (payment part + receipt) generator, without any external library.
 *
 * Standard followed: Swiss Implementation Guidelines QR-bill v2.3/2.4 (structured addresses only,
 * address type "S"), regular IBAN with creditor reference (SCOR) or no reference (NON).
 * Layout measured on a real QR-bill PDF (all coordinates in mm, relative to the top left corner of the
 * 210 x 105 mm payment slip).
 */
class SimpleQrBill
{
	/** @var string[][] Labels imposed by the standard, per language */
	protected static $labels = array(
		'fr' => array('receipt' => 'Récépissé', 'payment' => 'Section paiement', 'account' => 'Compte / Payable à',
			'reference' => 'Référence', 'additional' => 'Informations supplémentaires', 'payableby' => 'Payable par',
			'payablebyname' => 'Payable par (nom/adresse)', 'currency' => 'Monnaie', 'amount' => 'Montant',
			'acceptance' => 'Point de dépôt', 'separate' => 'À détacher avant le versement', 'invoice' => 'Facture'),
		'de' => array('receipt' => 'Empfangsschein', 'payment' => 'Zahlteil', 'account' => 'Konto / Zahlbar an',
			'reference' => 'Referenz', 'additional' => 'Zusätzliche Informationen', 'payableby' => 'Zahlbar durch',
			'payablebyname' => 'Zahlbar durch (Name/Adresse)', 'currency' => 'Währung', 'amount' => 'Betrag',
			'acceptance' => 'Annahmestelle', 'separate' => 'Vor der Einzahlung abzutrennen', 'invoice' => 'Rechnung'),
		'it' => array('receipt' => 'Ricevuta', 'payment' => 'Sezione pagamento', 'account' => 'Conto / Pagabile a',
			'reference' => 'Riferimento', 'additional' => 'Informazioni supplementari', 'payableby' => 'Pagabile da',
			'payablebyname' => 'Pagabile da (nome/indirizzo)', 'currency' => 'Valuta', 'amount' => 'Importo',
			'acceptance' => 'Punto di accettazione', 'separate' => 'Da staccare prima del versamento', 'invoice' => 'Fattura'),
		'en' => array('receipt' => 'Receipt', 'payment' => 'Payment part', 'account' => 'Account / Payable to',
			'reference' => 'Reference', 'additional' => 'Additional information', 'payableby' => 'Payable by',
			'payablebyname' => 'Payable by (name/address)', 'currency' => 'Currency', 'amount' => 'Amount',
			'acceptance' => 'Acceptance point', 'separate' => 'Separate before paying in', 'invoice' => 'Invoice'),
	);

	/** Calibrated on TCPDF 6.x: Text() puts the baseline one font size (in mm) below the given y; value = 25.4 / 72 */
	const TEXT_ASCENT = 0.3528;

	// ------------------------------------------------------------------------------------------------
	// Data helpers
	// ------------------------------------------------------------------------------------------------

	/**
	 * Language of the slip (fr, de, it, en) from a Dolibarr language code such as fr_CH.
	 *
	 * @param  string $code Language code
	 * @return string
	 */
	public static function lang($code)
	{
		$c = dol_strtolower(dol_substr((string) $code, 0, 2));
		return isset(self::$labels[$c]) ? $c : 'en';
	}

	/**
	 * Message in the language of the user (langs/xx_XX/simpleqrbill.lang).
	 *
	 * @param  string $key   Translation key
	 * @param  string $param Value of %s
	 * @return string
	 */
	public static function msg($key, $param = '')
	{
		global $langs;
		if (!is_object($langs)) {
			return trim($key . ' ' . $param);
		}
		$langs->load('simpleqrbill@simpleqrbill');
		return $langs->transnoentitiesnoconv($key, $param);
	}

	/**
	 * Keep only characters allowed in a Swiss QR code and cut to $max characters.
	 *
	 * @param  string $s   Text
	 * @param  int    $max Max length
	 * @return string
	 */
	public static function clean($s, $max)
	{
		$s = (string) $s;
		$s = strtr($s, array("\xE2\x80\x99" => "'", "\xE2\x80\x98" => "'", "\xE2\x80\x9C" => '"', "\xE2\x80\x9D" => '"',
			"\xE2\x80\x93" => '-', "\xE2\x80\x94" => '-', "\xE2\x80\xA6" => '...', "\xC2\xA0" => ' '));
		$s = preg_replace('/[\r\n\t]+/', ' ', $s);
		$t = preg_replace('/[^\x{0020}-\x{007E}\x{00A0}-\x{017F}\x{0218}-\x{021B}\x{20AC}]/u', '', (string) $s);
		if ($t === null) {
			$t = preg_replace('/[^\x20-\x7E]/', '', $s);
		}
		$t = trim(preg_replace('/ {2,}/', ' ', $t));
		return dol_substr($t, 0, $max, 'UTF-8');
	}

	/**
	 * Modulo 97 of a (long) decimal string.
	 *
	 * @param  string $num Digits only
	 * @return int
	 */
	protected static function mod97($num)
	{
		$r = 0;
		foreach (str_split($num, 7) as $chunk) {
			$r = (int) ($r . $chunk) % 97;
		}
		return $r;
	}

	/**
	 * @param  string $iban IBAN, with or without spaces
	 * @return string Upper case, no spaces
	 */
	public static function normalizeIban($iban)
	{
		return dol_strtoupper(preg_replace('/\s+/', '', (string) $iban));
	}

	/**
	 * Valid Swiss/Liechtenstein IBAN (21 characters, modulo 97 check).
	 *
	 * @param  string $iban IBAN
	 * @return bool
	 */
	public static function isValidSwissIban($iban)
	{
		$iban = self::normalizeIban($iban);
		if (!preg_match('/^(CH|LI)\d{2}[0-9A-Z]{17}$/', $iban)) {
			return false;
		}
		$s = dol_substr($iban, 4) . dol_substr($iban, 0, 4);
		$num = '';
		foreach (str_split($s) as $c) {
			$num .= ctype_digit($c) ? $c : (string) (ord($c) - 55);
		}
		return self::mod97($num) === 1;
	}

	/**
	 * QR-IBAN: institution identifier (characters 5 to 9) between 30000 and 31999.
	 *
	 * @param  string $iban IBAN
	 * @return bool
	 */
	public static function isQrIban($iban)
	{
		$iid = (int) dol_substr(self::normalizeIban($iban), 4, 5);
		return $iid >= 30000 && $iid <= 31999;
	}

	/**
	 * ISO 11649 creditor reference (RF...) built from an invoice reference.
	 * Only letters and digits are kept; if longer than 21 characters, the last 21 are used.
	 *
	 * @param  string $ref Invoice reference
	 * @return string "RF" + 2 check digits + reference, or '' if nothing usable
	 */
	public static function creditorReference($ref)
	{
		$ref = dol_strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $ref));
		if ($ref === '') {
			return '';
		}
		$ref = dol_substr($ref, -21);
		$num = '';
		foreach (str_split($ref . 'RF00') as $c) {
			$num .= ctype_digit($c) ? $c : (string) (ord($c) - 55);
		}
		return 'RF' . sprintf('%02d', 98 - self::mod97($num)) . $ref;
	}

	/**
	 * Split a postal address line into street and building number ("Rue du Lac 18" => array("Rue du Lac", "18")).
	 *
	 * @param  string $address Address, possibly multi-line
	 * @return string[] array(street, number)
	 */
	public static function splitStreet($address)
	{
		$lines = preg_split('/\R/u', (string) $address);
		$lines = array_values(array_filter(array_map('trim', $lines), 'strlen'));
		if (!$lines) {
			return array('', '');
		}
		$re = '/^(.*\S)[\s,]+(\d+[A-Za-z]?(?:\s?[-\/]\s?\d+[A-Za-z]?)*)$/u';
		$pick = $lines[0];
		foreach ($lines as $l) {
			if (preg_match($re, $l)) {
				$pick = $l;
				break;
			}
		}
		if (preg_match($re, $pick, $m)) {
			return array($m[1], $m[2]);
		}
		return array($pick, '');
	}

	/**
	 * Build the text of the Swiss QR code.
	 *
	 * @param  array $d Data: iban, creditor(name,street,no,zip,town,country), amount, currency, debtor|null, reftype, ref, message
	 * @return string
	 * @throws InvalidArgumentException
	 */
	public static function buildPayload(array $d)
	{
		$iban = self::normalizeIban($d['iban']);
		if (!self::isValidSwissIban($iban)) {
			throw new InvalidArgumentException(self::msg('SimpleQrBillErrorIban', $iban));
		}
		if (self::isQrIban($iban)) {
			throw new InvalidArgumentException(self::msg('SimpleQrBillErrorQrIban'));
		}
		$c = $d['creditor'];
		$cn = self::clean($c['name'], 70);
		$cz = self::clean($c['zip'], 16);
		$ct = self::clean($c['town'], 35);
		$cc = dol_strtoupper(dol_substr(self::clean($c['country'], 2), 0, 2));
		if ($cn === '' || $cz === '' || $ct === '' || dol_strlen($cc) != 2) {
			throw new InvalidArgumentException(self::msg('SimpleQrBillErrorCreditor'));
		}
		if (!in_array($d['currency'], array('CHF', 'EUR'), true)) {
			throw new InvalidArgumentException(self::msg('SimpleQrBillErrorCurrency', $d['currency']));
		}
		$amount = round((float) $d['amount'], 2);
		if ($amount < 0.01 || $amount > 999999999.99) {
			throw new InvalidArgumentException(self::msg('SimpleQrBillErrorAmount', (string) $amount));
		}

		$L = array('SPC', '0200', '1', $iban, 'S', $cn, self::clean($c['street'], 70), self::clean($c['no'], 16), $cz, $ct, $cc);
		$L = array_merge($L, array_fill(0, 7, ''));	// ultimate creditor: must stay empty
		$L[] = number_format($amount, 2, '.', '');
		$L[] = $d['currency'];

		$db = $d['debtor'];
		if (!empty($db)) {
			$dn = self::clean($db['name'], 70);
			$dz = self::clean($db['zip'], 16);
			$dt = self::clean($db['town'], 35);
			$dc = dol_strtoupper(dol_substr(self::clean($db['country'], 2), 0, 2));
			if ($dn !== '' && $dz !== '' && $dt !== '' && dol_strlen($dc) == 2) {
				array_push($L, 'S', $dn, self::clean($db['street'], 70), self::clean($db['no'], 16), $dz, $dt, $dc);
			} else {
				$db = null;
			}
		}
		if (empty($db)) {
			$L = array_merge($L, array_fill(0, 7, ''));
		}

		$L[] = $d['reftype'];
		$L[] = $d['reftype'] === 'NON' ? '' : $d['ref'];
		$L[] = self::clean($d['message'], 140);
		$L[] = 'EPD';
		$payload = implode("\n", $L);
		if (strlen($payload) > 997) {	// limit of the QR code, in bytes
			throw new InvalidArgumentException(self::msg('SimpleQrBillErrorPayloadTooLong'));
		}
		return $payload;
	}

	// ------------------------------------------------------------------------------------------------
	// Drawing
	// ------------------------------------------------------------------------------------------------

	/**
	 * Print a text whose baseline is at $base.
	 *
	 * @param  TCPDF  $pdf   PDF object
	 * @param  float  $x     Left (mm), or right when $align is R
	 * @param  float  $base  Baseline (mm)
	 * @param  string $s     Text
	 * @param  float  $size  Font size (pt)
	 * @param  bool   $bold  Bold
	 * @param  string $align L or R
	 * @return void
	 */
	protected static function txt($pdf, $x, $base, $s, $size, $bold, $align = 'L')
	{
		$pdf->SetFont('helvetica', $bold ? 'B' : '', $size);
		if ($align == 'R') {
			$x -= $pdf->GetStringWidth($s);
		}
		$pdf->Text($x, $base - self::TEXT_ASCENT * $size, $s);
	}

	/**
	 * Wrap a text on a given width (mm).
	 *
	 * @param  TCPDF  $pdf   PDF object
	 * @param  string $s     Text
	 * @param  float  $width Width (mm)
	 * @param  float  $size  Font size (pt)
	 * @return string[]
	 */
	protected static function wrap($pdf, $s, $width, $size)
	{
		$pdf->SetFont('helvetica', '', $size);
		$out = array();
		$cur = '';
		foreach (preg_split('/ +/', trim($s)) as $w) {
			$try = $cur === '' ? $w : $cur . ' ' . $w;
			if ($cur !== '' && $pdf->GetStringWidth($try) > $width) {
				$out[] = $cur;
				$cur = $w;
			} else {
				$cur = $try;
			}
		}
		if ($cur !== '') {
			$out[] = $cur;
		}
		return $out ? $out : array('');
	}

	/**
	 * Address lines of a creditor or debtor (street and number, then zip and town).
	 *
	 * @param  array    $a Address: street, no, zip, town, country
	 * @return string[]
	 */
	protected static function addressLines($a)
	{
		$lines = array(trim($a['street'] . ' ' . $a['no']));
		$zip = ($a['country'] != 'CH' && $a['country'] != 'LI' ? $a['country'] . '-' : '') . $a['zip'];
		$lines[] = trim($zip . ' ' . $a['town']);
		return array_values(array_filter($lines, 'strlen'));
	}

	/**
	 * Lines of the "info" blocks.
	 *
	 * @param  array    $d              Data (see buildPayload())
	 * @param  string[] $t              Labels in the language of the slip
	 * @param  bool     $withAdditional With the additional information
	 * @return array[] list of array(heading, lines|null, box)
	 */
	protected static function blocks($d, $t, $withAdditional)
	{
		$c = $d['creditor'];
		$b = array();
		$b[] = array($t['account'], array_merge(array(trim(chunk_split(self::normalizeIban($d['iban']), 4, ' '))), array($c['name']), self::addressLines($c)), false);
		if ($d['reftype'] !== 'NON' && $d['ref'] !== '') {
			$b[] = array($t['reference'], array(trim(chunk_split($d['ref'], 4, ' '))), false);
		}
		if ($withAdditional && trim($d['message']) !== '') {
			$b[] = array($t['additional'], array($d['message']), false);
		}
		if (!empty($d['debtor']) && $d['debtor']['name'] !== '' && $d['debtor']['zip'] !== '' && $d['debtor']['town'] !== '') {
			$db = $d['debtor'];
			$b[] = array($t['payableby'], array_merge(array($db['name']), self::addressLines($db)), false);
		} else {
			$b[] = array($t['payablebyname'], null, true);
		}
		return $b;
	}

	/**
	 * Draw the information blocks of the receipt or of the payment part.
	 *
	 * @param  TCPDF   $pdf    PDF object
	 * @param  float   $y0     Top of the slip on the page (mm)
	 * @param  float   $x      Left (mm)
	 * @param  float   $w      Width of the texts (mm)
	 * @param  float   $y      Baseline of the first heading, from the top of the slip (mm)
	 * @param  float   $hsize  Font size of the headings (pt)
	 * @param  float   $vsize  Font size of the values (pt)
	 * @param  float   $pitch  Line height (mm)
	 * @param  array[] $blocks Blocks (see blocks())
	 * @param  float   $boxw   Width of the empty box (mm)
	 * @param  float   $boxh   Height of the empty box (mm)
	 * @param  float   $ymax   Lowest position allowed (mm)
	 * @return void
	 */
	protected static function flow($pdf, $y0, $x, $w, $y, $hsize, $vsize, $pitch, $blocks, $boxw, $boxh, $ymax = 66.0)
	{
		foreach ($blocks as $b) {
			self::txt($pdf, $x, $y0 + $y, $b[0], $hsize, true);
			if ($b[2]) {
				// empty box to be filled by hand, with corner marks
				$boxh = max(8.0, min($boxh, $ymax - $y - 1.0));	// never run into the amount area
				$bx = $x;
				$by = $y0 + $y + 1.0;
				$m = 3.0;
				$pdf->SetLineStyle(array('width' => 0.25, 'cap' => 'butt', 'color' => array(0, 0, 0), 'dash' => 0));
				foreach (array(array($bx, $by, 1, 1), array($bx + $boxw, $by, -1, 1), array($bx, $by + $boxh, 1, -1), array($bx + $boxw, $by + $boxh, -1, -1)) as $k) {
					$pdf->Line($k[0], $k[1], $k[0] + $m * $k[2], $k[1]);
					$pdf->Line($k[0], $k[1], $k[0], $k[1] + $m * $k[3]);
				}
				$y += 1.0 + $boxh;
				continue;
			}
			foreach ($b[1] as $ln) {
				foreach (self::wrap($pdf, $ln, $w, $vsize) as $wl) {
					$y += $pitch;
					self::txt($pdf, $x, $y0 + $y, $wl, $vsize, false);
				}
			}
			$y += 2 * $pitch;
		}
	}

	/**
	 * Draw the payment slip (receipt + payment part) in the bottom 105 mm of the current page.
	 *
	 * @param TCPDF  $pdf       PDF object, current page = last page
	 * @param float  $y0        Top of the slip on the page (mm), normally page height - 105
	 * @param array  $d         Data (see buildPayload())
	 * @param string $lang      fr|de|it|en
	 * @param bool   $cutlines  Draw dashed cut lines and scissors
	 * @return void
	 */
	public static function drawSlip($pdf, $y0, array $d, $lang, $cutlines = false)
	{
		$t = self::$labels[isset(self::$labels[$lang]) ? $lang : 'en'];
		$payload = self::buildPayload($d);
		$pdf->SetAutoPageBreak(false, 0);
		$pdf->setCellPaddings(0, 0, 0, 0);
		$pdf->SetTextColor(0, 0, 0);
		$pdf->SetDrawColor(0, 0, 0);
		$pdf->SetFillColor(0, 0, 0);

		// Titles
		self::txt($pdf, 5, $y0 + 8.11, $t['receipt'], 11, true);
		self::txt($pdf, 67, $y0 + 8.11, $t['payment'], 11, true);

		// Receipt (62 mm), 52 mm of content
		self::flow($pdf, $y0, 5, 52, 13.72, 6, 8, 3.175, self::blocks($d, $t, false), 52, 20, 67.0);
		self::txt($pdf, 5, $y0 + 69.72, $t['currency'], 6, true);
		self::txt($pdf, 17, $y0 + 69.72, $t['amount'], 6, true);
		self::txt($pdf, 5, $y0 + 73.55, $d['currency'], 8, false);
		self::txt($pdf, 17, $y0 + 73.55, number_format(round((float) $d['amount'], 2), 2, '.', ' '), 8, false);
		self::txt($pdf, 57, $y0 + 83.72, $t['acceptance'], 6, true, 'R');

		// Payment part (148 mm): QR code 46 x 46 mm at (67, 17)
		$style = array('border' => 0, 'padding' => 0, 'fgcolor' => array(0, 0, 0), 'bgcolor' => false, 'module_width' => 1, 'module_height' => 1);
		$pdf->write2DBarcode($payload, 'QRCODE,M', 67, $y0 + 17, 46, 46, $style, 'N');
		// Swiss cross: black square 6 x 6 mm with a white cross, centred on the code
		$cx = 90;
		$cy = $y0 + 40;
		$pdf->SetFillColor(0, 0, 0);
		$pdf->Rect($cx - 3, $cy - 3, 6, 6, 'F');
		$pdf->Polygon(array($cx - 0.58, $cy + 1.94, $cx + 0.58, $cy + 1.94, $cx + 0.58, $cy + 0.58, $cx + 1.94, $cy + 0.58,
			$cx + 1.94, $cy - 0.58, $cx + 0.58, $cy - 0.58, $cx + 0.58, $cy - 1.94, $cx - 0.58, $cy - 1.94,
			$cx - 0.58, $cy - 0.58, $cx - 1.94, $cy - 0.58, $cx - 1.94, $cy + 0.58, $cx - 0.58, $cy + 0.58), 'F', array(), array(255, 255, 255));
		$pdf->SetFillColor(0, 0, 0);

		self::txt($pdf, 67, $y0 + 70.25, $t['currency'], 8, true);
		self::txt($pdf, 82, $y0 + 70.25, $t['amount'], 8, true);
		self::txt($pdf, 67, $y0 + 74.89, $d['currency'], 10, false);
		self::txt($pdf, 82, $y0 + 74.89, number_format(round((float) $d['amount'], 2), 2, '.', ' '), 10, false);

		// Right column (87 mm)
		self::flow($pdf, $y0, 118, 87, 7.25, 8, 10, 3.88, self::blocks($d, $t, true), 65, 25, 92.0);

		if ($cutlines) {
			$pdf->SetLineStyle(array('width' => 0.2, 'cap' => 'butt', 'color' => array(0, 0, 0), 'dash' => '2,2'));
			$pdf->Line(0, $y0, 210, $y0);
			$pdf->Line(62, $y0, 62, $y0 + 105);
			$pdf->SetLineStyle(array('width' => 0.2, 'color' => array(0, 0, 0), 'dash' => 0));
			self::txt($pdf, 105, $y0 - 1.2, $t['separate'], 7, false, 'L');
		}
	}

	// ------------------------------------------------------------------------------------------------
	// Dolibarr glue
	// ------------------------------------------------------------------------------------------------

	/**
	 * Prepare the data of the QR-bill for an invoice.
	 *
	 * @param  DoliDB   $db          Database
	 * @param  Facture  $inv         Invoice
	 * @param  Societe  $mysoc       Own company
	 * @param  string   $langcode    Language code of the document
	 * @return array|null            Data, or null if no QR page has to be added for this invoice
	 * @throws RuntimeException      If a QR page is expected but cannot be built
	 */
	public static function prepare($db, $inv, $mysoc, $langcode)
	{
		global $conf;

		$accounts = array_filter(array_map('intval', explode(',', getDolGlobalString('SIMPLEQRBILL_ACCOUNTS'))));
		if (empty($accounts) || empty($inv->fk_account) || !in_array((int) $inv->fk_account, $accounts, true)) {
			return null;
		}
		$status = isset($inv->status) ? $inv->status : (isset($inv->statut) ? $inv->statut : 0);
		if ((int) $status === 0 || (int) $inv->type === 2) {	// draft or credit note
			return null;
		}
		$cur = !empty($inv->multicurrency_code) ? $inv->multicurrency_code : $conf->currency;
		$multi = ($cur != $conf->currency);
		$remain = (float) $inv->getRemainToPay($multi ? 1 : 0);
		if ($remain < 0.01) {	// already paid
			return null;
		}
		if (!in_array($cur, array('CHF', 'EUR'), true)) {
			throw new RuntimeException(self::msg('SimpleQrBillErrorCurrency', $cur));
		}

		require_once DOL_DOCUMENT_ROOT . '/compta/bank/class/account.class.php';
		$acc = new Account($db);
		if ($acc->fetch((int) $inv->fk_account) <= 0) {
			throw new RuntimeException(self::msg('SimpleQrBillErrorAccountNotFound'));
		}
		$iban = self::normalizeIban($acc->iban);
		if (!self::isValidSwissIban($iban)) {
			throw new RuntimeException(self::msg('SimpleQrBillErrorAccountIban', $acc->label));
		}

		// Creditor = account holder if filled in, else own company
		$cred = null;
		$ownername = !empty($acc->owner_name) ? $acc->owner_name : (!empty($acc->proprio) ? $acc->proprio : '');
		if (trim((string) $ownername) !== '' && trim((string) $acc->owner_zip) !== '' && trim((string) $acc->owner_town) !== '') {
			list($street, $no) = self::splitStreet($acc->owner_address);
			$cc = '';
			if ((int) $acc->owner_country_id > 0) {
				$resql = $db->query("SELECT code FROM " . $db->prefix() . "c_country WHERE rowid = " . ((int) $acc->owner_country_id));
				if ($resql && ($o = $db->fetch_object($resql))) {
					$cc = $o->code;
				}
			}
			$cred = array('name' => $ownername, 'street' => $street, 'no' => $no, 'zip' => $acc->owner_zip,
				'town' => $acc->owner_town, 'country' => $cc !== '' ? $cc : ($mysoc->country_code ? $mysoc->country_code : 'CH'));
		} else {
			list($street, $no) = self::splitStreet($mysoc->address);
			$cred = array('name' => $mysoc->name, 'street' => $street, 'no' => $no, 'zip' => $mysoc->zip,
				'town' => $mysoc->town, 'country' => $mysoc->country_code ? $mysoc->country_code : 'CH');
		}

		// Debtor = customer (omitted, so the box stays empty, if the address is incomplete)
		if (empty($inv->thirdparty) || !is_object($inv->thirdparty)) {
			$inv->fetch_thirdparty();
		}
		$tp = $inv->thirdparty;
		$debtor = null;
		if (is_object($tp) && trim((string) $tp->name) !== '' && trim((string) $tp->zip) !== '' && trim((string) $tp->town) !== '' && trim((string) $tp->country_code) !== '') {
			list($street, $no) = self::splitStreet($tp->address);
			$debtor = array('name' => $tp->name, 'street' => $street, 'no' => $no, 'zip' => $tp->zip, 'town' => $tp->town, 'country' => $tp->country_code);
		}

		$lang = self::lang($langcode);
		$reftype = getDolGlobalString('SIMPLEQRBILL_REFTYPE') === 'NON' ? 'NON' : 'SCOR';
		$ref = '';
		if ($reftype === 'SCOR') {
			$ref = self::creditorReference($inv->ref);
			if ($ref === '') {
				$reftype = 'NON';
			}
		}
		$message = '';
		if ($reftype === 'NON' || getDolGlobalInt('SIMPLEQRBILL_ADDINFO', 1)) {
			$message = self::$labels[$lang]['invoice'] . ' ' . $inv->ref;
		}

		$d = array('iban' => $iban, 'creditor' => $cred, 'amount' => $remain, 'currency' => $cur, 'debtor' => $debtor,
			'reftype' => $reftype, 'ref' => $ref, 'message' => $message, 'lang' => $lang);
		$d['debtor'] = $debtor;
		return $d;
	}

	/**
	 * Add the QR-bill page at the end of an invoice PDF. The page repeats the header of page 1 of the invoice.
	 *
	 * @param  string $file    Full path of the invoice PDF (rewritten)
	 * @param  array  $d       Data from prepare()
	 * @param  float  $pageW   Page width in mm (must be 210)
	 * @param  float  $pageH   Page height in mm
	 * @param  array  $meta    title, subject, author
	 * @return void
	 * @throws RuntimeException
	 */
	public static function appendSlipPage($file, array $d, $pageW, $pageH, array $meta = array())
	{
		require_once DOL_DOCUMENT_ROOT . '/core/lib/pdf.lib.php';
		require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';

		if (abs($pageW - 210) > 0.5 || $pageH < 150) {
			throw new RuntimeException(self::msg('SimpleQrBillErrorPageFormat'));
		}
		if (!is_readable($file)) {
			throw new RuntimeException(self::msg('SimpleQrBillErrorPdfNotFound'));
		}
		$pdf = pdf_getInstance(array($pageW, $pageH));
		if (!method_exists($pdf, 'setSourceFile')) {
			throw new RuntimeException(self::msg('SimpleQrBillErrorTcpdi'));
		}
		$pdf->setPrintHeader(false);
		$pdf->setPrintFooter(false);
		$pdf->SetAutoPageBreak(false);
		$pdf->SetMargins(0, 0, 0);
		$pdf->SetCreator('Dolibarr' . (defined('DOL_VERSION') ? ' ' . DOL_VERSION : ''));
		if (!empty($meta['title'])) {
			$pdf->SetTitle($meta['title']);
		}
		if (!empty($meta['subject'])) {
			$pdf->SetSubject($meta['subject']);
		}
		if (!empty($meta['author'])) {
			$pdf->SetAuthor($meta['author']);
		}

		$n = $pdf->setSourceFile($file);
		if ($n < 1) {
			throw new RuntimeException(self::msg('SimpleQrBillErrorPdfEmpty'));
		}
		for ($i = 1; $i <= $n; $i++) {
			$pdf->AddPage();
			$pdf->useTemplate($pdf->importPage($i));
		}

		// QR page: header of page 1 (clipped), then the slip at the bottom
		$pdf->AddPage();
		$headerH = (float) getDolGlobalString('SIMPLEQRBILL_HEADER_HEIGHT', '85');
		if ($headerH > 0) {
			$pdf->StartTransform();
			$pdf->Rect(0, 0, $pageW, min($headerH, $pageH - 110), 'CNZ');
			$pdf->useTemplate($pdf->importPage(1));
			$pdf->StopTransform();
		}
		self::drawSlip($pdf, $pageH - 105, $d, $d['lang'], (bool) getDolGlobalInt('SIMPLEQRBILL_CUTLINES', 0));

		$tmp = $file . '.qrbill.tmp';
		$pdf->Output($tmp, 'F');
		if (!dol_is_file($tmp) || dol_filesize($tmp) < 500) {
			dol_delete_file($tmp, 1, 1, 1);
			throw new RuntimeException(self::msg('SimpleQrBillErrorPdfWrite'));
		}
		if (!dol_move($tmp, $file, '0', 1, 0, 0)) {
			dol_copy($tmp, $file, '0', 1);
			dol_delete_file($tmp, 1, 1, 1);
		}
		if (function_exists('dolChmod')) {
			dolChmod($file);
		}
	}
}
