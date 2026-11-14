<?php

declare(strict_types=1);

namespace PolygonLab\AgentSkillsEntreprise\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PolygonLab\AgentSkillsEntreprise\Outils\Issue;
use PolygonLab\AgentSkillsEntreprise\Outils\SkillValidator;
use PolygonLab\AgentSkillsEntreprise\Tests\Support\SkillFixture;

final class SkillValidatorTest extends TestCase
{
    private SkillFixture $fixture;

    protected function setUp(): void
    {
        $this->fixture = SkillFixture::create();
    }

    protected function tearDown(): void
    {
        $this->fixture->delete();
    }

    public function testAConformingSkillHasNoIssue(): void
    {
        self::assertSame([], self::formats(SkillValidator::validateAll($this->fixture->skillsDir())));
        self::assertSame([], self::formats(SkillValidator::validateSkill($this->fixture->skillDir())));
        self::assertSame([SkillFixture::NAME], SkillValidator::skills($this->fixture->skillsDir()));
    }

    /**
     * @return iterable<string, array{string, non-empty-string}>
     */
    public static function headers(): iterable
    {
        $description = 'description: "Skill d\'essai."';

        yield 'en-tête YAML absent' => ['', 'en-tête YAML : ligne 1 : l\'en-tête YAML est absent'];
        yield 'en-tête YAML illisible' => ["name: skill-essai\ndescription: Contrôle : un exemple", 'en-tête YAML : ligne 3 : valeur qui contient « : » ou « # »'];
        yield 'champ inconnu' => ["name: skill-essai\n" . $description . "\nversion: \"0.1.0\"", 'champ « version » inconnu de la spécification'];
        yield 'name absent' => [$description, 'champ « name » absent'];
        yield 'name vide' => ["name: \"\"\n" . $description, '« name » est vide'];
        yield 'name avec une majuscule' => ["name: Skill-essai\n" . $description, '« name » : « Skill-essai » n\'est pas conforme'];
        yield 'name avec un tiret bas' => ["name: skill_essai\n" . $description, '« name » : « skill_essai » n\'est pas conforme'];
        yield 'name qui commence par un tiret' => ["name: \"-skill-essai\"\n" . $description, '« name » : « -skill-essai » n\'est pas conforme'];
        yield 'name avec deux tirets de suite' => ["name: skill--essai\n" . $description, '« name » : « skill--essai » n\'est pas conforme'];
        yield 'name différent du dossier' => ["name: autre-skill\n" . $description, '« name » vaut « autre-skill » : il doit être identique au nom du dossier, « skill-essai »'];
        yield 'name avec des sous-champs' => ["name:\n  valeur: skill-essai\n" . $description, '« name » : un texte est attendu, pas des sous-champs'];
        yield 'description absente' => ['name: skill-essai', 'champ « description » absent'];
        yield 'description vide' => ["name: skill-essai\ndescription: \"  \"", '« description » est vide'];
        yield 'description trop longue' => ["name: skill-essai\ndescription: \"" . str_repeat('é', 1025) . '"', '« description » : 1025 caractères, 1024 au plus'];
        yield 'compatibility trop longue' => ["name: skill-essai\n" . $description . "\ncompatibility: \"" . str_repeat('a', 501) . '"', '« compatibility » : 501 caractères, 500 au plus'];
        yield 'metadata sans sous-champs' => ["name: skill-essai\n" . $description . "\nmetadata: \"0.1.0\"", '« metadata » : des sous-champs « cle: valeur » sont attendus'];
    }

    /**
     * @param non-empty-string $reason
     */
    #[DataProvider('headers')]
    public function testAHeaderDeviationIsReported(string $header, string $reason): void
    {
        $content = $header === '' ? SkillFixture::BODY . "\n\n" . SkillValidator::FINAL_NOTICE . "\n" : SkillFixture::document($header);
        $this->fixture->write(SkillValidator::SKILL_FILE, $content);

        $this->assertReported('skills/skill-essai/SKILL.md', $reason);
    }

    public function testTheLimitsThemselvesAreAccepted(): void
    {
        $name = str_repeat('a', 64);
        $this->fixture->rename($name);
        $header = 'name: ' . $name . "\ndescription: \"" . str_repeat('é', 1024) . "\"\ncompatibility: \"" . str_repeat('a', 500) . '"';
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document($header), $name);

