# Mentions contrôlées et dates d'application

Source : DGFiP, impots.gouv.fr, page « données de facture »
(https://www.impots.gouv.fr/facturation-electronique-donnees-de-facture), qui indique pour chaque donnée la
date à partir de laquelle elle est attendue. Dates et conditions telles que reprises dans le dépôt
`polygonlab-ai/facture-electronique-fr-outils`, version 0.1.1 du 14/11/2026 (règles écrites pour la
version 0.1.0, datée du 13/11/2026).

Cette page s'appuie sur l'article 289 bis du code général des impôts (CGI), l'article 41 septies D de
l'annexe IV au CGI, l'article 242 nonies A de l'annexe II au CGI et, pour le SIREN, l'article R.123-221 du
code de commerce.

Les termes « BT-… » et « BG-… » sont ceux de la norme européenne EN 16931.

## Les quatre mentions ajoutées par le décret n° 2022-1299 du 7 octobre 2022

| Mention | Code stable | Terme EN 16931 | Attendue à partir du | Condition |
|---|---|---|---|---|
| SIREN du client | `SIREN_CLIENT_ABSENT`, `SIREN_CLIENT_INVALIDE` | BT-47 (schéma 0002, ou SIRET en schéma 0009) | 01/09/2026 | Client établi en France, ou pays du client non indiqué |
| Catégorie de l'opération : biens (LB), services (PS) ou les deux (LBPS) | `CATEGORIE_OPERATION_ABSENTE` | BT-23 | 01/09/2026 | Toutes les factures |
| Mention « option pour le paiement de la taxe d'après les débits » | `MENTION_OPTION_DEBITS_ABSENTE` | BT-8 ou note BT-22 | 01/09/2026 | Seulement si le vendeur a opté, et sauf facture de livraison de biens seule (LB) |
| Adresse de livraison des biens | `ADRESSE_LIVRAISON_INCOMPLETE` | BG-15 | 01/09/2027 | Seulement si elle figure sur la facture et diffère de l'adresse du client |

## Les mentions déjà obligatoires avant la réforme

| Mention | Code stable | Terme EN 16931 | Attendue à partir du | Condition |
|---|---|---|---|---|
| Numéro de facture | `NUMERO_ABSENT` | BT-1 | 01/09/2026 | |
| Date d'émission | `DATE_ABSENTE` | BT-2 | 01/09/2026 | |
| Devise | `DEVISE_ABSENTE` | BT-5 | 01/09/2026 | |
| Nom et adresse du vendeur | `NOM_VENDEUR_ABSENT`, `ADRESSE_VENDEUR_INCOMPLETE` | BT-27, BG-5 | 01/09/2026 | |
| Numéro de TVA du vendeur | `TVA_VENDEUR_ABSENTE`, `TVA_VENDEUR_INVALIDE` | BT-31 | 01/09/2026 | Sauf facture entièrement exonérée ou hors champ |
| Nom et adresse du client | `NOM_CLIENT_ABSENT`, `ADRESSE_CLIENT_INCOMPLETE` | BT-44, BG-8 | 01/09/2026 | |
| Numéro de TVA du client | `TVA_CLIENT_ABSENTE` | BT-48 | 01/09/2026 | Opération intracommunautaire ou autoliquidée (catégories de TVA K et AE) |
| Taux de TVA | `TAUX_TVA_ABSENT` | BT-152, BT-119 | 01/09/2026 | Sauf opération hors champ (catégorie de TVA O) |
| Total hors taxe par taux et montant de la TVA | `VENTILATION_TVA_ABSENTE`, `BASE_TVA_ABSENTE`, `MONTANT_TVA_ABSENT` | BG-23, BT-116, BT-117, BT-110 | 01/09/2026 | |
| Totaux hors taxe et toutes taxes comprises | `TOTAL_HT_ABSENT`, `TOTAL_TTC_ABSENT` | BT-109, BT-112 | 01/09/2026 | |
| Lignes de la facture | `LIGNES_ABSENTES` | BG-25 | 01/09/2027 | |
| Désignation, quantité et prix unitaire hors taxe de chaque ligne | `DESIGNATION_ABSENTE`, `QUANTITE_ABSENTE`, `PRIX_UNITAIRE_ABSENT` | BT-153, BT-129, BT-146 | 01/09/2027 | |

Une adresse est complète quand elle porte une ligne, un code postal, une ville et un pays.

Les codes stables ne changent pas d'une version à l'autre de la bibliothèque : utilise-les pour désigner un
manque.

## Comment lire les conditions

- **SIREN du client.** Exigé quand le client est établi en France, ou quand son pays n'est pas indiqué. Un
  client établi à l'étranger n'a pas de SIREN. Le SIREN se lit dans l'identifiant légal du client : schéma
  `0002` (SIREN), ou schéma `0009` (SIRET, dont on garde les 9 premiers chiffres). Un identifiant présent
  avec l'un de ces schémas mais faux donne `SIREN_CLIENT_INVALIDE`.
- **Adresse de livraison.** Le contrôle ne peut pas savoir où les biens ont été livrés. Quand une adresse de
  livraison figure sur la facture et diffère de l'adresse du client, elle doit être complète. Une adresse de
  livraison identique à celle du client n'est pas exigée.
- **Option sur les débits.** Le contrôle ne peut pas savoir si le vendeur a opté : c'est à toi, ou à
  l'utilisateur, de le dire. La mention est alors exigée, sauf pour une facture de livraison de biens seule
  (LB), car l'option ne concerne que les prestations de services.
- **Numéro de TVA du vendeur.** Non exigé quand toutes les catégories de TVA de la facture sont exonérées
  (E) ou hors champ (O). Un numéro qui commence par `FR` mais n'est pas un numéro français valide donne
  `TVA_VENDEUR_INVALIDE`. Un numéro de TVA étranger n'est pas contrôlé.

## Où se lisent la catégorie de l'opération et l'option sur les débits

La page de l'administration ne dit pas dans quels champs du XML ces deux mentions figurent. Les choix
suivants sont une **interprétation de la norme EN 16931**, pas une règle de l'administration.

- **Catégorie de l'opération** : lue dans le type de processus métier (BT-23), qui porte le cadre de
  facturation français. Un code qui commence par B (biens, LB), S (services, PS) ou M (les deux, LBPS),
  suivi d'un chiffre de 1 à 9 : `B1`, `S1`, `M1`. Toute autre valeur donne une catégorie inconnue, jamais
  devinée.
- **Option sur les débits** : reconnue quand le code de la date d'exigibilité de la TVA (BT-8) désigne la
  date de la facture (`5` en CII, `3` en UBL), ou quand une note de la facture (BT-22) reprend la phrase
  « option pour le paiement de la taxe d'après les débits ».

## Ne pas confondre avec le calendrier de l'obligation

Les dates ci-dessus disent à partir de quand une donnée est attendue sur la facture. Le calendrier de
l'obligation d'émettre des factures électroniques est une autre question :

| Qui | Émission | Réception |
|---|---|---|
| Grandes entreprises et entreprises de taille intermédiaire | À partir du 1er septembre 2026 | Dès le 1er septembre 2026 |
| PME et micro-entreprises | À partir du 1er septembre 2027 | Dès le 1er septembre 2026 |

Source : Ministère de l'Économie, « tout savoir sur la facturation électronique »
(https://www.economie.gouv.fr/tout-savoir-sur-la-facturation-electronique-pour-les-entreprises), cité par le
README du dépôt.

## Mentions non contrôlées

Ce contrôle ne couvre pas : rabais, remises et ristournes, date de livraison ou d'exécution, conditions de
paiement, pénalités de retard, indemnité forfaitaire de recouvrement, motif d'exonération, référence de la
facture d'origine sur un avoir, mentions propres à certains régimes (franchise en base, autoliquidation,
marge). Les données transmises à l'administration (e-reporting) ne sont pas contrôlées non plus.

Dis-le quand tu rends un résultat « conforme » : conforme pour les mentions contrôlées, pas pour toutes les
obligations.
