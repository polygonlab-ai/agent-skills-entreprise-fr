<?php

declare(strict_types=1);

namespace PolygonLab\AgentSkillsEntreprise\Outils;

/**
 * Lecture de l'en-tête YAML d'un fichier SKILL.md, sans bibliothèque.
 *
 * Seule une petite partie de YAML est acceptée, celle qui se lit de la même façon partout :
 *   - une clé par ligne, « cle: valeur », la valeur sur la même ligne ;
 *   - valeur simple, entre guillemets doubles ("...") ou entre apostrophes ('...') ;
 *   - un seul niveau d'imbrication (« metadata: » suivi de lignes « cle: valeur » en retrait).
 * Tout le reste (listes, valeurs sur plusieurs lignes, ancres, valeur simple que YAML lirait comme un nombre
 * ou un booléen) est refusé avec un message, jamais ignoré : une skill doit se charger à l'identique dans
 * tous les agents.
 */
final class Frontmatter
{
    /** Ligne qui ouvre et ferme l'en-tête. */
    public const DELIMITER = '---';

    private const KEY = '[A-Za-z][A-Za-z0-9_-]*';

    /** Valeurs simples que YAML ne lit pas comme du texte : nombres, booléens, valeur nulle. */
    private const NOT_A_STRING = '/\A(?:[-+]?(?:\d[\d_]*)?\.?\d+(?:[eE][-+]?\d+)?|0x[0-9a-fA-F]+|0o[0-7]+|[-+]?\.(?:inf|Inf|INF)|\.(?:nan|NaN|NAN)|~|null|Null|NULL|true|True|TRUE|false|False|FALSE|yes|Yes|YES|no|No|NO|on|On|ON|off|Off|OFF)\z/';

    /**
     * @param array<string, string|array<string, string>> $fields champs de l'en-tête, dans l'ordre du fichier
     * @param int                                         $bodyLine numéro de la première ligne du corps
     */
    private function __construct(
        public readonly array $fields,
        public readonly string $body,
        public readonly int $bodyLine,
    ) {}

    /**
     * Sépare l'en-tête du corps et lit les champs.
     *
     * @throws FrontmatterError si l'en-tête est absent, mal fermé ou illisible
     */
    public static function parse(string $content): self
    {
        $lines = explode("\n", str_replace("\r\n", "\n", $content));
        if (rtrim($lines[0]) !== self::DELIMITER) {
            throw FrontmatterError::at(1, 'l\'en-tête YAML est absent : la première ligne doit être « --- »');
        }
        $end = null;
        for ($i = 1, $count = count($lines); $i < $count; ++$i) {
            if (rtrim($lines[$i]) === self::DELIMITER) {
                $end = $i;
                break;
            }
        }
        if ($end === null) {
            throw FrontmatterError::at(1, 'l\'en-tête YAML n\'est pas fermé : une seconde ligne « --- » est attendue');
        }

        return new self(
            self::fields(array_slice($lines, 1, $end - 1)),
            implode("\n", array_slice($lines, $end + 1)),
            $end + 2,
        );
    }

