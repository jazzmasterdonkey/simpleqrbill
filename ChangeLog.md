# Changelog

## 1.1.0
- Copyright: jazzmasterdonkey.
- Public release preparation: GPL-3.0-or-later `LICENSE`, SPDX headers, bilingual README.
- Module section is now configurable: default "Financial"; set constant `SIMPLEQRBILL_FAMILY` to use your own section.
- Dolibarr 19 compatibility: account holder name read from `proprio` when `owner_name` does not exist.
- Anonymised automated tests (`tests/`), run against Dolibarr 19.0.4 to 24.0.5; `build.sh` for release zips.

## 1.0.1
- Module section changed (superseded by 1.1.0).

## 1.0.0
- First release: Swiss QR-bill page (receipt + payment part) appended to invoice PDFs.
- Triggered by the bank account selected on the invoice (settings: list of accounts).
- Regular IBAN, SCOR creditor reference (or none), structured addresses (type S), no external library.
- The QR page repeats the header of invoice page 1.
