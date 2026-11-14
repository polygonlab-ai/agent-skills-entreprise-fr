# Journal des changements

Toutes les évolutions notables de ce dépôt sont décrites ici. Les skills sont relues chaque mois : une
relecture qui change une skill donne une nouvelle version.

Le format suit [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) et le projet respecte
le [versionnage sémantique](https://semver.org/lang/fr/).

## [0.1.0] - 2026-11-14 - Première publication

### Ajouté

- Skill `verifier-identifiant-entreprise-fr` : contrôle et mise en forme d'un SIREN, d'un SIRET ou d'un numéro
  de TVA intracommunautaire français, explication des refus (longueur, caractères, clé de Luhn, règle de
  La Poste, clé du numéro de TVA).
- Skill `code-ape-naf-2025` : contrôle d'un code APE, passage de la NAF rév. 2 à la NAF 2025 et inversement,
  bascule du 1er janvier 2027, types de passage. Source : Insee, édition d'octobre 2026.
- Skill `controler-facture-electronique-fr` : mentions obligatoires d'une facture avec la date à partir de
  laquelle chacune est attendue (1er septembre 2026 ou 1er septembre 2027), reconnaissance des formats CII,
  UBL et Factur-X. Source : DGFiP, impots.gouv.fr.
- Skill `plateformes-agreees-facture-electronique` : recherche d'une plateforme agréée dans la liste
  officielle de la DGFiP, lue au moment de répondre, avec sa date.
- Chaque skill renvoie vers le dépôt PolygonLab qui fait le travail en code ou porte les données, donne des
  exemples de demandes avec la réponse attendue, et se termine par la mention « Cette skill aide à contrôler
  et à s'informer. Elle ne remplace pas un conseil juridique, fiscal ou comptable. »
- `tools/valider-skills.php` : contrôle sans dépendance des skills (présence de `SKILL.md`, en-tête YAML,
  champs `name` et `description`, moins de 500 lignes, renvois vers `references/`, mention finale, aucune
  adresse e-mail), avec ses tests.

[0.1.0]: https://github.com/polygonlab-ai/agent-skills-entreprise-fr/releases/tag/v0.1.0

---
— Conçu et développé par PolygonLab · polygonlab.ai · Licence MIT
