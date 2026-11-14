<?php

declare(strict_types=1);

namespace PolygonLab\AgentSkillsEntreprise\Outils;

/**
 * Un écart relevé par le contrôle : le fichier (ou le dossier) concerné et la raison.
 */
final class Issue
{
    public function __construct(
        /** Chemin relatif au dossier qui contient skills/, par exemple « skills/ma-skill/SKILL.md ». */
        public readonly string $file,
        public readonly string $reason,
    ) {}

    /**
     * « skills/ma-skill/SKILL.md : raison ».
     */
    public function format(): string
    {
        return $this->file . ' : ' . $this->reason;
    }
}
