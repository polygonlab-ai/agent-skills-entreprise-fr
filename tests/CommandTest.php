<?php

declare(strict_types=1);

namespace PolygonLab\AgentSkillsEntreprise\Tests;

use PHPUnit\Framework\TestCase;
use PolygonLab\AgentSkillsEntreprise\Outils\Command;
use PolygonLab\AgentSkillsEntreprise\Outils\SkillValidator;
use PolygonLab\AgentSkillsEntreprise\Tests\Support\SkillFixture;

final class CommandTest extends TestCase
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

    public function testConformingSkillsGiveCode0(): void
    {
        [$code, $output, $errors] = $this->execute([]);

        self::assertSame(Command::SUCCESS, $code);
        self::assertSame("[OK] skills/skill-essai\n1 skill(s) conforme(s).\n", $output);
        self::assertSame('', $errors);
    }

    public function testTheFirstDeviationStopsWithItsFileAndReason(): void
    {
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document("name: autre\ndescription: \"Skill d'essai.\"", notice: null));

        [$code, $output, $errors] = $this->execute([]);

        self::assertSame(Command::FAILURE, $code);
        self::assertSame('', $output);
        self::assertSame(
            "[ÉCART] skills/skill-essai/SKILL.md : « name » vaut « autre » : il doit être identique au nom du dossier, « skill-essai »\n"
            . "1 autre(s) écart(s) : relancer avec --tous pour les voir tous.\n",
            $errors,
        );
    }

    public function testTheOptionTousListsEveryDeviation(): void
    {
        $this->fixture->write(SkillValidator::SKILL_FILE, SkillFixture::document("name: autre\ndescription: \"Skill d'essai.\"", notice: null));

        [$code, , $errors] = $this->execute(['--tous']);

        self::assertSame(Command::FAILURE, $code);
        self::assertSame(2, substr_count($errors, '[ÉCART] '));
        self::assertStringContainsString('mention finale absente', $errors);
        self::assertStringNotContainsString('relancer avec', $errors);
    }

    public function testAnotherDirectoryCanBeGiven(): void
    {
        [$code, , $errors] = $this->execute([$this->fixture->skillsDir() . '/absent'], '/dossier/par/defaut');

        self::assertSame(Command::FAILURE, $code);
        self::assertSame("[ÉCART] absent : dossier des skills introuvable\n", $errors);
    }

    public function testAnUnknownOptionGivesCode2(): void
    {
        [$code, $output, $errors] = $this->execute(['--inconnu']);

        self::assertSame(Command::USAGE, $code);
        self::assertSame('', $output);
        self::assertStringStartsWith("Argument non reconnu : --inconnu\nUsage : php tools/valider-skills.php", $errors);
    }

    public function testTwoDirectoriesGiveCode2(): void
    {
        [$code] = $this->execute(['un', 'deux']);

        self::assertSame(Command::USAGE, $code);
    }

    public function testHelpGivesCode0(): void
    {
        [$code, $output] = $this->execute(['--aide']);

        self::assertSame(Command::SUCCESS, $code);
        self::assertStringStartsWith('Usage : php tools/valider-skills.php', $output);
    }

    public function testTheScriptRunsWithoutComposer(): void
    {
        $script = dirname(__DIR__) . '/tools/valider-skills.php';
        $process = proc_open([PHP_BINARY, $script, $this->fixture->skillsDir()], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        $code = proc_close($process);

        self::assertSame(0, $code, (string) $errors);
        self::assertSame("[OK] skills/skill-essai\n1 skill(s) conforme(s).\n", $output);

        $this->fixture->remove(SkillValidator::SKILL_FILE);
        $process = proc_open([PHP_BINARY, $script, $this->fixture->skillsDir()], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        $errors = stream_get_contents($pipes[2]);

        self::assertSame(1, proc_close($process));
        self::assertSame("[ÉCART] skills/skill-essai/SKILL.md : fichier absent : chaque dossier de skill contient un fichier SKILL.md\n", $errors);
    }

    /**
     * @param list<string> $arguments
     *
     * @return array{int, string, string} code de sortie, sortie standard, sortie d'erreur
     */
    private function execute(array $arguments, ?string $default = null): array
    {
        $stdout = fopen('php://memory', 'w+');
        $stderr = fopen('php://memory', 'w+');
        self::assertIsResource($stdout);
        self::assertIsResource($stderr);
        $code = Command::execute($arguments, $default ?? $this->fixture->skillsDir(), $stdout, $stderr);
        rewind($stdout);
        rewind($stderr);

        return [$code, (string) stream_get_contents($stdout), (string) stream_get_contents($stderr)];
    }
}
