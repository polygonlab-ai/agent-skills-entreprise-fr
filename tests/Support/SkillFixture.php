<?php

declare(strict_types=1);

namespace PolygonLab\AgentSkillsEntreprise\Tests\Support;

use PolygonLab\AgentSkillsEntreprise\Outils\SkillValidator;

/**
 * Dossier skills/ d'essai, créé dans le dossier temporaire du système : une skill conforme, que chaque test
 * modifie pour provoquer un écart.
 */
final class SkillFixture
{
    public const NAME = 'skill-essai';

    public const HEADER = "name: skill-essai\ndescription: \"Skill d'essai : contrôle un exemple. À utiliser pour les tests.\"\nlicense: MIT\nmetadata:\n  author: PolygonLab\n  version: \"0.1.0\"";

    public const BODY = "# Skill d'essai\n\nLis `references/detail.md` avant de répondre.";

    private function __construct(
        private readonly string $root,
    ) {}

    /**
     * Crée skills/skill-essai/ avec un SKILL.md conforme et le fichier references/detail.md qu'il cite.
     */
    public static function create(): self
    {
        $root = sys_get_temp_dir() . '/agent-skills-' . bin2hex(random_bytes(6));
        mkdir($root . '/skills', 0755, true);
        $fixture = new self($root);
        $fixture->write(SkillValidator::SKILL_FILE, self::document());
        $fixture->write('references/detail.md', "# Détail\n\nUn détail chargé à la demande.\n");

        return $fixture;
    }

    /**
     * Contenu d'un SKILL.md : en-tête, corps, puis mention finale.
     */
    public static function document(string $header = self::HEADER, string $body = self::BODY, ?string $notice = SkillValidator::FINAL_NOTICE): string
    {
        return "---\n" . $header . "\n---\n\n" . $body . "\n" . ($notice !== null ? "\n" . $notice . "\n" : '');
    }

    public function skillsDir(): string
    {
        return $this->root . '/skills';
    }

    public function skillDir(string $name = self::NAME): string
    {
        return $this->skillsDir() . '/' . $name;
    }

    /**
     * Écrit un fichier de la skill ; les dossiers manquants sont créés.
     */
    public function write(string $relative, string $content, string $name = self::NAME): void
    {
        $path = $this->skillDir($name) . '/' . $relative;
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        file_put_contents($path, $content);
    }

    public function remove(string $relative, string $name = self::NAME): void
    {
        unlink($this->skillDir($name) . '/' . $relative);
    }

    /**
     * Renomme le dossier de la skill.
     */
    public function rename(string $to, string $from = self::NAME): void
    {
        rename($this->skillDir($from), $this->skillDir($to));
    }

    /**
     * Efface le dossier d'essai.
     */
    public function delete(): void
    {
        self::erase($this->root);
    }

    private static function erase(string $path): void
    {
        if (is_file($path) || is_link($path)) {
            unlink($path);

            return;
        }
        $entries = is_dir($path) ? scandir($path) : false;
        foreach ($entries === false ? [] : $entries as $entry) {
            if ($entry !== '.' && $entry !== '..') {
                self::erase($path . '/' . $entry);
            }
        }
        if (is_dir($path)) {
            rmdir($path);
        }
    }
}
