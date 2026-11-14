# Règles de contrôle, pas à pas

Source : code et tests du dépôt `polygonlab-ai/identifiants-entreprise-fr`, version 0.2.1 du 14/11/2026.
Les numéros cités sont des numéros d'essai repris de ces tests.

## Nettoyage de la saisie

Avant tout contrôle, retire les espaces (espaces insécables, tabulations et retours à la ligne compris),
les points et les tirets. `111.111.118`, `111-111-118` et `111 111 118` donnent tous `111111118`.

Après nettoyage :

- une valeur vide est refusée (« est vide ») ;
- un SIREN ou un SIRET ne contient que des chiffres ; un signe `+`, une lettre ou un chiffre d'une autre
  écriture est refusé ;
- un numéro de TVA ne contient que des lettres sans accent et des chiffres, après passage en majuscules.

## Algorithme de Luhn (SIREN et SIRET)

1. Pars du dernier chiffre et va vers la gauche.
2. Garde le premier chiffre rencontré tel quel, double le suivant, garde le suivant, double le suivant, et
   ainsi de suite : un chiffre sur deux est doublé.
3. Si un double dépasse 9, retranche 9.
4. Additionne tout. La clé est juste si la somme est un multiple de 10.

Exemple, SIREN `111111118`, lu de droite à gauche :

| Chiffre | 8 | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 |
|---|---|---|---|---|---|---|---|---|---|
| Doublé ? | non | oui | non | oui | non | oui | non | oui | non |
| Valeur | 8 | 2 | 1 | 2 | 1 | 2 | 1 | 2 | 1 |

Somme : 8 + 2 + 1 + 2 + 1 + 2 + 1 + 2 + 1 = 20. Multiple de 10 : la clé est juste.

Exemple, SIRET `11111111800019`, lu de droite à gauche : 9 + 2 + 0 + 0 + 0 + 7 + 1 + 2 + 1 + 2 + 1 + 2 +
1 + 2 = 30. Multiple de 10 : la clé est juste. Le `7` vient du `8` doublé (16), dont on retranche 9.

Pour le SIREN `11111111x`, seul le dernier chiffre 8 donne une clé juste. Pour le SIRET `1111111180001x`,
seul le dernier chiffre 9 donne une clé juste.

## SIRET : SIREN et NIC

Un SIRET compte 14 chiffres : les 9 premiers sont le SIREN de l'entreprise, les 5 derniers sont le NIC
(numéro interne de classement) de l'établissement. `22222222600029` : SIREN `222222226`, NIC `00029`.

L'algorithme de Luhn s'applique aux 14 chiffres ensemble.

## Règle particulière de La Poste

Les établissements de La Poste (SIREN `356000000`) ne suivent pas l'algorithme de Luhn : la somme simple
des 14 chiffres doit être un multiple de 5.

| SIRET | Somme des chiffres | Résultat |
|---|---|---|
| `35600000000001` | 15 | Valide, bien que la clé de Luhn soit fausse |
| `35600000000010` | 15 | Valide |
| `35600000000002` | 16 | Refusé : la somme n'est pas un multiple de 5 |

Exception dans l'exception : le siège de La Poste (NIC `00048`) est contrôlé par l'algorithme de Luhn, comme
tous les autres SIRET. `35600000000048` est valide.

Le SIREN `356000000` est lui-même valide selon l'algorithme de Luhn (somme 10).

## Numéro de TVA intracommunautaire français

Forme : `FR`, une clé de 2 caractères, puis les 9 chiffres du SIREN. 13 caractères après nettoyage.

Contrôles, dans l'ordre :

1. Le numéro commence par `FR`.
2. Il compte 13 caractères.
3. Les 9 derniers caractères sont des chiffres.
4. La clé ne contient ni la lettre I ni la lettre O.
5. Le SIREN est valide (algorithme de Luhn).
6. Si la clé est faite de 2 chiffres, elle vaut `(12 + 3 × (SIREN mod 97)) mod 97`, écrite sur 2 chiffres.

Exemple, SIREN `111111118` :

- `111111118 mod 97` = 43 ;
- `12 + 3 × 43` = 141 ;
- `141 mod 97` = 44.

Clé `44`, numéro `FR44111111118`, forme lisible `FR 44 111111118`.

Autres valeurs d'essai :

| SIREN | Clé | Numéro de TVA |
|---|---|---|
| `111111118` | `44` | `FR44111111118` |
| `222222226` | `46` | `FR46222222226` |
| `555555556` | `70` | `FR70555555556` |
| `000000000` | `12` | `FR12000000000` (la clé s'écrit toujours sur 2 chiffres) |
| `356000000` | `39` | `FR39356000000` |

### Clé de l'ancien système

Une clé qui contient au moins une lettre (chiffres et lettres de A à Z, sauf I et O) vient de l'ancien
système d'attribution. Elle ne se recalcule pas à partir du SIREN.

- Accepte le numéro si le SIREN est valide : `FRA7111111118`, `FR7A111111118`, `FRZZ222222226`.
- Signale que la clé est de l'ancien système et qu'elle n'a pas pu être recalculée.
- Refuse le numéro si le SIREN est faux : `FRA7111111119`.

## Limites

- Aucune vérification d'existence : un numéro valide peut ne correspondre à aucune entreprise, ou à une
  entreprise fermée. La bibliothèque ne contacte ni l'INSEE ni aucun autre service.
- Numéros de TVA français seulement : les autres pays de l'Union européenne ne sont pas contrôlés.
