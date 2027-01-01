# SimpleQrBill

Dolibarr-Modul, das Rechnungs-PDFs eine **Schweizer QR-Rechnung** (Empfangsschein und Zahlteil mit Swiss QR Code) hinzufügt, mit einer **normalen IBAN**.
Keine QR-IBAN nötig, keine externe Bibliothek, Lizenz GPL-3.0-or-later.

*English: [README.md](README.md) · Français : [README-fr_FR.md](README-fr_FR.md) · Italiano: [README-it.md](README-it.md)*

![Vom Modul erzeugte QR-Seite (fiktive Daten)](docs/screenshot.png)

## Funktionsweise
Wird das PDF einer Rechnung erzeugt und gehört das **Bankkonto der Rechnung** zu den im Modul ausgewählten Konten, kommt eine letzte Seite hinzu:
oben der Kopfbereich der Rechnung (Seite 1: Logo, Adressen, Nummer, Daten), unten die QR-Rechnung (210 x 105 mm).

- Zahlungsempfänger = Inhaber des Bankkontos (Name und Adresse auf dem Konto) oder, falls leer, Ihre Firma.
- Zahlungspflichtiger = der Kunde (leeres Feld zum Ausfüllen von Hand, wenn die Adresse unvollständig ist).
- Referenz = Creditor Reference nach ISO 11649 (`RF..`, Typ SCOR), aus der Rechnungsnummer gebildet, oder keine (Typ NON).
- Betrag = offener Restbetrag in CHF oder EUR. Entwürfe, Gutschriften und bezahlte Rechnungen bleiben unverändert.
- Nur strukturierte Adressen (Typ S), wie seit November 2025 vorgeschrieben. Texte der QR-Rechnung in fr / de / it / en je nach Sprache des PDF.
- Einrichtungsseite und Meldungen auf Deutsch (mit Schweizer Varianten), Französisch, Italienisch und Englisch, je nach Sprache des Benutzers.

## Installation
1. Den Ordner `simpleqrbill` nach `htdocs/custom/` kopieren (oder `module_simpleqrbill-x.y.z.zip` dort entpacken).
2. Das Modul aktivieren, die Einrichtung öffnen und die Bankkonten auswählen.
3. Das Konto braucht eine gültige Schweizer oder Liechtensteiner IBAN und muss auf der Rechnung ausgewählt sein.

Die experimentelle Dolibarr-Option `INVOICE_ADD_SWISS_QR_CODE` deaktivieren, falls sie aktiv war. 
### Updates
Ab Version 1.2.2 meldet die Update-Prüfung in der Modulliste von Dolibarr neue Versionen (sie liest die Datei `version.txt` des neuesten GitHub-Releases, der Server braucht also Internetzugang). Sie installiert sie nicht: Zip aus den [Releases](https://github.com/jazzmasterdonkey/simpleqrbill/releases) herunterladen, Ordner ersetzen, dann das Modul deaktivieren und wieder aktivieren.

### Einstellungen
- **Höhe des übernommenen Kopfbereichs** (mm, Standard 85): oberer Teil von Seite 1, der auf der QR-Seite wiederholt wird. Er muss die Adressen abdecken und vor der Positionstabelle enden (an die PDF-Vorlage anpassen).
- **Zahlungsreferenz**: SCOR (`RF..`) oder keine. **Zusätzliche Informationen**: fügt «Rechnung <Nr.>» hinzu. **Trennlinien**: gestrichelte Linien.
- Optional: Mit der Konstante `SIMPLEQRBILL_FAMILY` (z. B. `MeineFirma`) erscheint das Modul in einer eigenen Rubrik der Modulliste.

## Kompatibilität
Dolibarr 19 oder neuer, PHP 7.4+, TCPDI aktiv (`MAIN_DISABLE_TCPDI` nicht gesetzt). Die PDF-Vorlage muss den Hook `afterPDFCreation` aufrufen (bei `sponge` und `crabe` der Fall).
Details zu Tests und Entwicklung: siehe [README.md](README.md).

## Bekannte Einschränkungen
> **Haftungsausschluss:** Bereitstellung ohne jede Gewähr (GPL-3.0). Das Modul erzeugt ein Zahlungsdokument: **Scannen Sie den QR-Code Ihrer ersten Rechnung immer mit Ihrer Banking-App und prüfen Sie IBAN, Betrag und Adressen, bevor Sie sie einem Kunden senden.**

- Die QR-Rechnung steht auf einer **eigenen letzten Seite** (nicht unten auf der letzten Rechnungsseite).
- Der Kopfbereich entsteht durch **Zuschneiden von Seite 1**: Der verdeckte Teil bleibt in der PDF-Datei enthalten (Text auswählbar und auslesbar).
- Nur CHF und EUR, **nur normale IBAN** (eine QR-IBAN wird abgelehnt; für QRR-Referenzen das Modul SwissBanking verwenden).
- Nicht mit dem offiziellen Prüfwerkzeug von SIX validiert.

## Autor
[jazzmasterdonkey](https://github.com/jazzmasterdonkey)

## Lizenz
GPL-3.0-or-later, siehe [LICENSE](LICENSE).
