---
name: controler-facture-electronique-fr
description: "Contrôle les mentions obligatoires d'une facture française à une date donnée, avec la date à partir de laquelle chaque mention est attendue (1er septembre 2026 ou 1er septembre 2027), et reconnaît le format d'une facture électronique : CII, UBL ou PDF Factur-X. À utiliser quand une demande porte sur une facture électronique, ses mentions obligatoires, le SIREN du client, la catégorie de l'opération, l'option pour le paiement de la taxe d'après les débits, ou sur un fichier CII, UBL ou Factur-X à lire ou à vérifier. Mots-clés : facture électronique, facturation électronique, mentions obligatoires, réforme de la facturation, Factur-X, CII, UBL, EN 16931, e-invoicing, French e-invoice, mandatory invoice fields, invoice compliance check, Cross Industry Invoice."
license: MIT
metadata:
  author: PolygonLab
  version: "0.1.0"
  langue: fr
  relecture: "2026-11-14"
---

# Contrôler une facture électronique française

Reconnais le format d'une facture électronique (CII, UBL, Factur-X), puis dis quelles mentions obligatoires
lui manquent à une date donnée. Chaque mention a sa propre date d'application.

## Quand utiliser cette skill

- La demande fournit une facture (XML CII, XML UBL, PDF Factur-X, ou son contenu décrit) et veut savoir si
  elle est complète.
- La demande porte sur les mentions obligatoires d'une facture et leur date d'entrée en vigueur.
- La demande veut savoir si un fichier est du CII, de l'UBL ou du Factur-X.

Pour contrôler un SIREN, un SIRET ou un numéro de TVA cité sur la facture, utilise la skill
`verifier-identifiant-entreprise-fr`. Pour chercher une plateforme agréée, utilise la skill
`plateformes-agreees-facture-electronique`.

## Règle d'or : lis la facture avec la bibliothèque

La bibliothèque PHP `polygonlab/facture-electronique-fr-outils` lit les trois formats et contrôle les
mentions à une date de référence. Si tu peux exécuter du PHP (8.2 ou plus, extensions `dom`, `libxml` et
`zlib`), sers-t'en plutôt que de lire le XML à la main.

```bash
composer require polygonlab/facture-electronique-fr-outils
```

```php
use PolygonLab\FactureElectronique\ControleMentions;
use PolygonLab\FactureElectronique\ExtracteurFacturX;

// PDF Factur-X. Pour un XML : (new LecteurCii())->readFile(...) ou (new LecteurUbl())->readFile(...).
$document = (new ExtracteurFacturX())->extractFromFile('facture.pdf');
$facture = $document->facture();

$rapport = (new ControleMentions())->check($facture, new DateTimeImmutable('2026-09-01'));
foreach ($rapport->violations as $manque) {
    echo $manque->code(), ' (attendu depuis le ', $manque->applicableFrom->format('d/m/Y'), ') : ', $manque->message, "\n";
}
```

Si le vendeur a opté pour le paiement de la taxe d'après les débits, dis-le à la bibliothèque :
`new ControleMentions(optionDebits: true)`. Elle ne peut pas le deviner.

Dépôt : https://github.com/polygonlab-ai/facture-electronique-fr-outils

## Étapes

1. **Reconnais le format.**

   | Ce que tu vois | Format |
   |---|---|
   | XML dont l'élément racine est `CrossIndustryInvoice` | CII (UN/CEFACT), la syntaxe de Factur-X |
   | XML dont l'élément racine est `Invoice` ou `CreditNote` | UBL 2.1 (facture ou avoir) |
   | PDF auquel est joint un fichier nommé `factur-x.xml` | Factur-X : le fichier joint est du CII |

   Les espaces de noms exacts et les profils Factur-X sont dans `references/formats-cii-ubl-facturx.md`.
2. **Fixe la date de référence.** Le résultat dépend de cette date. Si la demande ne la donne pas,
   demande-la, ou annonce clairement celle que tu retiens.
