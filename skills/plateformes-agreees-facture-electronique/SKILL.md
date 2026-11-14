---
name: plateformes-agreees-facture-electronique
description: "Cherche une plateforme agréée (PA) pour la facture électronique dans la liste officielle de la DGFiP, donne son statut et sa date d'immatriculation, et dit où trouver la liste à jour. À utiliser quand une demande cite une plateforme agréée, une PA ou une PDP, demande si un éditeur ou un service figure sur la liste officielle des plateformes de facturation électronique, ou veut la liste, son nombre de plateformes ou ses derniers changements. Mots-clés : plateforme agréée, PA, PDP, liste des plateformes agréées, DGFiP, immatriculation, facture électronique, e-invoicing platform, French approved platform, registered e-invoicing provider, approved platform list."
license: MIT
metadata:
  author: PolygonLab
  version: "0.1.0"
  langue: fr
  relecture: "2026-11-14"
---

# Plateformes agréées pour la facture électronique

Cherche une plateforme agréée dans la liste officielle de la DGFiP et réponds avec la date de la liste.
Avec la réforme de la facture électronique, chaque entreprise passe par une plateforme agréée (PA) pour
émettre et recevoir ses factures.

## Quand utiliser cette skill

- La demande veut savoir si un éditeur ou un service est une plateforme agréée.
- La demande veut le statut, l'adresse, le site ou la date d'immatriculation d'une plateforme.
- La demande veut la liste, le nombre de plateformes, ou ce qui a changé récemment.

## Règle d'or : ne réponds jamais de mémoire

La liste change souvent. Une réponse de mémoire est fausse dès la mise à jour suivante. **Lis toujours la
liste au moment de répondre**, et donne sa date.

Le dépôt `polygonlab-ai/plateformes-agreees-fr` tient une copie de la liste officielle, vérifiée chaque
jour, en JSON et en CSV. Lis-la à cette adresse :

```text
https://raw.githubusercontent.com/polygonlab-ai/plateformes-agreees-fr/main/data/plateformes.json
```

Si tu ne peux pas lire cette adresse, dis-le. Ne cite aucun nom de plateforme. Renvoie vers la page
officielle : https://www.impots.gouv.fr/je-consulte-la-liste-des-plateformes-agreees

Dépôt : https://github.com/polygonlab-ai/plateformes-agreees-fr

## Étapes

1. **Lis `data/plateformes.json`** à l'adresse ci-dessus. Le format des fichiers est décrit dans
   `references/format-des-donnees.md` : lis-le avant de chercher.
2. **Note la date de la liste** : champ `date_source`. Elle figure dans toute réponse.
3. **Cherche la plateforme** par son nom commercial :
   - fabrique la clé : `nom:` suivi du nom en minuscules, sans accent, mots séparés par des tirets
     (« Exemple Facturation » donne `nom:exemple-facturation`), puis compare-la au champ `cle` ;
   - sans résultat, cherche le nom demandé à l'intérieur de `nom_commercial`, sans tenir compte des
     majuscules ni des accents ;
   - plusieurs résultats : liste-les, ne choisis pas.
4. **Réponds** avec le nom commercial tel qu'écrit par la DGFiP, le statut en clair, la date
   d'immatriculation, la commune ou le pays, le site internet, puis la source et la date de la liste.

   | `statut` | En clair |
   |---|---|
   | `immatriculee` | Plateforme immatriculée : toutes les conditions sont remplies, tests d'interopérabilité compris |
   | `attente_tests_interoperabilite` | Dossier complet, tests d'interopérabilité à passer |

   Si `immatriculation_en_attente` vaut `true`, la DGFiP écrit « En attente » à la place de la date de
   délivrance du numéro d'immatriculation : dis que la date n'est pas encore connue.
5. **Si la plateforme est introuvable**, dis qu'elle ne figure pas dans la liste à cette date. Propose de
   vérifier l'orthographe du nom commercial : la liste ne connaît que lui, pas la raison sociale. Regarde
   `data/historique.csv` : une sortie y est notée.

## Ce que tu dois toujours dire

- **Seule la liste publiée sur impots.gouv.fr fait foi.** Le dépôt en est une copie : il peut y avoir un
  décalage de quelques heures après une mise à jour officielle. Donne le lien de la page officielle.
- **La source et la date** : « Source : DGFiP, impots.gouv.fr, liste du … » avec la valeur de
  `date_source`.
- **La liste ne dit rien de la qualité d'une plateforme.** Ne classe pas, ne recommande pas.
- **La liste ne donne ni SIREN, ni raison sociale, ni numéro d'immatriculation, ni adresse e-mail.** Ne les
  déduis pas du nom : ce serait deviner. Les adresses de contact sont sur la page de la DGFiP.

## Exemples

Les noms de ces exemples sont fictifs, repris des tests du dépôt.

**Demande** : « Exemple Facturation est-elle une plateforme agréée ? »
**Réponse attendue**, si la liste lue contient la clé `nom:exemple-facturation` avec le statut
`immatriculee` : oui. « Exemple Facturation » figure dans la liste des plateformes immatriculées, avec sa
date d'immatriculation, sa commune et son site. Termine par : « Source : DGFiP, impots.gouv.fr, liste du
[date_source]. Seule la liste publiée sur impots.gouv.fr fait foi. »

**Demande** : « Combien y a-t-il de plateformes agréées ? »
**Réponse attendue** : lis `nombre` et `nombres`, puis réponds avec la date. Par exemple, pour la liste du
14/11/2026 : 165 plateformes, dont 159 immatriculées et 6 en attente des tests d'interopérabilité. Ce nombre
change : relis toujours la liste.

**Demande** : « Donne-moi le SIREN de la plateforme Exemple Échanges. »
**Réponse attendue** : la liste officielle ne donne pas de SIREN. Donne ce qu'elle contient (nom commercial,
statut, adresse, site), sans chercher à déduire un SIREN du nom.

## Sources

- Source : DGFiP, impots.gouv.fr, Licence Ouverte 2.0, « Je consulte la liste des plateformes agréées »
  (https://www.impots.gouv.fr/je-consulte-la-liste-des-plateformes-agreees). La date de la liste est donnée
  par `date_source`.
- Données et faits repris du dépôt `polygonlab-ai/plateformes-agreees-fr`, version 0.1.1 du 14/11/2026
  (README, `data/`, `schema/plateformes.schema.json`, `tests/`).

Cette skill aide à contrôler et à s'informer. Elle ne remplace pas un conseil juridique, fiscal ou comptable.
