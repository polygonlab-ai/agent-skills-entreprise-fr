```
       ▄▄▀▀▄▄        ____       _                         _          _
    ▄▀▀  ▄▄  ▀▀▄    |  _ \ ___ | |_   _  __ _  ___  _ __ | |    __ _| |__
    █  ▄▀  ▀▄  █    | |_) / _ \| | | | |/ _` |/ _ \| '_ \| |   / _` | '_ \
    █  ▀▄  ▄▀  █    |  __/ (_) | | |_| | (_| | (_) | | | | |__| (_| | |_) |
    ▀▄▄  ▀▀  ▄▄▀    |_|   \___/|_|\__, |\__, |\___/|_| |_|_____\__,_|_.__/
       ▀▀▄▄▀▀                     |___/ |___/
                                   polygonlab.ai
```

# agent-skills-entreprise-fr

> Skills pour agents IA sur l'entreprise française : SIREN, SIRET, TVA, code APE, NAF 2025, facture électronique.

[![CI](https://github.com/polygonlab-ai/agent-skills-entreprise-fr/actions/workflows/ci.yml/badge.svg)](https://github.com/polygonlab-ai/agent-skills-entreprise-fr/actions/workflows/ci.yml)
[![Version](https://img.shields.io/github/v/release/polygonlab-ai/agent-skills-entreprise-fr)](https://github.com/polygonlab-ai/agent-skills-entreprise-fr/releases)
[![Licence](https://img.shields.io/badge/licence-MIT-blue)](LICENSE)

## Pourquoi

Un agent IA généraliste se trompe souvent sur les règles françaises : la clé de contrôle d'un SIRET, le
passage de la NAF rév. 2 à la NAF 2025, les mentions obligatoires d'une facture et leur date d'entrée en
vigueur, la liste des plateformes agréées. Ce dépôt réunit des **skills** en français, sourcées et datées,
qui lui donnent la bonne méthode sur ces sujets.

Une skill est un dossier qui contient un fichier `SKILL.md` : des instructions que l'agent charge quand une
demande s'y rapporte. Le format est ouvert ([Agent Skills](https://agentskills.io)) : la même skill sert à
tous les agents qui le lisent.

Chaque skill s'appuie sur un dépôt PolygonLab qui fait le travail en code ou qui porte les données. La skill
dit à l'agent de s'en servir plutôt que de recalculer quand il le peut.

## Les skills

| Skill | Ce qu'elle fait faire à l'agent | Dépôt PolygonLab associé |
|---|---|---|
| `verifier-identifiant-entreprise-fr` | Contrôler et mettre en forme un SIREN, un SIRET ou un numéro de TVA intracommunautaire français ; expliquer pourquoi un numéro est refusé | [identifiants-entreprise-fr](https://github.com/polygonlab-ai/identifiants-entreprise-fr) |
| `code-ape-naf-2025` | Vérifier un code APE, passer de la NAF rév. 2 à la NAF 2025 et inversement, expliquer la bascule du 1er janvier 2027 | [identifiants-entreprise-fr](https://github.com/polygonlab-ai/identifiants-entreprise-fr) |
| `controler-facture-electronique-fr` | Contrôler les mentions obligatoires d'une facture, avec la date d'entrée en vigueur de chaque mention ; reconnaître CII, UBL et Factur-X | [facture-electronique-fr-outils](https://github.com/polygonlab-ai/facture-electronique-fr-outils) |
| `plateformes-agreees-facture-electronique` | Chercher une plateforme agréée dans la liste officielle, dire où trouver la liste à jour | [plateformes-agreees-fr](https://github.com/polygonlab-ai/plateformes-agreees-fr) |

## Fonctionnalités

- Quatre skills en français, avec des mots-clés anglais dans leur description pour le déclenchement.
- Chaque fait porte sa source officielle et sa date : Insee, DGFiP, textes cités.
- Des exemples de demandes avec la réponse attendue, tirés de numéros et de factures d'essai.
- Des instructions courtes dans `SKILL.md`, le détail dans `references/`, chargé à la demande.
- Un contrôle sans dépendance, `tools/valider-skills.php`, rejoué à chaque publication.

## Installation

Copiez le dossier de la skill voulue dans le dossier de skills de votre agent. L'emplacement de ce dossier
dépend de l'agent : voyez sa documentation. Le format est décrit sur
[agentskills.io](https://agentskills.io).

```bash
git clone https://github.com/polygonlab-ai/agent-skills-entreprise-fr.git
cp -r agent-skills-entreprise-fr/skills/verifier-identifiant-entreprise-fr /chemin/du/dossier/de/skills/
```

Copiez le dossier entier, `references/` compris : `SKILL.md` y renvoie. Gardez le nom du dossier, qui doit
rester identique au champ `name` de la skill.

Pour figer une version, récupérez une étiquette, par exemple `v0.1.0`, au lieu de la branche `main`.

## Démarrage rapide

Une fois la skill `verifier-identifiant-entreprise-fr` installée, demandez à votre agent :

```text
Le SIREN 111 111 118 est-il valide ?
```

Réponse attendue : oui, 9 chiffres et clé de Luhn juste, forme lisible `111 111 118`, avec le rappel qu'un
numéro bien formé ne prouve pas que l'entreprise existe. `111 111 118` est un numéro d'essai.

Pour vérifier que les skills de votre copie sont conformes au format :

```bash
php tools/valider-skills.php
```

Sortie attendue (un test vérifie qu'elle est exactement celle-ci) :

```text
[OK] skills/code-ape-naf-2025
[OK] skills/controler-facture-electronique-fr
[OK] skills/plateformes-agreees-facture-electronique
[OK] skills/verifier-identifiant-entreprise-fr
4 skill(s) conforme(s).
```

## Utilisation

### Ce que contient une skill

```text
skills/verifier-identifiant-entreprise-fr/
├── SKILL.md                          instructions, moins de 500 lignes
└── references/
    ├── regles-de-controle.md         détail des calculs, lu à la demande
    └── messages-et-exemples.md       messages de refus et jeux d'essai
```

`SKILL.md` commence par un en-tête YAML : `name` (identique au nom du dossier), `description` (ce que fait
la skill et quand l'utiliser), `license`, et `metadata` avec la version et la date de relecture. Chaque skill
se termine par la même mention, rappelée plus bas.

### Avec ou sans exécution de code

- **L'agent peut exécuter du PHP** : la skill lui fait installer la bibliothèque associée
  (`composer require polygonlab/…`) et s'en servir. C'est le plus sûr.
- **L'agent ne peut pas exécuter de code** : la skill lui donne les règles à appliquer à la main, et lui dit
  ce qu'il ne doit pas affirmer sans la table ou la liste officielle.
- **Les données changent** (liste des plateformes agréées) : la skill fait lire le fichier JSON publié,
  jamais répondre de mémoire.

### Contrôler vos propres skills

Le contrôle fonctionne sur n'importe quel dossier de skills au format Agent Skills :

```bash
php tools/valider-skills.php --tous /chemin/de/vos/skills
```

Pour chaque dossier, il vérifie : la présence de `SKILL.md` ; l'en-tête YAML ; `name` en minuscules,
chiffres et tirets, 64 caractères au plus, identique au nom du dossier ; `description` non vide, 1 024
caractères au plus ; moins de 500 lignes ; des renvois vers `references/` qui existent, à un seul niveau de
profondeur ; la mention finale ; l'absence d'adresse e-mail.

Au premier écart, il s'arrête avec un code de sortie non nul, le fichier et la raison :

```text
[ÉCART] skills/ma-skill/SKILL.md : « name » vaut « autre » : il doit être identique au nom du dossier, « ma-skill »
```

La mention finale et l'absence d'adresse e-mail sont des règles de ce recueil, pas du format Agent Skills.

## Configuration

| Option | Type | Valeur par défaut | Rôle |
|---|---|---|---|
| `[dossier]` | chemin | `skills/` | Dossier de skills à contrôler |
| `--tous` | option | non | Affiche tous les écarts, pas seulement le premier |
| `--aide` | option | non | Affiche l'aide |

Codes de sortie : `0` toutes les skills sont conformes, `1` au moins un écart, `2` arguments invalides.

## Signaler une erreur

Une règle fausse, une date dépassée, une source qui a changé : ouvrez un
[ticket](https://github.com/polygonlab-ai/agent-skills-entreprise-fr/issues), avec la skill concernée, la
phrase en cause et la source officielle qui la contredit. Une skill qui affirme une chose fausse est un
défaut, traité en priorité.

## Rythme de relecture

Les skills sont relues **chaque mois** : sources officielles, dates, versions des dépôts associés. La date de
la dernière relecture est dans l'en-tête de chaque `SKILL.md` (`metadata.relecture`). Une relecture qui change
une skill donne une nouvelle version, décrite dans le [journal des changements](CHANGELOG.md).

## Sources et licences des données

Les skills ne contiennent aucun fait de mémoire : chaque règle, date ou exemple vient d'un dépôt PolygonLab
publié, qui cite lui-même sa source officielle.

| Sujet | Source officielle | Dépôt |
|---|---|---|
| SIREN, SIRET, numéro de TVA | Règles contrôlées par les tests du dépôt | identifiants-entreprise-fr, version 0.2.1 |
| NAF rév. 2, NAF 2025, table de passage | Source : Insee, [insee.fr/fr/information/8181066](https://www.insee.fr/fr/information/8181066), Licence Ouverte 2.0. NAF 2025 et tables de passage dans leur édition d'octobre 2026, NAF rév. 2 dans son édition de 2008 | identifiants-entreprise-fr, version 0.2.1 |
| Mentions obligatoires des factures | Source : DGFiP, impots.gouv.fr, [données de facture](https://www.impots.gouv.fr/facturation-electronique-donnees-de-facture) | facture-electronique-fr-outils, version 0.1.1 |
| Plateformes agréées | Source : DGFiP, impots.gouv.fr, [liste des plateformes agréées](https://www.impots.gouv.fr/je-consulte-la-liste-des-plateformes-agreees), Licence Ouverte 2.0 | plateformes-agreees-fr, version 0.1.1 |

Le texte des skills et le code du contrôle sont sous licence MIT.

## Avertissement

Chaque skill se termine par cette mention :

> Cette skill aide à contrôler et à s'informer. Elle ne remplace pas un conseil juridique, fiscal ou comptable.

## Compatibilité

Les skills suivent le format ouvert [Agent Skills](https://agentskills.io/specification) et se lisent avec
tout agent compatible. Le contrôle `tools/valider-skills.php` demande PHP 8.2, 8.3 ou 8.4, sans extension
particulière ni bibliothèque : `vendor/` n'est pas nécessaire.

## Tests

```bash
php tools/valider-skills.php   # contrôle des skills, sans dépendance
composer install
composer test                  # PHPUnit : tests du contrôle
composer analyse               # PHPStan, niveau maximal
composer style                 # PHP-CS-Fixer, PER Coding Style
```

Les tests couvrent une skill conforme et chaque cas d'écart, sur des dossiers d'essai créés à la volée.

## Feuille de route

- Version 0.2.0 : dossier `scripts/` dans les skills, pour que l'agent lance le contrôle d'un identifiant ou
  la lecture de la liste des plateformes sans écrire de code. La version 0.1.0 ne contient que des
  instructions et des références.

## Contribuer

Voir [CONTRIBUTING.md](https://github.com/polygonlab-ai/.github/blob/main/CONTRIBUTING.md).

## Sécurité

Une faille se signale en privé, jamais dans un ticket public : voir
[SECURITY.md](https://github.com/polygonlab-ai/.github/blob/main/SECURITY.md).

## Licence

Licence MIT : voir [LICENSE](LICENSE). Données citées : voir « Sources et licences des données ».

---
— Conçu et développé par PolygonLab · polygonlab.ai · Licence MIT
