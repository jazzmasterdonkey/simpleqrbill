# SimpleQrBill

Modulo Dolibarr che aggiunge ai PDF delle fatture una **QR-fattura svizzera** (ricevuta e sezione pagamento con codice QR svizzero), con un **IBAN normale**.
Nessun QR-IBAN necessario, nessuna libreria esterna, licenza GPL-3.0-or-later.

*English: [README.md](README.md) · Français : [README-fr_FR.md](README-fr_FR.md) · Deutsch: [README-de.md](README-de.md)*

![Pagina QR generata dal modulo (dati fittizi)](docs/screenshot.png)

## Funzionamento
Quando viene generato il PDF di una fattura e il **conto bancario della fattura** è tra quelli selezionati nella configurazione, viene aggiunta un'ultima pagina:
in alto l'intestazione della fattura (pagina 1: logo, indirizzi, numero, date), in basso la QR-fattura (210 x 105 mm).

- Beneficiario = titolare del conto bancario (nome e indirizzo inseriti sul conto) o, se assente, la vostra azienda.
- Debitore = il cliente (riquadro vuoto da compilare a mano se l'indirizzo è incompleto).
- Riferimento = Creditor Reference ISO 11649 (`RF..`, tipo SCOR) ricavata dal numero di fattura, oppure nessuno (tipo NON).
- Importo = importo residuo da pagare, in CHF o EUR. Nulla viene aggiunto a bozze, note di credito e fatture pagate.
- Solo indirizzi strutturati (tipo S), obbligatori da novembre 2025. Testi della QR-fattura in fr / de / it / en secondo la lingua del PDF.
- Pagina di configurazione e messaggi in italiano, francese, tedesco (con varianti svizzere) e inglese, secondo la lingua dell'utente.

## Installazione
1. Copiare la cartella `simpleqrbill` in `htdocs/custom/` (o decomprimervi `module_simpleqrbill-x.y.z.zip`).
2. Attivare il modulo, aprire la configurazione e selezionare i conti bancari.
3. Il conto deve avere un IBAN svizzero o del Liechtenstein valido ed essere selezionato sulla fattura.

Disattivare l'opzione sperimentale di Dolibarr `INVOICE_ADD_SWISS_QR_CODE` se era attiva. 
### Aggiornamenti
Dalla versione 1.2.2, la verifica degli aggiornamenti nell'elenco dei moduli di Dolibarr segnala le nuove versioni (legge il file `version.txt` dell'ultima release GitHub, quindi il server deve avere accesso a internet). Non le installa: scaricare lo zip dalle [release](https://github.com/jazzmasterdonkey/simpleqrbill/releases), sostituire la cartella, poi disattivare e riattivare il modulo.

### Impostazioni
- **Altezza dell'intestazione ripresa** (mm, 85 per impostazione predefinita): parte superiore della pagina 1 riprodotta sulla pagina QR. Deve coprire gli indirizzi e fermarsi prima della tabella delle righe (da adattare al modello PDF).
- **Riferimento di pagamento**: SCOR (`RF..`) o nessuno. **Informazioni supplementari**: aggiunge «Fattura <n.>». **Linee di taglio**: linee tratteggiate.
- Facoltativo: creare la costante `SIMPLEQRBILL_FAMILY` (ad es. `MiaAzienda`) per mostrare il modulo in una propria sezione dell'elenco dei moduli.

## Compatibilità
Dolibarr 19 o successivo, PHP 7.4+, TCPDI attivo (`MAIN_DISABLE_TCPDI` non impostata). Il modello PDF deve richiamare l'hook `afterPDFCreation` (è il caso di `sponge` e `crabe`).
Dettagli su test e sviluppo: vedere [README.md](README.md).

## Limiti noti
> **Avvertenza:** fornito così com'è, senza garanzia (GPL-3.0). Il modulo produce un documento di pagamento: **scansionate sempre il codice QR della vostra prima fattura con l'app della vostra banca e verificate IBAN, importo e indirizzi prima di inviarla a un cliente.**

- La QR-fattura si trova su una **pagina dedicata alla fine del PDF** (non in fondo all'ultima pagina della fattura).
- L'intestazione è ottenuta **ritagliando la pagina 1**: la parte nascosta resta nel file PDF (testo selezionabile ed estraibile).
- Solo CHF ed EUR, **solo IBAN normale** (un QR-IBAN viene rifiutato; per i riferimenti QRR usare il modulo SwissBanking).
- Non convalidato con lo strumento di verifica ufficiale di SIX.

## Autore
[jazzmasterdonkey](https://github.com/jazzmasterdonkey)

## Licenza
GPL-3.0-or-later, vedere [LICENSE](LICENSE).
