---
name: code-ape-naf-2025
description: "Vérifie un code APE (format, existence dans la NAF rév. 2 ou dans la NAF 2025), fait passer un code de la NAF rév. 2 à la NAF 2025 et inversement avec la table de passage officielle de l'Insee, et explique la bascule du 1er janvier 2027. À utiliser quand une demande cite un code APE ou un code NAF, la NAF 2025, la NAF rév. 2, un changement de code APE, ou demande quelle nomenclature s'applique à une date. Mots-clés : code APE, code NAF, NAF 2025, NAF rév. 2, nomenclature d'activités française, table de passage, activité principale exercée, Insee, French activity code, APE code lookup, NAF code, NAF 2025 migration, industry classification France."
license: MIT
metadata:
  author: PolygonLab
  version: "0.1.0"
  langue: fr
  relecture: "2026-11-14"
---

# Code APE : NAF rév. 2 et NAF 2025

Vérifie un code APE, dis à quelle nomenclature il appartient, et fais-le passer de la NAF rév. 2 à la
NAF 2025 ou l'inverse, avec la table de passage officielle de l'Insee.

## Quand utiliser cette skill

- La demande cite un code APE ou NAF, par exemple `62.01Z` ou `6201Z`.
- La demande parle de la NAF 2025, de la NAF rév. 2 ou du changement de code APE au 1er janvier 2027.
- La demande veut l'intitulé d'un code, sa section, ou son correspondant dans l'autre nomenclature.

## Règle d'or : ne cite jamais un correspondant de mémoire

Les deux nomenclatures comptent 732 et 747 sous-classes, reliées par 1 241 liens de passage. Cette skill ne
les embarque pas. Pour dire qu'un code existe, donner son intitulé ou son correspondant, **interroge la
bibliothèque** `polygonlab/identifiants-entreprise-fr`, qui embarque les tables officielles de l'Insee.

```bash
composer require polygonlab/identifiants-entreprise-fr
```

```php
use PolygonLab\IdentifiantsEntreprise\CodeApe;
use PolygonLab\IdentifiantsEntreprise\CorrespondanceNaf;
use PolygonLab\IdentifiantsEntreprise\Naf;
use PolygonLab\IdentifiantsEntreprise\NomenclatureNaf;

$code = CodeApe::fromString('6201z');                      // format contrôlé, normalisé en 62.01Z
$code->existe(NomenclatureNaf::REV2);                      // true
$code->existe(NomenclatureNaf::NAF2025);                   // false
Naf::intitule($code, NomenclatureNaf::REV2);               // 'Programmation informatique'

$passage = CorrespondanceNaf::versNaf2025($code);
$passage->type()->label();                                 // 'correspondance unique'
$passage->uniqueCode()?->format();                         // '62.10Y'
```

Les autres appels utiles sont dans `references/bibliotheque-php.md`.

Si tu ne peux pas exécuter de code : contrôle le format, reconnais la nomenclature, explique la bascule, puis
dis clairement que tu ne peux pas donner l'intitulé ni le correspondant sans la table. Renvoie vers le
dépôt et vers la page de l'Insee. Seuls les exemples de cette skill peuvent être cités tels quels.

Dépôt : https://github.com/polygonlab-ai/identifiants-entreprise-fr

## Étapes

1. **Contrôle le format.** Un code APE s'écrit `00.00A` : 2 chiffres, un point, 2 chiffres, une lettre de
   A à Z sauf I et O. Accepte la saisie sans point, avec des espaces ou en minuscules, puis normalise :
   `6201z` devient `62.01Z`. Le format est le même dans les deux nomenclatures.
2. **Reconnais la nomenclature.** Aucun code n'est commun aux deux. La dernière lettre suffit :

   | Dernière lettre | Nomenclature | Sous-classes |
   |---|---|---|
   | A, B, C, D, E, F ou Z | NAF rév. 2 | 732 |
   | G, H, J, K, L ou Y | NAF 2025 | 747 |

   Un code bien formé peut quand même ne pas exister : `00.00A` et `62.01A` sont bien formés, mais absents
   des deux nomenclatures. Seule la table le dit.
