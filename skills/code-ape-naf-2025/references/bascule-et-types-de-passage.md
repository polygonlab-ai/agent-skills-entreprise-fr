# Bascule vers la NAF 2025 et types de passage

Source : Insee, nomenclatures et tables de passage publiées sur https://www.insee.fr/fr/information/8181066
(NAF 2025 et tables de passage : édition d'octobre 2026 ; NAF rév. 2 : édition de 2008), telles que reprises
dans le dépôt `polygonlab-ai/identifiants-entreprise-fr`, version 0.2.1 du 14/11/2026.

## Calendrier

| Date | Étape |
|---|---|
| 1er janvier 2008 | Entrée en vigueur de la NAF rév. 2 |
| 31 juillet 2025 | Décret n° 2025-736 : adoption de la NAF 2025 |
| 31 décembre 2026 | Dernier jour de la NAF rév. 2 |
| 1er janvier 2027 | NAF 2025 en vigueur, nouveaux codes APE attribués par l'Insee |

Le 1er janvier 2027, l'Insee attribue un nouveau code APE à toutes les entreprises et à tous leurs
établissements. Des sous-classes se scindent, d'autres se regroupent ou disparaissent.

Les dates de validité sont des jours civils, bornes incluses : le 31 décembre 2026 à 23 h 59, la NAF rév. 2
s'applique encore ; le 1er janvier 2027 à 0 h, c'est la NAF 2025.

## Ce qui change, ce qui ne change pas

| | NAF rév. 2 | NAF 2025 |
|---|---|---|
| Format du code | `00.00A` | `00.00A` (inchangé) |
| Dernière lettre des sous-classes | A à F, ou Z | G, H, J, K, L ou Y |
| Nombre de sous-classes | 732 | 747 |
| Nombre de sections | 21 (A à U) | 22 (A à V) |
| Première et dernière sous-classe | `01.11Z`, `99.00Z` | `01.11Y`, `99.00Y` |
| Intitulés publiés par l'Insee | Intitulé complet seulement | Complet, abrégé (65 caractères au plus) et court (40 caractères au plus) |

Aucun code n'est commun aux deux nomenclatures.

La section d'une division peut changer : la division 62 est en section J dans la NAF rév. 2 et en section K
dans la NAF 2025.

## Les quatre types de passage

Le type est toujours vu depuis le code de départ.

| Type | Définition | NAF rév. 2 vers NAF 2025 | NAF 2025 vers NAF rév. 2 |
|---|---|---|---|
| Correspondance unique | Un seul code correspondant, qui ne reçoit que le code de départ | 361 codes | 361 codes |
| Regroupement | Un seul code correspondant, qui regroupe aussi d'autres codes de départ | 155 codes | 154 codes |
| Éclatement | Plusieurs codes correspondants | 216 codes | 231 codes |
| Pas de correspondance déterminée | Aucune correspondance déterminée par l'Insee à ce jour | 0 code | 1 code |

Un même couple de codes peut avoir un type différent selon le sens. `62.02B` vers `62.20H` est un
regroupement ; `62.20H` vers la NAF rév. 2 est un éclatement, car il vient de deux codes.

## Exemples vérifiés

Ces exemples viennent des tests du dépôt. Ce sont les seuls que tu peux citer sans interroger la table. Les
intitulés sont recopiés tels que l'Insee les écrit.

| Code de départ | Intitulé | Type | Correspondant(s) |
|---|---|---|---|
| `62.01Z` | Programmation informatique | Correspondance unique | `62.10Y` Activités de programmation informatique |
| `62.02A` | Conseil en systèmes et logiciels informatiques | Correspondance unique | `62.20G` Conseil en systèmes et logiciels informatiques |
| `62.02B` | Tierce maintenance de systèmes et d'applications informatiques | Regroupement (avec `62.03Z`) | `62.20H` Gestion d'installations informatiques et maintenance de systèmes et d’applications informatiques |
| `62.03Z` | Gestion d'installations informatiques | Regroupement (avec `62.02B`) | `62.20H` |
| `33.20A` | Installation de structures métalliques, chaudronnées et de tuyauterie | Regroupement (avec `33.20B`, `33.20C`, `33.20D`) | `33.20Y` Installation de machines et d’équipements industriels |
| `63.11Z` | Traitement de données, hébergement et activités connexes | Éclatement | `60.20H` Édition de services de médias à la demande ; `60.39Y` Autres activités de distribution de contenu ; `63.10Y` Infrastructure informatique, traitement de données, hébergement et activités connexes |

En sens inverse :

| Code de départ (NAF 2025) | Type | Correspondant(s) (NAF rév. 2) |
|---|---|---|
| `62.10Y` | Correspondance unique | `62.01Z` |
| `62.20H` | Éclatement | `62.02B`, `62.03Z` |
| `46.89Y` Autre commerce de gros spécialisé n.c.a. | Pas de correspondance déterminée | Aucun. Note de l'Insee : « pas de correspondance déterminée à ce jour depuis cette nouvelle sous-classe NAF 2025 vers la NAF rév. 2 » |

`46.89Y` est le seul code de la NAF 2025 sans origine déterminée dans l'édition d'octobre 2026.

## Le « contenu commun » en cas d'éclatement

Pour chaque lien, l'Insee écrit la part de l'activité de départ qui passe dans le code d'arrivée : c'est le
« contenu commun ». C'est ce texte qui permet de choisir, ou de faire choisir l'utilisateur.

Exemple, de `47.91B` (vente à distance sur catalogue spécialisé) vers `47.21Y` (commerce de détail de fruits
et légumes) : « - le commerce de détail par correspondance ou par Internet de fruits et légumes frais, y
compris les fruits et légumes frais coupés ».

Pour la correspondance unique de `62.01Z` vers `62.10Y`, le contenu commun vaut « tout le contenu de la
sous-classe NAF rév. 2 ».

Quand tu présentes un éclatement :

1. liste chaque code d'arrivée avec son intitulé ;
2. cite le contenu commun de chaque lien, tel qu'écrit par l'Insee ;
3. demande à l'utilisateur quelle activité il exerce réellement, sans choisir pour lui ;
4. rappelle que le code attribué par l'Insee au 1er janvier 2027 fait foi.

## Limites

- Nomenclatures NAF rév. 2 et NAF 2025 seulement, au niveau des sous-classes. Les nomenclatures plus
  anciennes et les niveaux intermédiaires (groupes, classes) ne sont pas couverts.
- Table de passage dans son édition d'octobre 2026 : l'Insee peut la compléter.
