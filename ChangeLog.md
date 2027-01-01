# Changelog

## 1.2.2
- New versions are now detected by "Check for updates" in the Dolibarr module list. Older versions cannot detect this one: install it by hand once.

## 1.2.1
- Code aligned with the Dolibarr development rules: Dolibarr functions for texts and files, documented functions. The QR-bill is unchanged.
- Setup page: the label of a bank account is escaped in the warnings.

## 1.2.0
- New languages: German (`de_DE`, with Swiss variants in `de_CH`) and Italian (`it_IT`, also used for `it_CH`), with a README in each.
- Error messages and module description were hard-coded in French: now translated in all languages.
- Slip headings aligned with the official SIX wording: "Informazioni supplementari" (it), "À détacher avant le versement" (fr).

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
