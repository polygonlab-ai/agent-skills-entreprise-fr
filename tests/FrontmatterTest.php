<?php

declare(strict_types=1);

namespace PolygonLab\AgentSkillsEntreprise\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PolygonLab\AgentSkillsEntreprise\Outils\Frontmatter;
use PolygonLab\AgentSkillsEntreprise\Outils\FrontmatterError;

final class FrontmatterTest extends TestCase
{
    public function testReadsTextFieldsAndOneLevelOfNesting(): void
    {
        $frontmatter = Frontmatter::parse(implode("\n", [
            '---',
            '# commentaire ignoré',
            'name: ma-skill',
            'description: "Contrôle un numéro : SIREN, SIRET. À utiliser dès qu\'un numéro est cité."',
            '',
            'license: \'MIT, voir l\'\'accord\'',
            'metadata:',
            '  author: PolygonLab',
            '  version: "0.1.0"',
            'allowed-tools: Read',
            '---',
            '',
            '# Titre',
            'Corps.',
        ]));

        self::assertSame([
            'name' => 'ma-skill',
            'description' => 'Contrôle un numéro : SIREN, SIRET. À utiliser dès qu\'un numéro est cité.',
            'license' => 'MIT, voir l\'accord',
            'metadata' => ['author' => 'PolygonLab', 'version' => '0.1.0'],
            'allowed-tools' => 'Read',
        ], $frontmatter->fields);
        self::assertSame("\n# Titre\nCorps.", $frontmatter->body);
        self::assertSame(12, $frontmatter->bodyLine);
        self::assertSame('ma-skill', $frontmatter->text('name'));
        self::assertNull($frontmatter->text('metadata'));
        self::assertNull($frontmatter->text('absent'));
    }

    public function testReadsEscapesBetweenDoubleQuotes(): void
    {
        $frontmatter = Frontmatter::parse("---\ndescription: \"Dit \\\"oui\\\", puis \\\\ et\\tfin\"\n---\n");

        self::assertSame("Dit \"oui\", puis \\ et\tfin", $frontmatter->text('description'));
    }

    public function testAcceptsWindowsLineEndings(): void
    {
        $frontmatter = Frontmatter::parse("---\r\nname: ma-skill\r\n---\r\nCorps.\r\n");

        self::assertSame('ma-skill', $frontmatter->text('name'));
        self::assertSame("Corps.\n", $frontmatter->body);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function unreadableHeaders(): iterable
    {
        yield 'en-tête absent' => ["# Titre\n", 'ligne 1 : l\'en-tête YAML est absent'];
        yield 'en-tête non fermé' => ["---\nname: ma-skill\n", 'ligne 1 : l\'en-tête YAML n\'est pas fermé'];
        yield 'tabulation' => ["---\nmetadata:\n\tversion: \"1\"\n---\n", 'ligne 3 : tabulation interdite'];
        yield 'ligne illisible' => ["---\nname ma-skill\n---\n", 'ligne 2 : ligne illisible'];
        yield 'clé en double' => ["---\nname: a\nname: b\n---\n", 'ligne 3 : clé « name » en double'];
        yield 'sous-clé en double' => ["---\nmetadata:\n  version: a\n  version: b\n---\n", 'ligne 4 : clé « version » en double dans « metadata »'];
        yield 'retrait sans parent' => ["---\n  name: a\n---\n", 'ligne 2 : retrait inattendu devant « name »'];
        yield 'retrait après une valeur' => ["---\nname: a\n  version: b\n---\n", 'ligne 3 : retrait inattendu devant « version »'];
        yield 'deux niveaux d\'imbrication' => ["---\nmetadata:\n  auteur:\n    nom: a\n---\n", 'ligne 3 : valeur absente pour « auteur »'];
        yield 'valeur absente' => ["---\nname: a\nmetadata:\n---\n", 'ligne 3 : valeur absente pour « metadata »'];
        yield 'valeur sur plusieurs lignes' => ["---\ndescription: >\n  texte\n---\n", 'ligne 2 : valeur sur plusieurs lignes'];
        yield 'bloc littéral' => ["---\ndescription: |\n  texte\n---\n", 'ligne 2 : valeur sur plusieurs lignes'];
        yield 'liste sur une ligne' => ["---\nallowed-tools: [Read, Grep]\n---\n", 'ligne 2 : valeur qui commence par « [ »'];
        yield 'liste à tirets' => ["---\nallowed-tools: - Read\n---\n", 'ligne 2 : valeur qui commence par « - »'];
        yield 'deux-points sans guillemets' => ["---\ndescription: Contrôle : un numéro\n---\n", 'ligne 2 : valeur qui contient « : » ou « # »'];
        yield 'commentaire en fin de ligne' => ["---\nname: ma-skill # note\n---\n", 'ligne 2 : valeur qui contient « : » ou « # »'];
        yield 'nombre sans guillemets' => ["---\nmetadata:\n  version: 1.0\n---\n", 'ligne 3 : « 1.0 » ne serait pas lu comme un texte'];
        yield 'booléen sans guillemets' => ["---\nlicense: true\n---\n", 'ligne 2 : « true » ne serait pas lu comme un texte'];
        yield 'valeur nulle sans guillemets' => ["---\nlicense: null\n---\n", 'ligne 2 : « null » ne serait pas lu comme un texte'];
        yield 'guillemet fermant absent' => ["---\ndescription: \"texte\n---\n", 'ligne 2 : guillemet fermant absent'];
        yield 'texte après le guillemet fermant' => ["---\ndescription: \"texte\" suite\n---\n", 'ligne 2 : texte après le guillemet fermant'];
        yield 'séquence inconnue' => ["---\ndescription: \"texte \\x41\"\n---\n", 'ligne 2 : séquence « \\x » non prise en charge'];
        yield 'apostrophe fermante absente' => ["---\ndescription: 'texte\n---\n", 'ligne 2 : apostrophe fermante absente'];
        yield 'apostrophe seule' => ["---\ndescription: 'l'accord'\n---\n", 'ligne 2 : apostrophe seule'];
    }

    #[DataProvider('unreadableHeaders')]
    public function testRefusesWhatItCannotReadTheSameWayEverywhere(string $content, string $message): void
    {
        $this->expectException(FrontmatterError::class);
        $this->expectExceptionMessage($message);

        Frontmatter::parse($content);
    }

    public function testAVersionWithTwoDotsIsReadAsText(): void
    {
        $frontmatter = Frontmatter::parse("---\nmetadata:\n  version: 0.1.0\n---\n");

        self::assertSame(['metadata' => ['version' => '0.1.0']], $frontmatter->fields);
    }
}
