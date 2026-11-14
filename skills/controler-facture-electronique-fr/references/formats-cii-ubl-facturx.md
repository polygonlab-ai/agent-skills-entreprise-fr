# Reconnaître CII, UBL et Factur-X

Source : code du dépôt `polygonlab-ai/facture-electronique-fr-outils`, version 0.1.1 du 14/11/2026
(`src/LecteurCii.php`, `src/LecteurUbl.php`, `src/ExtracteurFacturX.php`, `src/FacturXProfile.php`).

## CII (UN/CEFACT Cross Industry Invoice)

- Élément racine : `CrossIndustryInvoice`.
- Espace de noms de la racine : `urn:un:unece:uncefact:data:standard:CrossIndustryInvoice:100`.
- C'est la syntaxe XML embarquée dans les PDF Factur-X.
- Lecteur de la bibliothèque : `LecteurCii`.

## UBL 2.1 (OASIS Universal Business Language)

| Document | Élément racine | Espace de noms de la racine |
|---|---|---|
| Facture | `Invoice` | `urn:oasis:names:specification:ubl:schema:xsd:Invoice-2` |
| Avoir | `CreditNote` | `urn:oasis:names:specification:ubl:schema:xsd:CreditNote-2` |

- Lecteur de la bibliothèque : `LecteurUbl`, qui reconnaît les deux documents.
- Dans un avoir, certains éléments changent de nom : `CreditNoteTypeCode`, `CreditNoteLine`,
  `CreditedQuantity`.

Un document dont la racine n'est aucune de celles-ci n'est ni du CII ni de l'UBL : dis-le, ne devine pas.

Le type de document (BT-3) distingue aussi facture et avoir : `380` pour une facture, `381` pour un avoir.

## Factur-X

Un Factur-X est un PDF auquel est joint un fichier XML nommé `factur-x.xml`. Ce fichier est une facture CII.

- Seul le fichier joint nommé `factur-x.xml` est lu. Les fichiers `zugferd-invoice.xml` et `xrechnung.xml`
  ne le sont pas.
- Sans ce fichier joint, la bibliothèque répond : « Aucun fichier factur-x.xml n'est joint à ce PDF. »
- Les PDF chiffrés ne sont pas pris en charge. La conformité PDF/A-3 du fichier n'est pas vérifiée.
- Extracteur de la bibliothèque : `ExtracteurFacturX`, sans bibliothèque PDF.

### Profils

Le profil se déduit de l'identifiant de spécification (BT-24) écrit dans le XML :

| Profil | Identifiant de spécification (BT-24) | Porte les lignes de la facture |
|---|---|---|
| MINIMUM | `urn:factur-x.eu:1p0:minimum` | Non |
| BASIC WL | `urn:factur-x.eu:1p0:basicwl` | Non |
| BASIC | `urn:cen.eu:en16931:2017#compliant#urn:factur-x.eu:1p0:basic` | Oui |
| EN 16931 | `urn:cen.eu:en16931:2017` | Oui |
| EXTENDED | `urn:cen.eu:en16931:2017#conformant#urn:factur-x.eu:1p0:extended` | Oui |

Conséquence pour le contrôle : une facture aux profils MINIMUM ou BASIC WL ne porte pas de lignes. Les
mentions de ligne (désignation, quantité, prix unitaire), attendues à partir du 1er septembre 2027, ne
peuvent pas y figurer.

## Où trouver les principales données

| Donnée | Terme | CII | UBL |
|---|---|---|---|
| Catégorie de l'opération (cadre de facturation) | BT-23 | `BusinessProcessSpecifiedDocumentContextParameter/ID` | `ProfileID` |
| Identifiant de spécification | BT-24 | `GuidelineSpecifiedDocumentContextParameter/ID` | `CustomizationID` |
| Code de la date d'exigibilité de la TVA | BT-8 | `ApplicableTradeTax/DueDateTypeCode` | `InvoicePeriod/DescriptionCode` |
| SIREN ou SIRET d'une partie | BT-30, BT-47 | Identifiant légal, attribut `schemeID` : `0002` (SIREN) ou `0009` (SIRET) | Identifiant légal, attribut `schemeID` : `0002` ou `0009` |

## Lecture sûre

La bibliothèque lit le XML sans DTD ni entités externes, ne fait aucun accès réseau, et borne la
décompression des flux PDF (20 Mio par défaut). Si tu lis toi-même un XML reçu d'un tiers, applique les
mêmes précautions.

## Limites

- Pas de validation XSD ni Schematron : les lecteurs lisent les termes présents, sans vérifier le document
  contre les schémas ni contre les règles métier d'EN 16931.
- Flux PDF compressés autrement qu'en FlateDecode, et prédicteurs : non pris en charge.
