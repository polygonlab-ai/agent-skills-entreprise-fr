# Messages de refus et jeux d'essai

Source : tests du dépôt `polygonlab-ai/identifiants-entreprise-fr`, version 0.2.1 du 14/11/2026
(`tests/SirenTest.php`, `tests/SiretTest.php`, `tests/NumeroTvaIntracomTest.php`). Tous les numéros sont des
numéros d'essai.

Reprends ces formulations quand tu expliques un refus : elles sont celles de la bibliothèque.

## SIREN

| Saisie | Résultat |
|---|---|
| `111111118`, `111 111 118`, `111.111.118`, `111-111-118` | Valide, valeur `111111118` |
| `222222226` | Valide, forme lisible `222 222 226` |
| (vide) | « Le SIREN est vide. » |
| `11111111` | « Le SIREN doit comporter 9 chiffres, 8 reçus. » |
| `1111111180` | « Le SIREN doit comporter 9 chiffres, 10 reçus. » |
| `11111111A` | « Le SIREN ne doit contenir que des chiffres. » |
| `111111117` | « La clé de contrôle du SIREN 111111117 est fausse (algorithme de Luhn). » |
| `111111181` (deux chiffres inversés) | « La clé de contrôle du SIREN 111111181 est fausse (algorithme de Luhn). » |

## SIRET

| Saisie | Résultat |
|---|---|
| `11111111800019`, `111 111 118 00019` | Valide, forme lisible `111 111 118 00019` |
| `222.222.226-00029` | Valide, SIREN `222222226`, NIC `00029` |
| `35600000000001` | Valide (La Poste, somme des chiffres multiple de 5) |
| `35600000000048` | Valide (La Poste, siège, clé de Luhn) |
| (vide) | « Le SIRET est vide. » |
| `1111111180001` | « Le SIRET doit comporter 14 chiffres, 13 reçus. » |
| `111111118` (un SIREN seul) | « Le SIRET doit comporter 14 chiffres, 9 reçus. » |
| `1111111180001O` (lettre O à la place d'un zéro) | « Le SIRET ne doit contenir que des chiffres. » |
| `11111111800018` | « La clé de contrôle du SIRET 11111111800018 est fausse (algorithme de Luhn). » |
| `35600000000002` | « La clé de contrôle du SIRET 35600000000002 est fausse (La Poste : la somme des chiffres doit être un multiple de 5). » |

## Numéro de TVA intracommunautaire

| Saisie | Résultat |
|---|---|
| `FR44111111118`, `FR 44 111111118` | Valide, forme lisible `FR 44 111111118` |
| `fr.46.222.222.226` | Valide, valeur `FR46222222226` |
| `FR-70-555-555-556` | Valide, valeur `FR70555555556` |
| `FRA7111111118` | Valide, clé de l'ancien système |
| (vide) | « Le numéro de TVA intracommunautaire est vide. » |
| `DE123456789` | « Le numéro de TVA intracommunautaire doit respecter le format FR + clé de 2 caractères + SIREN (il doit commencer par « FR »). » |
| `FR4411111111` | « Le numéro de TVA intracommunautaire doit comporter 13 caractères, 12 reçus. » |
| `FR4411111111A` | « Le numéro de TVA intracommunautaire doit respecter le format FR + clé de 2 caractères + SIREN (les 9 derniers caractères sont des chiffres). » |
| `FRO4111111118` | « Le numéro de TVA intracommunautaire doit respecter le format FR + clé de 2 caractères + SIREN (la clé ne contient ni I ni O). » |
| `FR45111111118` | « La clé de contrôle du numéro de TVA intracommunautaire FR45111111118 est fausse (clé attendue : 44). » |
| `FR44111111119` | « La clé de contrôle du SIREN 111111119 est fausse (algorithme de Luhn). » |

## Modèle de réponse

Pour un numéro valide :

> Le SIRET `111 111 118 00019` est bien formé : 14 chiffres, clé de contrôle juste. SIREN `111 111 118`,
> NIC `00019`. Ce contrôle ne dit pas si l'établissement existe ou s'il est en activité.

Pour un numéro refusé :

> Le SIREN `111111117` est refusé : sa clé de contrôle est fausse (algorithme de Luhn). Il y a une erreur de
> saisie quelque part dans le numéro. Vérifiez-le à sa source.
