# Interroger les nomenclatures avec la bibliothèque PHP

Source : README du dépôt `polygonlab-ai/identifiants-entreprise-fr`, version 0.2.1 du 14/11/2026. Les
tables embarquées viennent des fichiers officiels de l'Insee (« Source : Insee », NAF 2025 et tables de
passage dans leur édition d'octobre 2026, NAF rév. 2 dans son édition de 2008).

## Installation

```bash
composer require polygonlab/identifiants-entreprise-fr
```

PHP 8.2 ou plus. Aucune dépendance d'exécution, aucun accès réseau : les tables sont dans le paquet.

## Contrôler un code

```php
use PolygonLab\IdentifiantsEntreprise\CodeApe;
use PolygonLab\IdentifiantsEntreprise\IdentifiantInvalide;
use PolygonLab\IdentifiantsEntreprise\NomenclatureNaf;

try {
    $code = CodeApe::fromString('4711f');   // contrôle le format seulement
    echo $code->format(), "\n";              // 47.11F
    echo $code->division(), "\n";            // 47
} catch (IdentifiantInvalide $e) {
    echo $e->getMessage(), "\n";
}

$code->existe(NomenclatureNaf::REV2);     // true
$code->existe(NomenclatureNaf::NAF2025);  // false
```

`CodeApe::fromString()` contrôle le format, pas l'existence : `00.00A` est accepté par `fromString()`, mais
`existe()` rend `false` pour les deux nomenclatures.

Messages de refus du format :

| Saisie | Message |
|---|---|
| (vide) | « Le code APE est vide. » |
| `62.0Z` | « Le code APE doit comporter 5 caractères hors point, 4 reçus. » |
| `62.012` | « Le code APE doit respecter le format 00.00A (4 chiffres puis une lettre). » |
| `62.01I` | « Le code APE doit respecter le format 00.00A (la lettre finale ne peut être ni I ni O). » |
| `62/01Z` | « Le code APE ne doit contenir que des chiffres et une lettre. » |

## Intitulé et section

```php
use PolygonLab\IdentifiantsEntreprise\CodeApe;
use PolygonLab\IdentifiantsEntreprise\LabelFormat;
use PolygonLab\IdentifiantsEntreprise\Naf;
use PolygonLab\IdentifiantsEntreprise\NomenclatureNaf;

$code = CodeApe::fromString('62.20G');
Naf::existe($code, NomenclatureNaf::NAF2025);                       // true
Naf::intitule($code, NomenclatureNaf::NAF2025);                     // 'Conseil en systèmes et logiciels informatiques'
Naf::intitule($code, NomenclatureNaf::NAF2025, LabelFormat::SHORT); // 'Conseil en système & logiciel informati.'
Naf::section($code, NomenclatureNaf::NAF2025);                      // 'K'
```

Attention à la section : `CodeApe::section()` suit toujours le découpage de la NAF rév. 2. Pour un code de la
NAF 2025, utilise `Naf::section($code, NomenclatureNaf::NAF2025)`.

Demander l'intitulé d'un code dans la mauvaise nomenclature lève `IdentifiantInvalide`, avec un message qui
dit où se trouve le code : « Le code APE 62.01Z n'existe pas dans la NAF 2025 (c'est un code de la NAF
rév. 2). »

## Nomenclature en vigueur à une date

```php
use PolygonLab\IdentifiantsEntreprise\NomenclatureNaf;

NomenclatureNaf::enVigueurLe(new DateTimeImmutable('2026-12-31'))?->label(); // 'NAF rév. 2'
NomenclatureNaf::enVigueurLe(new DateTimeImmutable('2027-01-01'))?->label(); // 'NAF 2025'
NomenclatureNaf::enVigueurLe(new DateTimeImmutable('2007-12-31'));           // null
```

## Passer d'une nomenclature à l'autre

```php
use PolygonLab\IdentifiantsEntreprise\CodeApe;
use PolygonLab\IdentifiantsEntreprise\CorrespondanceNaf;

$passage = CorrespondanceNaf::versNaf2025(CodeApe::fromString('63.11Z'));

$passage->type()->label();      // 'éclatement en plusieurs codes'
$passage->isAutomatic();        // false
$passage->dependsOnActivity();  // true : ne pas choisir à la place de l'entreprise
$passage->uniqueCode();         // null

foreach ($passage->links() as $lien) {
    echo $lien->code()->format(), ' ', $lien->intitule(), "\n";
    echo $lien->commonContent(), "\n"; // « contenu commun » écrit par l'Insee
}
```

| Méthode | Rôle |
|---|---|
| `CorrespondanceNaf::versNaf2025(CodeApe)` | Codes NAF 2025 correspondant à un code NAF rév. 2 |
| `CorrespondanceNaf::versNafRev2(CodeApe)` | Codes NAF rév. 2 correspondant à un code NAF 2025 |
| `type()->label()` | « correspondance unique », « regroupement avec d'autres codes », « éclatement en plusieurs codes » ou « pas de correspondance déterminée » |
| `uniqueCode()` | Le code correspondant quand le passage est automatique, sinon `null` |
| `dependsOnActivity()` | Vrai en cas d'éclatement |
| `links()` | Les liens : `code()`, `intitule()`, `commonContent()`, `otherSources()` (autres codes regroupés) |
| `hasNoCorrespondence()`, `note()` | Aucune correspondance déterminée, et le texte de l'Insee |
| `CorrespondanceNaf::newCodesWithoutOrigin()` | Codes NAF 2025 nouveaux sans origine déterminée |

Un code absent de la nomenclature de départ lève `IdentifiantInvalide` : « Le code APE 00.00A n'existe pas
dans la NAF rév. 2. »
