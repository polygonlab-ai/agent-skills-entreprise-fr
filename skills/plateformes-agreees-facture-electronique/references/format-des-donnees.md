# Format des données de la liste des plateformes agréées

Source : DGFiP, impots.gouv.fr, Licence Ouverte 2.0, « Je consulte la liste des plateformes agréées »
(https://www.impots.gouv.fr/je-consulte-la-liste-des-plateformes-agreees), copiée par le dépôt
`polygonlab-ai/plateformes-agreees-fr`, version 0.1.1 du 14/11/2026. La date de la liste lue est toujours
celle du champ `date_source`.

## Fichiers

| Fichier | Adresse directe | Contenu |
|---|---|---|
| Liste (JSON) | `https://raw.githubusercontent.com/polygonlab-ai/plateformes-agreees-fr/main/data/plateformes.json` | Liste courante |
| Liste (CSV) | `https://raw.githubusercontent.com/polygonlab-ai/plateformes-agreees-fr/main/data/plateformes.csv` | Les mêmes plateformes, une par ligne |
| Historique (CSV) | `https://raw.githubusercontent.com/polygonlab-ai/plateformes-agreees-fr/main/data/historique.csv` | Entrées, sorties, changements |
| Source (JSON) | `https://raw.githubusercontent.com/polygonlab-ai/plateformes-agreees-fr/main/data/source.json` | Fichiers officiels lus, empreintes, dates |

Pour figer une version, remplace `main` par une étiquette, par exemple `v0.1.0`.

Préfère le JSON. Les CSV sont en UTF-8 avec BOM, séparateur point-virgule.

## `data/plateformes.json`

| Champ | Type | Contenu |
|---|---|---|
| `source` | texte | « DGFiP, impots.gouv.fr » |
| `page` | texte | Page officielle de la liste |
| `date_source` | date ou null | Date de la liste : date écrite dans les fichiers, sinon date de modification annoncée par le serveur, sinon date de lecture |
| `nombre` | entier | Nombre total de plateformes |
| `nombres` | objet | Nombre de plateformes par statut |
| `plateformes` | liste | Plateformes, triées par clé |

Chaque plateforme :

| Champ | Type | Contenu |
|---|---|---|
| `cle` | texte | Clé stable : `nom:` suivi du nom commercial simplifié (minuscules sans accent, mots séparés par des tirets) |
| `nom_commercial` | texte | Nom commercial, tel qu'écrit par la DGFiP |
| `statut` | texte | `immatriculee` ou `attente_tests_interoperabilite` |
| `adresse.voie` | texte ou null | Voie de l'établissement principal (pour une plateforme étrangère, elle peut contenir la ville) |
| `adresse.code_postal` | texte ou null | 5 chiffres pour une adresse française ; tel qu'écrit dans le fichier pour une adresse étrangère |
| `adresse.commune_ou_pays` | texte ou null | Commune pour une plateforme française, pays pour une plateforme étrangère |
| `adresse.pays` | texte | `France`, ou le pays étranger reconnu |
| `site_internet` | texte ou null | Site internet, tel qu'écrit par la DGFiP |
| `date_immatriculation` | date ou null | Date de délivrance du numéro d'immatriculation (`AAAA-MM-JJ`) ; `null` si la DGFiP écrit « En attente », et pour une plateforme en attente des tests d'interopérabilité |
| `immatriculation_en_attente` | booléen | `true` quand la DGFiP écrit « En attente » à la place de la date ; `false` sinon |

Un champ que la DGFiP laisse vide vaut `null`.

## Les deux statuts

La DGFiP publie deux listes, réunies ici :

| `statut` | Signification |
|---|---|
| `immatriculee` | Toutes les conditions sont remplies, tests d'interopérabilité compris |
| `attente_tests_interoperabilite` | Dossier complet, tests d'interopérabilité à passer |

Une plateforme immatriculée peut avoir une date « En attente » : sa date de délivrance n'est pas encore
connue. Ce n'est pas le statut `attente_tests_interoperabilite`. Ne confonds pas les deux.

## La clé

La clé vient du seul nom commercial : `nom:` suivi du nom en minuscules, sans accent, mots séparés par des
tirets.

| Nom commercial | Clé |
|---|---|
| Exemple Facturation | `nom:exemple-facturation` |
| Exemple Échanges | `nom:exemple-echanges` |
| @GP | `nom:gp` |

Conséquence : si la DGFiP renomme une plateforme, l'historique montre une sortie et une entrée. Un simple
changement d'écriture (majuscules, accents, ponctuation) garde la même clé et donne un `changement_nom`.

## `data/historique.csv`

Une ligne par événement, le fichier ne fait que s'allonger :

| Colonne | Contenu |
|---|---|
| `date` | Jour de la lecture |
| `evenement` | `entree`, `sortie`, `changement_statut` ou `changement_nom` |
| `cle` | Clé de la plateforme |
| `statut` | Statut de la plateforme |
| `nom_commercial` | Nom commercial |
| `detail` | Détail de l'événement |

Pour répondre à « qu'est-ce qui a changé ? », lis les dernières lignes et donne leur date.

## Ce que la liste ne contient pas

- **Pas de SIREN**, ni raison sociale, ni numéro d'immatriculation : seul le nom commercial identifie la
  plateforme. Le dépôt ne cherche pas à en déduire un SIREN.
- **Pas d'adresse e-mail** : les fichiers de la DGFiP en donnent une par plateforme, elle n'est jamais
  recopiée. Les adresses de contact sont sur la page de la DGFiP.
- **Aucun avis** sur la qualité d'une plateforme.

## Repère daté

Liste du 14/11/2026 (`date_source` : `2026-11-14`) : 165 plateformes, dont 159 immatriculées et 6 en attente
des tests d'interopérabilité. Ce repère sert seulement à vérifier que la lecture fonctionne : la liste a
changé depuis. Ne le cite jamais comme le nombre actuel.

## En ligne de commande

Noms commerciaux des plateformes immatriculées, avec `curl` et `jq` :

```bash
curl -s https://raw.githubusercontent.com/polygonlab-ai/plateformes-agreees-fr/main/data/plateformes.json \
  | jq -r '.plateformes[] | select(.statut == "immatriculee") | .nom_commercial'
```
