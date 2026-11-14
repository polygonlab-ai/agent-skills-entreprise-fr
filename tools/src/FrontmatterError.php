<?php

declare(strict_types=1);

namespace PolygonLab\AgentSkillsEntreprise\Outils;

/**
 * En-tête YAML illisible ou écrit avec une forme que le contrôle ne prend pas en charge.
 *
 * Le message, en français, dit ce qui ne va pas et à quelle ligne du fichier.
 */
final class FrontmatterError extends \RuntimeException
{
    public static function at(int $line, string $reason): self
    {
        return new self(sprintf('ligne %d : %s', $line, $reason));
    }
}
