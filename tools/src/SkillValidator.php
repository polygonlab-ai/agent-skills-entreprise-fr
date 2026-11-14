<?php

declare(strict_types=1);

namespace PolygonLab\AgentSkillsEntreprise\Outils;

/**
 * Contrôle des skills d'un dossier skills/ (format ouvert Agent Skills, agentskills.io).
 *
 * Pour chaque dossier de skill :
 *   1. le fichier SKILL.md est présent ;
 *   2. il commence par un en-tête YAML lisible, sans champ inconnu ;
 *   3. « name » : minuscules, chiffres et tirets, 64 caractères au plus, identique au nom du dossier ;
 *   4. « description » : non vide, 1 024 caractères au plus ;
 *   5. le fichier fait moins de 500 lignes et son corps n'est pas vide ;
 *   6. chaque renvoi vers references/ désigne un fichier présent, chaque fichier de references/ est cité
 *      par SKILL.md, et un fichier de references/ ne renvoie pas vers un autre (un seul niveau) ;
 *   7. la mention finale est la dernière ligne de SKILL.md ;
 *   8. aucun fichier de la skill ne contient d'adresse e-mail.
 * Les écarts sont rendus dans l'ordre des dossiers, puis dans l'ordre de cette liste.
 */
final class SkillValidator
{
    public const SKILL_FILE = 'SKILL.md';

    public const REFERENCES_DIR = 'references';

    /** Dernière ligne exigée de chaque SKILL.md. */
    public const FINAL_NOTICE = 'Cette skill aide à contrôler et à s\'informer. Elle ne remplace pas un conseil juridique, fiscal ou comptable.';

    public const NAME_MAX_LENGTH = 64;

    public const DESCRIPTION_MAX_LENGTH = 1024;

    public const COMPATIBILITY_MAX_LENGTH = 500;

    /** Un fichier SKILL.md compte moins de lignes que cette valeur. */
    public const LINE_LIMIT = 500;

    /** Champs de l'en-tête prévus par la spécification. */
    private const TEXT_FIELDS = ['name', 'description', 'license', 'compatibility', 'allowed-tools'];

    private const MAP_FIELD = 'metadata';

    /** Mots en minuscules et chiffres, séparés par un seul tiret, sans tiret au début ni à la fin. */
    private const NAME_PATTERN = '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/';

    /** Chemin d'un fichier de references/ cité dans un texte. */
    private const REFERENCE_PATTERN = '~(?<![A-Za-z0-9_./-])references/[A-Za-z0-9_.-]+(?:/[A-Za-z0-9_.-]+)*~';

    private const EMAIL_PATTERN = '/[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}/';

    /**
     * Contrôle tous les dossiers de skill d'un dossier skills/.
     *
     * @return list<Issue> écarts relevés ; liste vide si tout est conforme
     */
    public static function validateAll(string $skillsDir): array
    {
        $root = rtrim($skillsDir, '/');
        $label = basename($root);
        if (!is_dir($root)) {
            return [new Issue($label, 'dossier des skills introuvable')];
        }
        $issues = [];
        foreach (self::entries($root) as $entry) {
            if (!in_array($entry, self::skills($root), true)) {
                $issues[] = new Issue($label . '/' . $entry, 'seuls des dossiers de skill sont attendus ici');
                continue;
            }
            $issues = [...$issues, ...self::validateSkill($root . '/' . $entry, $label . '/' . $entry)];
        }
        if (self::skills($root) === []) {
            $issues[] = new Issue($label, 'aucune skill : au moins un dossier de skill est attendu');
        }

        return $issues;
    }

    /**
     * Noms des dossiers de skill d'un dossier skills/, triés.
     *
     * @return list<string>
     */
    public static function skills(string $skillsDir): array
    {
        $root = rtrim($skillsDir, '/');

        return array_values(array_filter(
            self::entries($root),
            static fn(string $entry): bool => is_dir($root . '/' . $entry) && !is_link($root . '/' . $entry),
        ));
    }

