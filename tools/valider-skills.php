<?php

/**
 * Contrôle les skills du dossier skills/ : structure, en-tête YAML, renvois, mention finale.
 *
 * Usage :
 *   php tools/valider-skills.php                    contrôle skills/, s'arrête au premier écart
 *   php tools/valider-skills.php --tous             affiche tous les écarts
 *   php tools/valider-skills.php chemin/de/skills   contrôle un autre dossier de skills
 *
 * Codes de sortie : 0 toutes les skills sont conformes, 1 au moins un écart (fichier et raison affichés),
 * 2 arguments invalides.
 * Aucune bibliothèque extérieure : PHP 8.2 ou plus suffit, vendor/ n'est pas nécessaire.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

// Classes de l'outil, chargées depuis tools/src/.
spl_autoload_register(static function (string $class): void {
    $prefix = 'PolygonLab\\AgentSkillsEntreprise\\Outils\\';
    if (str_starts_with($class, $prefix) && preg_match('/\A[A-Za-z0-9]+\z/', substr($class, strlen($prefix))) === 1) {
        $file = __DIR__ . '/src/' . substr($class, strlen($prefix)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

$arguments = array_values(array_filter(array_slice($argv, 1), 'is_string'));

exit(PolygonLab\AgentSkillsEntreprise\Outils\Command::execute($arguments, dirname(__DIR__) . '/skills', STDOUT, STDERR));
