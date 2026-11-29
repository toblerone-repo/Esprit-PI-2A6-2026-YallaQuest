<?php

    class HistoriqueModificationProfil {
        private int $id_utilisateur;
        private string $champ_modifie;

        function __construct(int $id_utilisateur, string $champ_modifie)
        {
            $this->id_utilisateur = $id_utilisateur;
            $this->champ_modifie = $champ_modifie;
        }

        function getIdUtilisateur(){
            return $this->id_utilisateur;
        }

        function getChampModifie(){
            return $this->champ_modifie;
        }
    }
