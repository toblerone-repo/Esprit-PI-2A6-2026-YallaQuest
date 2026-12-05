<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/historiqueModificationProfil.php';


class HistoriqueModificationProfilC
{
    function verrouillerProfil(int $id_utilisateur): ?array
    {
        $sql = 'SELECT nom, prenom, mail, mot_de_passe_hash, img_profil
                FROM utilisateur WHERE id_utilisateur = :id_utilisateur FOR UPDATE';

        $db = config::getConnexion();
        $requete = $db->prepare($sql);
        $requete->execute(['id_utilisateur' => $id_utilisateur]);
        return $requete->fetch() ?: null;
    }

    function enregistrerModifications(int $id_utilisateur, array $profilAvant, array $profilApres, bool $motDePasseModifie): void
    {
        $modifications = [];
        foreach (['nom', 'prenom', 'mail', 'img_profil'] as $champ) {
            if ($profilAvant[$champ] !== $profilApres[$champ]) {
                $modifications[] = new HistoriqueModificationProfil($id_utilisateur, $champ);
            }
        }
        if ($motDePasseModifie) {
            $modifications[] = new HistoriqueModificationProfil($id_utilisateur, 'mot_de_passe');
        }
        if (empty($modifications)) {
            return;
        }

        $valeurs = [];
        foreach ($modifications as $modification) {
            $valeurs[] = $modification->getIdUtilisateur();
            $valeurs[] = $modification->getChampModifie();
        }
        $sql = 'INSERT INTO historique_modifications_profil (id_utilisateur, champ_modifie) VALUES '
            . implode(', ', array_fill(0, count($modifications), '(?, ?)'));

        $db = config::getConnexion();
        $requete = $db->prepare($sql);
        $requete->execute($valeurs);
    }

    function listerModifications(): array
    {
        $sql = 'SELECT u.prenom, u.nom, u.mail, h.champ_modifie, h.date_modification
                FROM historique_modifications_profil h
                JOIN utilisateur u ON u.id_utilisateur = h.id_utilisateur
                ORDER BY h.date_modification DESC, h.id_modification DESC';

        $db = config::getConnexion();
        $liste = $db->query($sql);
        return $liste->fetchAll(PDO::FETCH_ASSOC);
    }
}
