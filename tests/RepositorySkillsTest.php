<?php

declare(strict_types=1);

namespace PolygonLab\AgentSkillsEntreprise\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PolygonLab\AgentSkillsEntreprise\Outils\Frontmatter;
use PolygonLab\AgentSkillsEntreprise\Outils\Issue;
use PolygonLab\AgentSkillsEntreprise\Outils\SkillValidator;

/**
 * Les skills publiées dans ce dépôt : conformité, et règles propres au recueil.
 */
final class RepositorySkillsTest extends TestCase
{
    private const SKILLS_DIR = __DIR__ . '/../skills';

    public function testThePublishedSkillsHaveNoIssue(): void
    {
        $issues = array_map(static fn(Issue $issue): string => $issue->format(), SkillValidator::validateAll(self::SKILLS_DIR));

        self::assertSame([], $issues);
    }

    public function testTheCollectionHoldsTheFourSkillsOfTheReadme(): void
    {
        $skills = SkillValidator::skills(self::SKILLS_DIR);

        self::assertSame([
            'code-ape-naf-2025',
            'controler-facture-electronique-fr',
            'plateformes-agreees-facture-electronique',
            'verifier-identifiant-entreprise-fr',
        ], $skills);
        $readme = (string) file_get_contents(__DIR__ . '/../README.md');
        $output = '';
        foreach ($skills as $skill) {
            self::assertStringContainsString('| `' . $skill . '` |', $readme);
            $output .= '[OK] skills/' . $skill . "\n";
        }
        // Sortie du contrôle annoncée par le README, partie « Démarrage rapide ».
        self::assertStringContainsString("```text\n" . $output . "4 skill(s) conforme(s).\n```", $readme);
    }

    public function testTheReadmeQuotesTheFinalNoticeOfTheSkills(): void
    {
        $readme = (string) file_get_contents(__DIR__ . '/../README.md');

        self::assertStringContainsString('> ' . SkillValidator::FINAL_NOTICE, $readme);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function skills(): iterable
    {
        foreach (SkillValidator::skills(self::SKILLS_DIR) as $skill) {
            yield $skill => [$skill];
        }
    }

    #[DataProvider('skills')]
    public function testEachSkillDeclaresItsLicenceVersionAndReviewDate(string $skill): void
    {
        $frontmatter = Frontmatter::parse((string) file_get_contents(self::SKILLS_DIR . '/' . $skill . '/SKILL.md'));
        $metadata = $frontmatter->fields['metadata'] ?? null;

        self::assertSame('MIT', $frontmatter->text('license'));
        self::assertIsArray($metadata);
        self::assertSame('PolygonLab', $metadata['author'] ?? null);
        self::assertSame('fr', $metadata['langue'] ?? null);
        self::assertMatchesRegularExpression('/\A\d+\.\d+\.\d+\z/', $metadata['version'] ?? '');
        self::assertMatchesRegularExpression('/\A\d{4}-\d{2}-\d{2}\z/', $metadata['relecture'] ?? '');
    }

    #[DataProvider('skills')]
    public function testEachSkillPointsToItsPolygonLabRepositoryAndGivesExamples(string $skill): void
    {
        $content = (string) file_get_contents(self::SKILLS_DIR . '/' . $skill . '/SKILL.md');

        self::assertStringContainsString('https://github.com/polygonlab-ai/', $content);
        self::assertGreaterThanOrEqual(2, substr_count($content, '**Demande** :'));
        self::assertSame(substr_count($content, '**Demande** :'), substr_count($content, '**Réponse attendue**'));
        self::assertStringContainsString("\n## Sources\n", $content);
    }

    #[DataProvider('skills')]
    public function testNoSkillShipsScriptsInThisVersion(string $skill): void
    {
        self::assertDirectoryDoesNotExist(self::SKILLS_DIR . '/' . $skill . '/scripts');
    }
}