3. **Situe la date.** Demande à quelle date le code doit s'appliquer si elle compte :

   | Date | Nomenclature en vigueur |
   |---|---|
   | Avant le 1er janvier 2008 | Aucune des deux (nomenclatures plus anciennes, non couvertes) |
   | Du 1er janvier 2008 au 31 décembre 2026 | NAF rév. 2 |
   | À partir du 1er janvier 2027 | NAF 2025 |

4. **Fais le passage** avec la bibliothèque, puis lis le type de passage :

   | Type | Ce que cela veut dire | Ce que tu fais |
   |---|---|---|
   | Correspondance unique | Un seul code correspondant, qui ne reçoit que le code de départ | Donne le code |
   | Regroupement | Un seul code correspondant, qui regroupe aussi d'autres codes | Donne le code, cite les autres codes regroupés |
   | Éclatement | Plusieurs codes correspondants | **Ne choisis pas.** Liste les codes et le « contenu commun » de chacun, écrit par l'Insee |
   | Pas de correspondance déterminée | L'Insee n'a rattaché aucun code à ce jour | Dis-le, cite la note de l'Insee |

   Le détail, les nombres de codes par type et des exemples sont dans
   `references/bascule-et-types-de-passage.md`.
5. **Réponds** avec le code normalisé, sa nomenclature, son intitulé, le type de passage, et la source.

## Ce que tu dois toujours dire

- **En cas d'éclatement, le bon code dépend de l'activité réellement exercée.** Tu ne le choisis jamais à la
  place de l'entreprise.
- **Pour une entreprise donnée, le code attribué par l'Insee au 1er janvier 2027 fait foi.** La table de
  passage aide à s'y préparer, elle ne décide pas.
- **La table peut être complétée par l'Insee.** Donne toujours l'édition : NAF 2025 et tables de passage
  dans leur édition d'octobre 2026, NAF rév. 2 dans son édition de 2008.
- **Mention de source obligatoire** dès que tu cites un intitulé ou un passage : « Source : Insee ».

## Exemples

**Demande** : « Que devient le code APE 62.01Z avec la NAF 2025 ? »
**Réponse attendue** : `62.01Z` (Programmation informatique, NAF rév. 2) devient `62.10Y` (Activités de
programmation informatique, NAF 2025). Correspondance unique : le passage est automatique. Source : Insee,
table de passage, édition d'octobre 2026.

**Demande** : « Mon code APE est 63.11Z, quel sera mon nouveau code ? »
**Réponse attendue** : éclatement en plusieurs codes. `63.11Z` (Traitement de données, hébergement et
activités connexes) correspond à `60.20H` (Édition de services de médias à la demande), `60.39Y` (Autres
activités de distribution de contenu) ou `63.10Y` (Infrastructure informatique, traitement de données,
hébergement et activités connexes). Le bon code dépend de l'activité réellement exercée : ne choisis pas,
et rappelle que le code attribué par l'Insee au 1er janvier 2027 fait foi.

**Demande** : « Le code 62.01Z sera-t-il encore valable le 15 janvier 2027 ? »
**Réponse attendue** : non. `62.01Z` est un code de la NAF rév. 2, en vigueur jusqu'au 31 décembre 2026. Le
15 janvier 2027, la NAF 2025 s'applique, et `62.01Z` n'y existe pas. Son correspondant est `62.10Y`.

## Sources

- Source : Insee. Nomenclatures et tables de passage publiées sur
  https://www.insee.fr/fr/information/8181066, sous Licence Ouverte / Open Licence version 2.0 (Etalab).
  NAF 2025 et tables de passage : édition d'octobre 2026. NAF rév. 2 : édition de 2008.
- La NAF 2025 est adoptée par le décret n° 2025-736 du 31 juillet 2025.
- Faits et exemples repris du dépôt `polygonlab-ai/identifiants-entreprise-fr`, version 0.2.1 du
  14/11/2026 (README, `src/NomenclatureNaf.php`, `src/CorrespondanceNaf.php`, `tests/`).

Cette skill aide à contrôler et à s'informer. Elle ne remplace pas un conseil juridique, fiscal ou comptable.
