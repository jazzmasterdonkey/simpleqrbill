# SimpleQrBill

Dolibarr module that appends a **Swiss QR-bill** (receipt + payment part with Swiss QR code) to invoice PDFs, using a **regular IBAN**.
No QR-IBAN / QR account needed, no external library (self-contained), licensed GPL-3.0-or-later.

*Français : voir [README-fr_FR.md](README-fr_FR.md).*

## How it works
When an invoice PDF is generated and the **bank account of the invoice** is one of those selected in the module setup, a last page is added:
the header of the invoice (page 1: logo, addresses, number, dates), then, at the bottom, the QR-bill (210 x 105 mm).

- Creditor = holder of the bank account (name + address entered on the account) or, if empty, your company.
- Debtor = the customer (empty box to fill in by hand if his address is incomplete).
- Reference = ISO 11649 creditor reference (`RF..`, type SCOR) built from the invoice number, or none (type NON).
- Amount = remaining amount to pay, CHF or EUR. Nothing is added to drafts, credit notes and paid invoices.
- Structured addresses only (type S), as required since November 2025. Slip texts in fr / de / it / en (language of the PDF).

## Install
1. Copy the `simpleqrbill` folder into `htdocs/custom/` (or unzip a release `module_simpleqrbill-x.y.z.zip` there).
2. Enable the module, open its setup, tick the bank account(s).
3. The bank account needs a valid Swiss/Liechtenstein IBAN and must be selected on the invoice.

Disable the core experimental option `INVOICE_ADD_SWISS_QR_CODE` if it was on. After a module update: disable, then enable again.

### Settings
- **Header height** (mm, default 85): top part of page 1 repeated on the QR page. It must cover the addresses and stop before the lines table (adjust to your PDF template).
- **Reference type**: SCOR (`RF..`) or none. **Additional information**: adds "Invoice <ref>". **Cut lines**: dotted separators.
- Optional: create the constant `SIMPLEQRBILL_FAMILY` (e.g. `MyCompany`) to list the module in your own section of the module list (default: *Financial*).

## Compatibility and testing
- Needs Dolibarr 19 or later, PHP 7.4+, TCPDI enabled (`MAIN_DISABLE_TCPDI` unset). Relies on the `afterPDFCreation` hook (context `pdfgeneration`).
- Installed and tested by the author in a real **Dolibarr 24.0.3** (invoice PDF generation, setup page, QR page).
- Automated tests (`tests/`) run against the TCPDF/TCPDI of **19.0.4, 20.0.4, 21.0.4, 22.0.5, 23.0.4, 24.0.3 and 24.0.5** with PHP 8.3: payload, gating rules, rendering, and QR decoding. They do **not** run a full Dolibarr; other PHP versions and the setup page on versions other than 24.0.3 are untested.
- Check that your invoice PDF model calls the `afterPDFCreation` hook (the standard `sponge`/`crabe` do; third-party models may not).

## Known limitations
- The QR-bill is on a **dedicated last page** (not at the bottom of the last invoice page).
- The header is reproduced by **clipping page 1**: the hidden part of page 1 is still in the PDF file (text can be selected/extracted).
- CHF and EUR only; **classic IBAN only** (a QR-IBAN is refused, use the SwissBanking module for QRR references).
- Not validated by SIX's official checker; layout measured against a bank-generated QR-bill. Always scan your first invoice before sending it.

## Development
```
DOLIBARR_SRC=/path/to/dolibarr tests/run-all.sh     # needs php, python3, pymupdf, opencv-python-headless
./build.sh                                          # builds module_simpleqrbill-<version>.zip
```
Tests use fictitious data only (the IBAN is the official sample IBAN).

## Author
[jazzmasterdonkey](https://github.com/jazzmasterdonkey)

## License
GPL-3.0-or-later, see [LICENSE](LICENSE).