        self::assertSame([], self::formats(SkillValidator::validateAll($this->fixture->skillsDir())));
    }

    public function testANameLongerThan64CharactersIsReported(): void
    {
        $name = str_repeat('a', 65);
        $this->fixture->rename($name);
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document('name: ' . $name . "\ndescription: \"Skill d'essai.\""), $name);

        $this->assertReported('skills/' . $name . '/SKILL.md', '« name » : 65 caractères, 64 au plus');
    }

    public function testANonConformingNameIsReportedOnceEvenIfItDiffersFromTheDirectory(): void
    {
        $this->fixture->rename('Skill_Essai');
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document("name: Skill_Essai\ndescription: \"Skill d'essai.\""), 'Skill_Essai');

        $this->assertReported('skills/Skill_Essai/SKILL.md', '« name » : « Skill_Essai » n\'est pas conforme');
    }

    public function testAMissingSkillFileIsReported(): void
    {
        $this->fixture->remove(SkillValidator::SKILL_FILE);

        $this->assertReported('skills/skill-essai/SKILL.md', 'fichier absent : chaque dossier de skill contient un fichier SKILL.md');
    }

    public function testAFileThatIsNotUtf8IsReported(): void
    {
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document(body: "Texte en Latin-1 : \xE9."));

        $this->assertReported('skills/skill-essai/SKILL.md', 'le fichier n\'est pas en UTF-8');
    }

    public function testAFileOf500LinesIsReportedAndAFileOf499LinesIsAccepted(): void
    {
        $base = substr_count(SkillFixture::document(), "\n");
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document(body: SkillFixture::BODY . str_repeat("\nligne", 499 - $base)));
        self::assertSame([], self::formats(SkillValidator::validateAll($this->fixture->skillsDir())));

        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document(body: SkillFixture::BODY . str_repeat("\nligne", 500 - $base)));
        $this->assertReported('skills/skill-essai/SKILL.md', '500 lignes : moins de 500 lignes attendues, le détail va dans references/');
    }

    public function testAnEmptyBodyIsReported(): void
    {
        $this->fixture->remove('references/detail.md');
        $this->fixture->write(SkillValidator::SKILL_FILE, "---\n" . SkillFixture::HEADER . "\n---\n\n" . SkillValidator::FINAL_NOTICE . "\n");

        $this->assertReported('skills/skill-essai/SKILL.md', 'aucune instruction après l\'en-tête');
    }

    public function testAReferenceToAMissingFileIsReported(): void
    {
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document(body: SkillFixture::BODY . "\nVoir aussi [les règles](references/regles.md)."));

        $this->assertReported('skills/skill-essai/SKILL.md', 'renvoi vers « references/regles.md » : ce fichier n\'existe pas dans le dossier de la skill');
    }

    public function testAReferenceOutsideTheSkillIsReported(): void
    {
        $this->fixture->write('autre.md', "# Autre\n");
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document(body: SkillFixture::BODY . "\nVoir `references/../autre.md`."));

        $this->assertReported('skills/skill-essai/SKILL.md', 'renvoi vers « references/../autre.md » : ce fichier n\'existe pas dans le dossier de la skill');
    }

    public function testAReferenceFileThatIsNeverCitedIsReported(): void
    {
        $this->fixture->write('references/oubli.md', "# Oubli\n");

        $this->assertReported('skills/skill-essai/references/oubli.md', 'fichier jamais cité par SKILL.md : l\'agent ne le lira pas');
    }

    public function testAReferenceFileThatPointsToAnotherOneIsReported(): void
    {
        $this->fixture->write('references/suite.md', "# Suite\n");
        $this->fixture->write('references/detail.md', "# Détail\n\nVoir references/suite.md.\n");
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document(body: SkillFixture::BODY . "\nPuis `references/suite.md`."));

        $this->assertReported('skills/skill-essai/references/detail.md', 'renvoi vers « references/suite.md » : un fichier de references/ ne renvoie pas vers un autre (un seul niveau de profondeur)');
    }

    public function testAnAddressThatContainsTheWordReferencesIsNotAReference(): void
    {
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document(body: SkillFixture::BODY . "\nPage : https://www.example.com/references/page.html, dossier `references/`."));

        self::assertSame([], self::formats(SkillValidator::validateAll($this->fixture->skillsDir())));
    }

    /**
     * @return iterable<string, array{?string, string}>
     */
    public static function endings(): iterable
    {
        yield 'mention absente' => [null, ''];
        yield 'mention modifiée' => ['Cette skill aide à contrôler et à s\'informer.', ''];
        yield 'texte après la mention' => [SkillValidator::FINAL_NOTICE, "\nDernière ligne.\n"];
    }

    #[DataProvider('endings')]
    public function testTheFinalNoticeMustBeTheLastLine(?string $notice, string $after): void
    {
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document(notice: $notice) . $after);

        $this->assertReported('skills/skill-essai/SKILL.md', 'mention finale absente : la dernière ligne doit être « ' . SkillValidator::FINAL_NOTICE . ' »');
    }

    public function testEmptyLinesAfterTheFinalNoticeAreAccepted(): void
    {
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document() . "\n\n");

        self::assertSame([], self::formats(SkillValidator::validateAll($this->fixture->skillsDir())));
    }

    public function testAnEmailAddressInSkillFileIsReported(): void
    {
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document(body: SkillFixture::BODY . "\nÉcrire à quelqu.un@example.com."));

        $this->assertReported('skills/skill-essai/SKILL.md', 'adresse e-mail à la ligne 13 : une skill n\'en contient aucune');
    }

    public function testAnEmailAddressInAReferenceFileIsReported(): void
    {
        $this->fixture->write('references/detail.md', "# Détail\n\nContact : quelqu.un@example.com\n");

        $this->assertReported('skills/skill-essai/references/detail.md', 'adresse e-mail à la ligne 3 : une skill n\'en contient aucune');
    }

    public function testAMissingSkillsDirectoryIsReported(): void
    {
        self::assertSame(['absent : dossier des skills introuvable'], self::formats(SkillValidator::validateAll($this->fixture->skillsDir() . '/../absent')));
    }

    public function testASkillsDirectoryWithoutSkillIsReported(): void
    {
        $this->fixture->remove(SkillValidator::SKILL_FILE);
        $this->fixture->remove('references/detail.md');
        rmdir($this->fixture->skillDir() . '/references');
        rmdir($this->fixture->skillDir());

        self::assertSame(['skills : aucune skill : au moins un dossier de skill est attendu'], self::formats(SkillValidator::validateAll($this->fixture->skillsDir())));
    }

    public function testAFileBesideTheSkillDirectoriesIsReported(): void
    {
        file_put_contents($this->fixture->skillsDir() . '/NOTES.md', "# Notes\n");

        self::assertSame(['skills/NOTES.md : seuls des dossiers de skill sont attendus ici'], self::formats(SkillValidator::validateAll($this->fixture->skillsDir())));
    }

    public function testIssuesAreListedInDirectoryOrderThenInControlOrder(): void
    {
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document("name: autre\ndescription: \"Skill d'essai.\"", 'Voir references/absent.md.', null));
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document('name: seconde-skill'), 'seconde-skill');
        $this->fixture->write('references/detail.md', "# Détail\n", 'seconde-skill');
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document('name: premiere-skill' . "\ndescription: \"Première.\""), 'premiere-skill');
        $this->fixture->write('references/detail.md', "# Détail\n", 'premiere-skill');

        self::assertSame([
            'skills/seconde-skill/SKILL.md : champ « description » absent',
            'skills/skill-essai/SKILL.md : « name » vaut « autre » : il doit être identique au nom du dossier, « skill-essai »',
            'skills/skill-essai/SKILL.md : renvoi vers « references/absent.md » : ce fichier n\'existe pas dans le dossier de la skill',
            'skills/skill-essai/references/detail.md : fichier jamais cité par SKILL.md : l\'agent ne le lira pas',
            'skills/skill-essai/SKILL.md : mention finale absente : la dernière ligne doit être « ' . SkillValidator::FINAL_NOTICE . ' »',
        ], self::formats(SkillValidator::validateAll($this->fixture->skillsDir())));
    }

    /**
     * @param non-empty-string $reason
     */
    private function assertReported(string $file, string $reason): void
    {
        $issues = SkillValidator::validateAll($this->fixture->skillsDir());

        self::assertCount(1, $issues, implode("\n", self::formats($issues)));
        self::assertSame($file, $issues[0]->file);
        self::assertStringStartsWith($reason, $issues[0]->reason);
    }

    /**
     * @param list<Issue> $issues
     *
     * @return list<string>
     */
    private static function formats(array $issues): array
    {
        return array_map(static fn(Issue $issue): string => $issue->format(), $issues);
    }
}