    /**
     * Contrôle un dossier de skill.
     *
     * @param string|null $label chemin affiché dans les écarts ; par défaut, le nom du dossier
     *
     * @return list<Issue>
     */
    public static function validateSkill(string $skillDir, ?string $label = null): array
    {
        $dir = rtrim($skillDir, '/');
        $label ??= basename($dir);
        $file = $label . '/' . self::SKILL_FILE;
        $path = $dir . '/' . self::SKILL_FILE;
        if (!is_file($path) || is_link($path)) {
            return [new Issue($file, 'fichier absent : chaque dossier de skill contient un fichier ' . self::SKILL_FILE)];
        }
        $content = (string) file_get_contents($path);
        if (preg_match('//u', $content) !== 1) {
            return [new Issue($file, 'le fichier n\'est pas en UTF-8')];
        }
        try {
            $frontmatter = Frontmatter::parse($content);
        } catch (FrontmatterError $error) {
            return [new Issue($file, 'en-tête YAML : ' . $error->getMessage())];
        }

        $issues = [];
        foreach (self::fieldIssues($frontmatter, basename($dir)) as $reason) {
            $issues[] = new Issue($file, $reason);
        }
        $lines = substr_count(rtrim($content, "\n"), "\n") + 1;
        if ($lines >= self::LINE_LIMIT) {
            $issues[] = new Issue($file, sprintf('%d lignes : moins de %d lignes attendues, le détail va dans %s/', $lines, self::LINE_LIMIT, self::REFERENCES_DIR));
        }
        if (trim(str_replace(self::FINAL_NOTICE, '', $frontmatter->body)) === '') {
            $issues[] = new Issue($file, 'aucune instruction après l\'en-tête');
        }
        $issues = [...$issues, ...self::referenceIssues($dir, $label, $frontmatter->body)];
        if (self::lastLine($content) !== self::FINAL_NOTICE) {
            $issues[] = new Issue($file, 'mention finale absente : la dernière ligne doit être « ' . self::FINAL_NOTICE . ' »');
        }

        return [...$issues, ...self::emailIssues($dir, $label)];
    }

    /**
     * @return list<string> raisons des écarts de l'en-tête
     */
    private static function fieldIssues(Frontmatter $frontmatter, string $directory): array
    {
        $reasons = [];
        foreach ($frontmatter->fields as $key => $value) {
            if ($key === self::MAP_FIELD) {
                if (!is_array($value)) {
                    $reasons[] = sprintf('« %s » : des sous-champs « cle: valeur » sont attendus, en retrait', self::MAP_FIELD);
                }
                continue;
            }
            if (!in_array($key, self::TEXT_FIELDS, true)) {
                $reasons[] = sprintf('champ « %s » inconnu de la spécification (champs admis : %s, %s)', $key, implode(', ', self::TEXT_FIELDS), self::MAP_FIELD);
            } elseif (!is_string($value)) {
                $reasons[] = sprintf('« %s » : un texte est attendu, pas des sous-champs', $key);
            } elseif (trim($value) === '') {
                $reasons[] = sprintf('« %s » est vide', $key);
            }
        }

        $name = $frontmatter->text('name');
        if (!array_key_exists('name', $frontmatter->fields)) {
            $reasons[] = 'champ « name » absent';
        } elseif ($name !== null && trim($name) !== '') {
            if (preg_match(self::NAME_PATTERN, $name) !== 1) {
                $reasons[] = sprintf('« name » : « %s » n\'est pas conforme (minuscules, chiffres et tirets ; pas de tiret au début, à la fin, ni deux tirets de suite)', $name);
            } else {
                if (strlen($name) > self::NAME_MAX_LENGTH) {
                    $reasons[] = sprintf('« name » : %d caractères, %d au plus', strlen($name), self::NAME_MAX_LENGTH);
                }
                if ($name !== $directory) {
                    $reasons[] = sprintf('« name » vaut « %s » : il doit être identique au nom du dossier, « %s »', $name, $directory);
                }
            }
        }

        $description = $frontmatter->text('description');
        if (!array_key_exists('description', $frontmatter->fields)) {
            $reasons[] = 'champ « description » absent';
        } elseif ($description !== null && self::length($description) > self::DESCRIPTION_MAX_LENGTH) {
            $reasons[] = sprintf('« description » : %d caractères, %d au plus', self::length($description), self::DESCRIPTION_MAX_LENGTH);
        }

        $compatibility = $frontmatter->text('compatibility');
        if ($compatibility !== null && self::length($compatibility) > self::COMPATIBILITY_MAX_LENGTH) {
            $reasons[] = sprintf('« compatibility » : %d caractères, %d au plus', self::length($compatibility), self::COMPATIBILITY_MAX_LENGTH);
        }

        return $reasons;
    }