    /**
     * Valeur d'un champ de texte, ou null s'il est absent ou s'il porte des sous-champs.
     */
    public function text(string $key): ?string
    {
        $value = $this->fields[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * @param list<string> $lines lignes de l'en-tête, sans les deux lignes « --- »
     *
     * @return array<string, string|array<string, string>>
     */
    private static function fields(array $lines): array
    {
        $fields = [];
        $declaredAt = [];
        $parent = null;
        foreach ($lines as $index => $raw) {
            $number = $index + 2;
            $line = rtrim($raw);
            if ($line === '' || str_starts_with(ltrim($line), '#')) {
                continue;
            }
            if (str_contains($line, "\t")) {
                throw FrontmatterError::at($number, 'tabulation interdite dans l\'en-tête YAML : utiliser des espaces');
            }
            if (preg_match('/\A(?<indent> *)(?<key>' . self::KEY . '):(?: +(?<value>.*))?\z/', $line, $match) !== 1) {
                throw FrontmatterError::at($number, 'ligne illisible : la forme attendue est « cle: valeur »');
            }
            $key = $match['key'];
            $value = $match['value'] ?? '';
            if ($match['indent'] !== '') {
                if ($parent === null) {
                    throw FrontmatterError::at($number, sprintf('retrait inattendu devant « %s »', $key));
                }
                $children = $fields[$parent];
                if (!is_array($children)) {
                    throw FrontmatterError::at($number, sprintf('retrait inattendu devant « %s »', $key));
                }
                if (array_key_exists($key, $children)) {
                    throw FrontmatterError::at($number, sprintf('clé « %s » en double dans « %s »', $key, $parent));
                }
                if ($value === '') {
                    throw FrontmatterError::at($number, sprintf('valeur absente pour « %s » : un seul niveau d\'imbrication est accepté', $key));
                }
                $children[$key] = self::scalar($value, $number);
                $fields[$parent] = $children;
                continue;
            }
            if (array_key_exists($key, $fields)) {
                throw FrontmatterError::at($number, sprintf('clé « %s » en double', $key));
            }
            if ($value === '') {
                // Clé sans valeur : ses sous-champs suivent, en retrait.
                $fields[$key] = [];
                $declaredAt[$key] = $number;
                $parent = $key;
                continue;
            }
            $fields[$key] = self::scalar($value, $number);
            $parent = null;
        }
        foreach ($fields as $key => $value) {
            if ($value === []) {
                throw FrontmatterError::at($declaredAt[$key] ?? 1, sprintf('valeur absente pour « %s »', $key));
            }
        }

        return $fields;
    }

    /**
     * @param non-empty-string $value
     */
    private static function scalar(string $value, int $number): string
    {
        $first = $value[0];
        if ($first === '"') {
            return self::doubleQuoted($value, $number);
        }
        if ($first === '\'') {
            return self::singleQuoted($value, $number);
        }
        if ($first === '|' || $first === '>') {
            throw FrontmatterError::at($number, 'valeur sur plusieurs lignes (« | » ou « > ») non prise en charge : écrire la valeur sur une ligne, entre guillemets');
        }
        if (str_contains('[]{}&*!%@`,?#', $first) || $value === '-' || str_starts_with($value, '- ')) {
            throw FrontmatterError::at($number, sprintf('valeur qui commence par « %s » : la mettre entre guillemets (les listes ne sont pas prises en charge)', $first));
        }
        if (str_contains($value, ': ') || str_ends_with($value, ':') || str_contains($value, ' #')) {
            throw FrontmatterError::at($number, 'valeur qui contient « : » ou « # » : la mettre entre guillemets');
        }
        if (preg_match(self::NOT_A_STRING, $value) === 1) {
            throw FrontmatterError::at($number, sprintf('« %s » ne serait pas lu comme un texte : le mettre entre guillemets', $value));
        }

        return $value;
    }

    private static function doubleQuoted(string $value, int $number): string
    {
        $result = '';
        $length = strlen($value);
        for ($i = 1; $i < $length; ++$i) {
            $char = $value[$i];
            if ($char === '"') {
                if ($i !== $length - 1) {
                    throw FrontmatterError::at($number, 'texte après le guillemet fermant (un guillemet dans la valeur s\'écrit « \" »)');
                }

                return $result;
            }
            if ($char !== '\\') {
                $result .= $char;
                continue;
            }
            $next = $value[$i + 1] ?? '';
            $result .= match ($next) {
                '"' => '"',
                '\\' => '\\',
                'n' => "\n",
                't' => "\t",
                default => throw FrontmatterError::at($number, sprintf('séquence « \%s » non prise en charge entre guillemets', $next)),
            };
            ++$i;
        }

        throw FrontmatterError::at($number, 'guillemet fermant absent');
    }

    private static function singleQuoted(string $value, int $number): string
    {
        if (strlen($value) < 2 || !str_ends_with($value, '\'')) {
            throw FrontmatterError::at($number, 'apostrophe fermante absente');
        }
        $inner = substr($value, 1, -1);
        if (str_contains(str_replace('\'\'', '', $inner), '\'')) {
            throw FrontmatterError::at($number, 'apostrophe seule dans une valeur entre apostrophes : la doubler (« \'\' »)');
        }

        return str_replace('\'\'', '\'', $inner);
    }
}
