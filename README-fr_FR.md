# SimpleQrBill

Module Dolibarr qui ajoute une **QR-facture suisse** (récépissé + section paiement avec QR code) aux PDF de facture, avec un **IBAN classique**.
Aucun compte QR-IBAN nécessaire, aucune bibliothèque externe, licence GPL-3.0-or-later.

*English: [README.md](README.md) · Deutsch: [README-de.md](README-de.md) · Italiano: [README-it.md](README-it.md)*

![Page QR-facture générée par le module (données fictives)](docs/screenshot.png)

## Fonctionnement
Quand le PDF d'une facture est généré et que le **compte bancaire de la facture** fait partie de ceux cochés dans la configuration,
une dernière page est ajoutée : l'entête de la facture (page 1 : logo, adresses, numéro, dates) puis, en bas, la QR-facture (210 x 105 mm).

- Bénéficiaire = titulaire du compte bancaire (nom + adresse saisis sur le compte) ou, à défaut, votre société.
- Débiteur = le client (cadre vide à compléter si son adresse est incomplète).
- Référence = référence créancier ISO 11649 (`RF..`, type SCOR) tirée du n° de facture, ou aucune (type NON).
- Montant = reste à payer, en CHF ou EUR. Rien n'est ajouté aux brouillons, avoirs et factures soldées.
- Adresses structurées uniquement (type S), obligatoire depuis novembre 2025. Textes en fr / de / it / en selon la langue du PDF.
- Page de configuration et messages en français, anglais, allemand (variantes suisses comprises) et italien, selon la langue de l'utilisateur.

## Installation
1. Copier le dossier `simpleqrbill` dans `htdocs/custom/` (ou y décompresser `module_simpleqrbill-x.y.z.zip`).
2. Activer le module, ouvrir sa configuration, cocher le ou les comptes bancaires.
3. Le compte doit avoir un IBAN suisse/liechtensteinois valide et être sélectionné sur la facture.

Désactiver l'option expérimentale du cœur `INVOICE_ADD_SWISS_QR_CODE` si elle était active. 
### Mises à jour
À partir de la version 1.2.2, le bouton de vérification des mises à jour de la liste des modules Dolibarr signale les nouvelles versions (il lit le fichier `version.txt` de la dernière release GitHub, le serveur doit donc avoir accès à internet). Il ne les installe pas : télécharger le zip depuis les [releases](https://github.com/jazzmasterdonkey/simpleqrbill/releases), remplacer le dossier, puis désactiver et réactiver le module.

### Réglages
- **Hauteur de l'entête** (mm, 85 par défaut) : partie haute de la page 1 reproduite sur la page QR. Elle doit couvrir les adresses et s'arrêter avant le tableau des lignes (à ajuster selon le modèle PDF).
- **Type de référence** : SCOR (`RF..`) ou aucune. **Informations additionnelles** : ajoute « Facture <réf> ». **Lignes de découpe** : pointillés.
- Optionnel : créer la constante `SIMPLEQRBILL_FAMILY` (ex. `MaSociete`) pour ranger le module dans votre propre rubrique de la liste des modules (défaut : *Financier*).

## Compatibilité et tests
- Dolibarr 19 ou plus récent, PHP 7.4+, TCPDI actif (`MAIN_DISABLE_TCPDI` absente). Utilise le hook `afterPDFCreation` (contexte `pdfgeneration`).
- Installé et testé par l'auteur dans un vrai **Dolibarr 24.0.3** (génération du PDF, page de configuration, page QR).
- Tests automatiques (`tests/`) exécutés avec le TCPDF/TCPDI des versions **19.0.4, 20.0.4, 21.0.4, 22.0.5, 23.0.4, 24.0.3 et 24.0.5** (PHP 8.3) : payload, règles de déclenchement, rendu, décodage du QR. Ils ne lancent **pas** un Dolibarr complet ; les autres versions de PHP et la page de configuration hors 24.0.3 ne sont pas testées.
- Vérifier que votre modèle PDF de facture appelle le hook `afterPDFCreation` (les modèles standard `sponge`/`crabe` le font ; certains modèles tiers non).

## Limites connues
> **Avertissement :** fourni tel quel, sans garantie (GPL-3.0). Il produit un document de paiement : **scannez toujours le QR code de votre première facture avec votre application bancaire et vérifiez IBAN, montant et adresses avant de l'envoyer à un client.**

- La QR-facture est sur une **page dédiée en fin de PDF** (pas en bas de la dernière page de la facture).
- L'entête est reproduit en **rognant la page 1** : la partie masquée reste présente dans le fichier PDF (texte sélectionnable/extractible).
- CHF et EUR uniquement ; **IBAN classique uniquement** (un QR-IBAN est refusé, utiliser le module SwissBanking pour les références QRR).
- Non validé par le contrôleur officiel de SIX ; mise en page mesurée sur une QR-facture générée par une banque. Scanner la première facture avant de l'envoyer.

## Développement
```
DOLIBARR_SRC=/chemin/vers/dolibarr tests/run-all.sh   # nécessite php, python3, pymupdf, opencv-python-headless
./build.sh                                            # construit module_simpleqrbill-<version>.zip
```
Les tests n'utilisent que des données fictives (l'IBAN est l'IBAN d'exemple officiel).

## Auteur
[jazzmasterdonkey](https://github.com/jazzmasterdonkey)

## Licence
GPL-3.0-or-later, voir [LICENSE](LICENSE).