3. **Contrôle chaque mention.** La liste complète, avec le code stable, le terme de la norme EN 16931, la
   date et la condition de chaque mention, est dans `references/mentions-et-dates.md` : lis-la avant de
   conclure. Deux dates seulement :

   | Attendue à partir du | Mentions |
   |---|---|
   | 1er septembre 2026 | SIREN du client, catégorie de l'opération, option sur les débits, numéro et date de la facture, nom, adresse et numéro de TVA du vendeur, nom et adresse du client, taux de TVA, ventilation de la TVA, totaux, devise |
   | 1er septembre 2027 | Adresse de livraison si elle diffère de celle du client, lignes de la facture, désignation, quantité et prix unitaire hors taxe de chaque ligne |

   Une mention dont la date est postérieure à la date de référence n'est pas signalée.
4. **Réponds** par une liste : pour chaque manque, le code stable, la mention en clair, et la date depuis
   laquelle elle est attendue. Si rien ne manque, dis « conforme à la date du … ».

## Ce que tu dois toujours dire

- **Ces dates dépendent de la donnée, pas de la taille de l'entreprise.** Ne les confonds pas avec le
  calendrier de l'obligation d'émettre des factures électroniques, qui est une autre question (voir
  `references/mentions-et-dates.md`).
- **Le contrôle porte sur la présence des mentions, pas sur leur exactitude.** Il ne vérifie ni les calculs,
  ni la cohérence des totaux, ni l'existence de l'entreprise cliente.
- **L'emplacement de deux mentions est une interprétation.** L'administration ne dit pas dans quels champs
  du XML figurent la catégorie de l'opération et l'option sur les débits. La bibliothèque les lit en BT-23
  et en BT-8 ou BT-22 : c'est une interprétation de la norme EN 16931, pas une règle de l'administration.
  Dis-le quand l'un de ces deux manques est signalé.
- **Ce contrôle ne remplace pas une plateforme agréée.** L'émission et la réception des factures
  électroniques passent par une plateforme agréée par l'administration fiscale.

## Exemples

**Demande** : « Voici un PDF Factur-X, facture F-2026-0042 du 15/10/2026. Lui manque-t-il des mentions ? »
(facture d'exemple du dépôt, sans SIREN du client et avec une adresse de livraison incomplète)
**Réponse attendue**, selon la date de référence :

- au 31/08/2026 : conforme ;
- au 01/09/2026 : 1 manque, `SIREN_CLIENT_ABSENT` (attendu depuis le 01/09/2026), « Le SIREN du client
  (BT-47, schéma 0002) est absent. » ;
- au 01/09/2027 : 2 manques, le précédent et `ADRESSE_LIVRAISON_INCOMPLETE` (attendu depuis le
  01/09/2027), « L'adresse de livraison (BG-15) est incomplète : ligne, code postal, ville et pays sont
  attendus. »

**Demande** : « Mon fichier commence par `<rsm:CrossIndustryInvoice`. C'est quel format ? »
**Réponse attendue** : du CII (UN/CEFACT Cross Industry Invoice), la syntaxe XML que Factur-X embarque dans
ses PDF. Lis-le avec `LecteurCii`.

**Demande** : « Le client est une société établie hors de France. Faut-il son SIREN ? »
**Réponse attendue** : non. Le SIREN du client est exigé quand le client est établi en France, ou quand son
pays n'est pas indiqué. Un client établi à l'étranger n'a pas de SIREN. En revanche, son numéro de TVA est
attendu si l'opération est intracommunautaire ou autoliquidée.

## Sources

- Source : DGFiP, impots.gouv.fr, page « données de facture »
  (https://www.impots.gouv.fr/facturation-electronique-donnees-de-facture) : liste des données et date à
  partir de laquelle chacune est attendue. Dates reprises dans la version 0.1.0 du dépôt, datée du
  13/11/2026.
- Textes cités par le dépôt : code général des impôts, article 289 bis ; annexe IV au CGI, article
  41 septies D ; annexe II au CGI, article 242 nonies A ; code de commerce, article R.123-221 ; décret
  n° 2022-1299 du 7 octobre 2022.
- Faits et exemples repris du dépôt `polygonlab-ai/facture-electronique-fr-outils`, version 0.1.1 du
  14/11/2026 (README, `src/Rule.php`, `src/ControleMentions.php`, `tests/`).

Cette skill aide à contrôler et à s'informer. Elle ne remplace pas un conseil juridique, fiscal ou comptable.
