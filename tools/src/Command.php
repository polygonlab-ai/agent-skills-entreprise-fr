<?php

declare(strict_types=1);

namespace PolygonLab\AgentSkillsEntreprise\Outils;

/**
 * Commande « php tools/valider-skills.php » : arguments, compte rendu, code de sortie.
 */
final class Command
{
    public const SUCCESS = 0;

    public const FAILURE = 1;

    public const USAGE = 2;

    private const OPTION_ALL = '--tous';

    private const OPTIONS_HELP = ['--aide', '--help', '-h'];

    /**
     * @param list<string> $arguments arguments de la ligne de commande, sans le nom du script
     * @param string       $default   dossier des skills contrôlé si aucun n'est donné
     * @param resource     $stdout
     * @param resource     $stderr
     */
    public static function execute(array $arguments, string $default, $stdout, $stderr): int
    {
        $all = false;
        $directory = null;
        foreach ($arguments as $argument) {
            if (in_array($argument, self::OPTIONS_HELP, true)) {
                fwrite($stdout, self::usage());

                return self::SUCCESS;
            }
            if ($argument === self::OPTION_ALL) {
                $all = true;
            } elseif (str_starts_with($argument, '-') || $directory !== null) {
                fwrite($stderr, 'Argument non reconnu : ' . $argument . "\n" . self::usage());

                return self::USAGE;
            } else {
                $directory = $argument;
            }
        }
        $directory ??= $default;

        $issues = SkillValidator::validateAll($directory);
        if ($issues !== []) {
            // Arrêt au premier écart, sauf avec --tous : le fichier, puis la raison.
            foreach ($all ? $issues : [$issues[0]] as $issue) {
                fwrite($stderr, '[ÉCART] ' . $issue->format() . "\n");
            }
            if (!$all && count($issues) > 1) {
                fwrite($stderr, sprintf("%d autre(s) écart(s) : relancer avec %s pour les voir tous.\n", count($issues) - 1, self::OPTION_ALL));
            }

            return self::FAILURE;
        }

        $names = SkillValidator::skills($directory);
        foreach ($names as $name) {
            fwrite($stdout, '[OK] ' . basename(rtrim($directory, '/')) . '/' . $name . "\n");
        }
        fwrite($stdout, sprintf("%d skill(s) conforme(s).\n", count($names)));

        return self::SUCCESS;
    }

    private static function usage(): string
    {
        return implode("\n", [
            'Usage : php tools/valider-skills.php [--tous] [dossier des skills]',
            '',
            '  dossier des skills   dossier à contrôler (par défaut : skills/, à côté de tools/)',
            '  --tous               affiche tous les écarts, pas seulement le premier',
            '  --aide               affiche cette aide',
            '',
            'Codes de sortie : 0 toutes les skills sont conformes, 1 au moins un écart, 2 arguments invalides.',
            '',
        ]);
    }
}
