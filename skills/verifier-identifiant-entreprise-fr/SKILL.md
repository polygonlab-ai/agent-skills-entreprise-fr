---
name: verifier-identifiant-entreprise-fr
description: "Contrôle et met en forme un SIREN, un SIRET ou un numéro de TVA intracommunautaire français, et explique pourquoi un numéro est refusé : longueur, caractères, clé de Luhn, règle de La Poste, clé du numéro de TVA. À utiliser dès qu'une demande cite un SIREN, un SIRET, un NIC ou un numéro de TVA qui commence par FR, ou demande de vérifier, valider, formater ou calculer l'un de ces identifiants d'entreprise. Mots-clés : SIREN, SIRET, NIC, numéro de TVA intracommunautaire, clé de Luhn, identifiant d'entreprise, French company identifier, SIREN check, SIRET validation, French VAT number, VAT ID, Luhn checksum."
license: MIT
metadata:
  author: PolygonLab
  version: "0.1.0"
  langue: fr
  relecture: "2026-11-14"
---

# Vérifier un identifiant d'entreprise français

Contrôle un SIREN, un SIRET ou un numéro de TVA intracommunautaire français. Dis s'il est valide, donne sa
forme lisible, et explique en une phrase pourquoi il est refusé.

## Quand utiliser cette skill

- La demande cite un SIREN (9 chiffres), un SIRET (14 chiffres) ou un numéro de TVA qui commence par `FR`.
- La demande veut vérifier, mettre en forme ou comparer un de ces numéros.
- La demande veut calculer le numéro de TVA d'un SIREN.

Pour un code APE ou la NAF 2025, utilise la skill `code-ape-naf-2025`.

## Règle d'or : ne recalcule pas si tu peux exécuter du code

La bibliothèque PHP `polygonlab/identifiants-entreprise-fr` fait ces contrôles, avec des tests. Si tu peux
exécuter du PHP (8.2 ou plus), sers-t'en : c'est plus sûr qu'un calcul fait de tête.

```bash
composer require polygonlab/identifiants-entreprise-fr
```

```php
use PolygonLab\IdentifiantsEntreprise\IdentifiantInvalide;
use PolygonLab\IdentifiantsEntreprise\NumeroTvaIntracom;
use PolygonLab\IdentifiantsEntreprise\Siren;
use PolygonLab\IdentifiantsEntreprise\Siret;

try {
    echo Siren::fromString('111 111 118')->format(), "\n";         // 111 111 118
    echo Siret::fromString('11111111800019')->format(), "\n";      // 111 111 118 00019
    echo NumeroTvaIntracom::fromSiren('111111118')->format(), "\n"; // FR 44 111111118
} catch (IdentifiantInvalide $e) {
    echo $e->getMessage(), "\n"; // la raison du refus, en français
}
```

Chaque classe offre trois fabriques : `fromString()` lève `IdentifiantInvalide` avec la raison,
`tryFromString()` renvoie `null`, `isValid()` renvoie un booléen. Reprends tel quel le message de
l'exception : il dit déjà ce qui ne va pas.

Dépôt : https://github.com/polygonlab-ai/identifiants-entreprise-fr

## Si tu ne peux pas exécuter de code

Applique les règles à la main, dans cet ordre, et montre ton calcul. Le détail de chaque calcul, avec un
exemple chiffré, est dans `references/regles-de-controle.md` : lis-le avant de calculer une clé.

1. **Nettoie la saisie.** Retire les espaces (insécables compris), les points et les tirets. Pour un numéro
   de TVA, passe les lettres en majuscules.
2. **Reconnais le type.** 9 chiffres : SIREN. 14 chiffres : SIRET. `FR` suivi de 11 caractères : numéro de
   TVA. Toute autre forme : dis ce qui est attendu, ne devine pas.
3. **Contrôle les caractères et la longueur**, puis la clé :

| Identifiant | Forme attendue | Clé de contrôle | Forme lisible |
|---|---|---|---|
| SIREN | 9 chiffres | Algorithme de Luhn | `111 111 118` |
| SIRET | 14 chiffres : SIREN (9) puis NIC (5) | Algorithme de Luhn. La Poste (SIREN `356000000`) : somme des chiffres multiple de 5, sauf le siège (NIC `00048`), contrôlé par Luhn | `111 111 118 00019` |
| TVA intracommunautaire | `FR`, clé de 2 caractères, SIREN | SIREN valide, et clé numérique égale à `(12 + 3 × (SIREN mod 97)) mod 97`, sur 2 chiffres | `FR 44 111111118` |

4. **Donne la raison du refus**, une seule : la première rencontrée dans l'ordre des contrôles (caractère
   interdit ou valeur vide, puis longueur ou format, puis clé). Les messages types sont dans
   `references/messages-et-exemples.md`.

Cas particulier du numéro de TVA : une clé qui contient une lettre (chiffres et lettres, sauf I et O) vient
de l'ancien système d'attribution. Elle ne se recalcule pas. Accepte le numéro si le SIREN est valide, et
signale que la clé est de l'ancien système.

## Ce que tu dois toujours dire

- **Valide ne veut pas dire existant.** Une clé juste prouve que le numéro est bien formé, pas qu'une
  entreprise le porte ni qu'elle est en activité. Pour savoir si une entreprise existe, renvoie vers le
  répertoire SIRENE de l'INSEE.
- **Ne corrige jamais un numéro à la place de l'utilisateur.** Une clé fausse signale une erreur de saisie
  quelque part dans le numéro, pas forcément sur le dernier chiffre. Demande de vérifier le numéro à sa
  source.
- **Seuls les numéros de TVA français** (`FR`) sont contrôlés ici. Pour un autre pays, dis que cette skill
  ne le couvre pas.

## Exemples

**Demande** : « Le SIREN 111 111 118 est-il valide ? »
**Réponse attendue** : oui. 9 chiffres, clé de Luhn juste. Forme lisible : `111 111 118`. Rappelle que cela
ne prouve pas que l'entreprise existe.

**Demande** : « Pourquoi le SIRET 11111111800018 est-il refusé ? »
**Réponse attendue** : il a bien 14 chiffres, mais sa clé de contrôle est fausse (algorithme de Luhn).
Message de la bibliothèque : « La clé de contrôle du SIRET 11111111800018 est fausse (algorithme de
Luhn). » Demande de vérifier le numéro à sa source, sans proposer de chiffre corrigé.

**Demande** : « Vérifie le numéro de TVA FR45111111118. »
**Réponse attendue** : refusé. Le SIREN `111111118` est valide, mais la clé `45` est fausse : la clé
attendue est `44`. Numéro attendu pour ce SIREN : `FR 44 111111118`.

Les numéros de ces exemples sont des numéros d'essai, repris des tests de la bibliothèque. Ils ne désignent
aucune entreprise.

## Sources

- Règles, messages et exemples : code et tests du dépôt `polygonlab-ai/identifiants-entreprise-fr`,
  version 0.2.1 du 14/11/2026 (`src/Siren.php`, `src/Siret.php`, `src/NumeroTvaIntracom.php`,
  `tests/`).
- Le SIREN est attribué par l'INSEE, qui tient le répertoire SIRENE (rappelé dans `src/Siren.php` et dans
  le README du dépôt).

Cette skill aide à contrôler et à s'informer. Elle ne remplace pas un conseil juridique, fiscal ou comptable.