    /**
     * @return list<Issue>
     */
    private static function referenceIssues(string $dir, string $label, string $body): array
    {
        $issues = [];
        $cited = self::citedReferences($body);
        foreach ($cited as $reference) {
            $path = $dir . '/' . $reference;
            if (str_contains($reference, '..') || !is_file($path) || is_link($path)) {
                $issues[] = new Issue($label . '/' . self::SKILL_FILE, sprintf('renvoi vers « %s » : ce fichier n\'existe pas dans le dossier de la skill', $reference));
            }
        }
        foreach (self::files($dir . '/' . self::REFERENCES_DIR) as $relative) {
            $reference = self::REFERENCES_DIR . '/' . $relative;
            if (!in_array($reference, $cited, true)) {
                $issues[] = new Issue($label . '/' . $reference, sprintf('fichier jamais cité par %s : l\'agent ne le lira pas', self::SKILL_FILE));
            }
            $nested = self::citedReferences((string) file_get_contents($dir . '/' . $reference));
            if ($nested !== []) {
                $issues[] = new Issue($label . '/' . $reference, sprintf('renvoi vers « %s » : un fichier de %s/ ne renvoie pas vers un autre (un seul niveau de profondeur)', $nested[0], self::REFERENCES_DIR));
            }
        }

        return $issues;
    }

    /**
     * @return list<Issue>
     */
    private static function emailIssues(string $dir, string $label): array
    {
        $issues = [];
        foreach (self::files($dir) as $relative) {
            $lines = explode("\n", (string) file_get_contents($dir . '/' . $relative));
            foreach ($lines as $index => $line) {
                if (preg_match(self::EMAIL_PATTERN, $line) === 1) {
                    $issues[] = new Issue($label . '/' . $relative, sprintf('adresse e-mail à la ligne %d : une skill n\'en contient aucune', $index + 1));
                    break;
                }
            }
        }

        return $issues;
    }

    /**
     * Chemins « references/... » cités dans un texte, sans doublon, dans l'ordre de lecture.
     *
     * @return list<string>
     */
    private static function citedReferences(string $text): array
    {
        preg_match_all(self::REFERENCE_PATTERN, $text, $matches);
        $cited = [];
        foreach ($matches[0] as $reference) {
            $cited[] = rtrim($reference, '.');
        }

        return array_values(array_unique($cited));
    }

    /**
     * Dernière ligne non vide d'un texte.
     */
    private static function lastLine(string $content): string
    {
        $text = rtrim(str_replace("\r\n", "\n", $content));
        $position = strrpos($text, "\n");

        return trim($position === false ? $text : substr($text, $position + 1));
    }

    /**
     * Nombre de caractères d'un texte UTF-8.
     */
    private static function length(string $text): int
    {
        return (int) preg_match_all('/./su', $text);
    }

    /**
     * Entrées d'un dossier, triées, sans « . » ni « .. ».
     *
     * @return list<string>
     */
    private static function entries(string $dir): array
    {
        $entries = is_dir($dir) ? scandir($dir) : false;
        if ($entries === false) {
            return [];
        }

        return array_values(array_filter($entries, static fn(string $entry): bool => $entry !== '.' && $entry !== '..'));
    }

    /**
     * Fichiers d'un dossier et de ses sous-dossiers, en chemins relatifs triés ; liste vide si le dossier manque.
     *
     * @return list<string>
     */
    private static function files(string $dir, string $prefix = ''): array
    {
        if (!is_dir($dir)) {
            return [];
        }
        $files = [];
        foreach (self::entries($dir) as $entry) {
            $path = $dir . '/' . $entry;
            if (is_dir($path) && !is_link($path)) {
                $files = [...$files, ...self::files($path, $prefix . $entry . '/')];
            } elseif (is_file($path)) {
                $files[] = $prefix . $entry;
            }
        }

        return $files;
    }
}
