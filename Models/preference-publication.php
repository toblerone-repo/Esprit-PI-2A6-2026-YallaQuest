<?php

class PreferencePublication
{
    public function __construct(private PDO $db)
    {
    }

    public function ajusterScore(int $utilisateur, string $categorie, int $points): void
    {
        $requete = $this->db->prepare('INSERT INTO preference_publication (id_utilisateur, categorie, score)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE score = GREATEST(0, CAST(score AS SIGNED) + ?)');
        $requete->execute([$utilisateur, $categorie, max(0, $points), $points]);
    }
}
