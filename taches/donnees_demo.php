<?php
// Données d'exemple pour tester toutes les fonctionnalités. En ligne de commande uniquement :
//   php taches/donnees_demo.php              ajoute les exemples (une seule fois)
//   php taches/donnees_demo.php --supprimer  retire tous les exemples, sans toucher aux vraies données
// Comptes d'exemple : tous de rôle user, adresses en @demo.yallaquest.test (domaine réservé, aucun e-mail ne peut partir).
// Mot de passe commun des comptes d'exemple : Demo-Quest-2026
// Comptes à essayer : demo_chef, demo_officier, demo_membre, demo_inactif (guilde « Les Lanternes »),
//   demo_rival (chef adverse), demo_plein (guilde complète), demo_candidat, demo_recale, demo_nouveau (sans guilde), demo_bloque.
// Les identifiants ajoutés sont notés dans taches/donnees_demo.json, qui sert à la suppression.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../config.php';

class DonneesDemo
{
    private const MANIFESTE = __DIR__ . '/donnees_demo.json';
    private const DOMAINE = '@demo.yallaquest.test';
    private const MOT_DE_PASSE = 'Demo-Quest-2026';
    private const NB_USERS = 80;

    private PDO $db;
    private array $ids = [];
    private DateTimeImmutable $auj;
    private array $u = [];            // pseudo => id
    private array $xp = [];           // id utilisateur => [id compétence => XP]

    public function __construct()
    {
        $this->db = config::getConnexion();
        $this->auj = new DateTimeImmutable((string) $this->db->query('SELECT NOW()')->fetchColumn());
        mt_srand(2026);               // mêmes données à chaque génération
    }

    private function ins(string $table, array $l): int
    {
        $c = array_keys($l);
        $this->db->prepare("INSERT INTO $table (" . implode(', ', $c) . ') VALUES (:' . implode(', :', $c) . ')')->execute($l);
        $id = (int) $this->db->lastInsertId();
        $this->ids[$table][] = $id;
        return $id;
    }

    private function jour(int $d): string
    {
        return $this->auj->modify("$d days")->format('Y-m-d');
    }

    private function quand(int $d, ?int $h = null): string
    {
        $t = $this->auj->modify("$d days");
        return $d >= 0 && $h === null ? $t->format('Y-m-d H:i:s') : $t->setTime($h ?? mt_rand(7, 22), mt_rand(0, 59))->format('Y-m-d H:i:s');
    }

    private static function un(array $a)
    {
        return array_values($a)[mt_rand(0, count($a) - 1)];
    }

    private static function plusieurs(array $a, int $n): array
    {
        $a = array_values($a);
        for ($i = count($a) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$a[$i], $a[$j]] = [$a[$j], $a[$i]];
        }
        return array_slice($a, 0, $n);
    }

    public function ajouter(): void
    {
        if (is_file(self::MANIFESTE) || $this->db->query("SELECT 1 FROM utilisateur WHERE mail LIKE '%" . self::DOMAINE . "' LIMIT 1")->fetchColumn()) {
            throw new RuntimeException("Les données d'exemple existent déjà (--supprimer pour les retirer).");
        }
        $this->db->beginTransaction();
        try {
            $this->catalogue();
            $this->utilisateurs();
            $this->guildes();
            $this->quetesEtJournal();
            $this->propositions();
            $this->activiteGuildes();
            $this->evenements();
            $this->candidatures();
            $this->inactifs();
            $this->objectifs();
            $this->communaute();
            $this->progression();
            $this->profils();
            if (file_put_contents(self::MANIFESTE, json_encode($this->ids)) === false) {
                throw new RuntimeException('Impossible d’écrire ' . self::MANIFESTE);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            @unlink(self::MANIFESTE);
            throw $e;
        }
        foreach ($this->ids as $t => $l) {
            echo str_pad($t, 34) . count($l) . "\n";
        }
    }

    private array $cat = [];
    private array $comp = [];
    private array $quetes = [];       // id => [xp, compétence, catégorie, activités]

    private function catalogue(): void
    {
        foreach (['renard', 'chat', 'grenouille', 'hibou', 'lapin', 'loutre', 'panda'] as $a) {
            $x = $this->db->prepare('SELECT 1 FROM images WHERE id_image = ?');
            $x->execute([$a]);
            if (!$x->fetchColumn()) {
                $this->db->prepare('INSERT INTO images (id_image, chemin) VALUES (?, ?)')->execute([$a, "../../img/avatars/$a.png"]);
                $this->ids['images'][] = $a;
            }
        }
        $existe = $this->db->query('SELECT nom, id_categorie FROM categorie')->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach (['Activité physique' => 'Sport, endurance, force et mobilité', 'Nutrition & Santé' => 'Alimentation équilibrée', 'Santé mentale' => 'Méditation et stress',
                  'Sommeil & Récupération' => 'Repos et récupération', 'Habitudes de vie' => 'Routines quotidiennes'] as $n => $d) {
            $existe[$n] = $existe[$n] ?? $this->ins('categorie', ['nom' => $n, 'description' => $d]);
        }
        $this->cat = $existe;
        $comp = $this->db->query('SELECT nom, id_competence FROM competence')->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach (['Endurance', 'Focus', 'Force', 'Mobilité', 'Nutrition'] as $n) {
            $comp[$n] = $comp[$n] ?? $this->ins('competence', ['nom' => $n, 'description' => 'Compétence d’exemple', 'visuel' => ($n === 'Mobilité' ? 'mobilite' : strtolower($n)) . '.jpg', 'pourcentage' => 20]);
        }
        $this->comp = $comp;
        $pris = $this->db->query('SELECT id_competence FROM totem')->fetchAll(PDO::FETCH_COLUMN);
        foreach ([['L’Ours barde', 'bear_the_bard', 'Force', 150], ['Le Chat chasseur', 'cat_the_hunter', 'Endurance', 250], ['La Grenouille sage', 'frog_the_sage', 'Focus', 100],
                  ['Le Manchot nomade', 'penguin_the_nomad', 'Mobilité', 200], ['Le Rat rusé', 'rat_the_rogue', 'Nutrition', 400]] as [$n, $f, $c, $s]) {
            if (!in_array($comp[$c], $pris)) {
                $this->ins('totem', ['nom' => $n, 'visuel' => "$f.glb", 'description' => "Totem de la compétence $c.", 'seuil' => $s, 'id_competence' => $comp[$c]]);
            }
        }
        $types = [];
        foreach ([['Course', 'km'], ['Marche', 'minutes'], ['Renforcement', 'répétitions'], ['Étirement', 'minutes'], ['Méditation', 'minutes'], ['Préparation alimentaire', 'grammes'],
                  ['Hydratation', 'verres'], ['Lecture', 'pages'], ['Natation', 'longueurs'], ['Vélo', 'km'], ['Yoga', 'minutes'], ['Écriture', 'lignes']] as [$n, $m]) {
            $types[$n] = $this->ins('type_act', ['nom' => $n, 'unite_mesure' => $m]);
        }
        $actes = [
            'Endurance' => [['Échauffement', 'Marche', 10], ['Courir', 'Course', 3], ['Pédaler', 'Vélo', 8], ['Retour au calme', 'Étirement', 5]],
            'Force' => [['Pompes', 'Renforcement', 20], ['Squats', 'Renforcement', 30], ['Gainage', 'Renforcement', 3], ['Étirer les bras', 'Étirement', 5]],
            'Mobilité' => [['Salutation au soleil', 'Yoga', 10], ['Étirer le dos', 'Étirement', 8], ['Ouvrir les hanches', 'Étirement', 6], ['Nager', 'Natation', 10]],
            'Focus' => [['Respirer', 'Méditation', 5], ['Lire', 'Lecture', 15], ['Écrire son journal', 'Écriture', 10], ['Scanner le corps', 'Méditation', 12]],
            'Nutrition' => [['Laver les légumes', 'Préparation alimentaire', 200], ['Râper des carottes', 'Préparation alimentaire', 100], ['Boire de l’eau', 'Hydratation', 8], ['Préparer des fruits', 'Préparation alimentaire', 150]],
        ];
        $noms = [
            'Endurance' => ['Tour du lac de Tunis', 'Escaliers de Sidi Bou Saïd', '10 000 pas', 'Footing du matin', 'Vélo jusqu’à La Marsa', 'Randonnée à Zaghouan', 'Course en côte', 'Marche rapide', 'Corde à sauter'],
            'Force' => ['Cent pompes en une semaine', 'Circuit maison', 'Gainage progressif', 'Défi squats', 'Porter ses courses', 'Haltères légers', 'Tractions au parc', 'Séance au poids du corps', 'Dos solide'],
            'Mobilité' => ['Yoga du réveil', 'Souplesse du dos', 'Pause étirement au bureau', 'Hanches libres', 'Natation douce', 'Épaules détendues', 'Pilates débutant', 'Toucher ses pieds', 'Équilibre'],
            'Focus' => ['Dix minutes de silence', 'Lire avant de dormir', 'Journal de gratitude', 'Sans écran après 22 h', 'Respiration carrée', 'Une tâche à la fois', 'Marche méditative', 'Ranger son bureau', 'Apprendre dix mots'],
            'Nutrition' => ['Préparer une salade saine', 'Huit verres d’eau', 'Semaine sans soda', 'Couscous aux légumes', 'Petit-déjeuner complet', 'Cinq fruits et légumes', 'Moins de sucre', 'Soupe maison', 'Goûter sain'],
        ];
        $cats = ['Endurance' => ['Sport', 'Activité physique', 'Découverte'], 'Force' => ['Sport', 'Activité physique'], 'Mobilité' => ['Bien-être', 'Activité physique'],
            'Focus' => ['Bien-être', 'Santé mentale', 'Sommeil & Récupération'], 'Nutrition' => ['Cuisine', 'Nutrition & Santé', 'Habitudes de vie']];
        foreach ($noms as $c => $titres) {
            foreach ($titres as $i => $titre) {
                $dif = ['Facile', 'Moyenne', 'Difficile'][$i % 3];
                $xp = ['Facile' => 20, 'Moyenne' => 50, 'Difficile' => 90][$dif] + 10 * ($i % 3);
                $catNom = $cats[$c][$i % count($cats[$c])];
                $idCat = $this->cat[$catNom] ?? reset($this->cat);
                $id = $this->ins('quete', ['titre' => $titre, 'difficulte' => $dif, 'xp' => $xp, 'id_categorie' => $idCat, 'id_competence' => $comp[$c]]);
                $acts = [];
                // La dernière quête de chaque compétence reste sans activité : cas « ne peut pas être validée ».
                foreach ($i === 8 ? [] : self::plusieurs($actes[$c], 2 + $i % 3) as [$an, $at, $q]) {
                    $acts[] = $this->ins('activite_quete', ['nom' => $an, 'quantite' => $q, 'description' => $i % 2 ? "Étape de « $titre »." : null, 'id_quete' => $id, 'id_type_act' => $types[$at]]);
                }
                $this->quetes[$id] = ['xp' => $xp, 'comp' => $comp[$c], 'cat' => $idCat, 'acts' => $acts];
            }
        }
    }

    private function utilisateurs(): void
    {
        $hash = password_hash(self::MOT_DE_PASSE, PASSWORD_DEFAULT);
        $prenoms = ['Amira', 'Youssef', 'Salma', 'Karim', 'Ines', 'Walid', 'Nour', 'Hedi', 'Mariem', 'Sami', 'Yasmine', 'Anis', 'Rim', 'Tarek', 'Olfa', 'Bilel', 'Sarra', 'Nizar', 'Emna', 'Fares'];
        $noms = ['Ben Salem', 'Trabelsi', 'Gharbi', 'Jaziri', 'Mansour', 'Khelifi', 'Bouzid', 'Chebbi', 'Ayari', 'Dridi', 'Hamdi', 'Louati', 'Mejri', 'Saidi', 'Zouari'];
        $speciaux = ['demo_chef', 'demo_officier', 'demo_membre', 'demo_inactif', 'demo_rival', 'demo_plein', 'demo_candidat', 'demo_recale', 'demo_nouveau', 'demo_bloque'];
        $avatars = $this->db->query('SELECT id_image FROM images')->fetchAll(PDO::FETCH_COLUMN);
        $catIds = array_values($this->cat);
        for ($i = 0; $i < self::NB_USERS; $i++) {
            $pseudo = $speciaux[$i] ?? 'demo_' . strtolower($prenoms[$i % 20]) . sprintf('%02d', $i);
            $sans = $pseudo === 'demo_nouveau';
            $this->u[$pseudo] = $this->ins('utilisateur', [
                'nom' => $i === 12 ? 'Élouafi' : $noms[$i % 15], 'prenom' => $i === 12 ? 'Éric' : $prenoms[$i % 20], 'pseudo' => $pseudo, 'mail' => $pseudo . self::DOMAINE,
                'role' => 'user', 'statut' => $pseudo === 'demo_bloque' || $i === 79 ? 'bloque' : 'actif', 'mot_de_passe_hash' => $hash,
                'img_profil' => $i % 4 === 3 ? null : self::un($avatars),
                'guilde_langue' => $sans || $i % 6 === 5 ? null : ['fr', 'fr', 'tn', 'ar', 'en'][$i % 5],
                'guilde_interets' => $sans || $i % 7 === 6 ? null : json_encode(self::plusieurs($catIds, 2 + $i % 3)),
                'guilde_premiere_visite' => $sans ? null : $this->quand(-mt_rand(70, 200)),
                'guilde_derniere_visite' => $sans ? null : $this->quand(-mt_rand(0, 6), 1),
                'derniere_prolongation_at' => $i % 5 === 0 ? $this->quand(-mt_rand(0, 4), 1) : null,
            ]);
        }
    }

    private array $g = [];            // nom => id
    private array $membres = [];      // id guilde => [id utilisateur...]

    private function guildes(): void
    {
        $catIds = array_values($this->cat);
        // nom, description, XP de départ, membres, langue, candidature [niveau, ancienneté, questions], inactivité [jours, délai, action]
        $q = static fn (array $l) => array_map(static fn ($x) => ['libelle' => $x[0], 'obligatoire' => $x[1]], $l);
        $liste = [
            ['Les Lanternes', 'Marcher, s’étirer et cuisiner ensemble après les cours.', 2300, 12, 'fr', [3, 30, $q([['Pourquoi nous rejoindre ?', 1], ['Ton sport préféré ?', 0]])], [14, 7, 'retrograder']],
            ['Les Faucons de Carthage', 'La course avant tout.', 1900, 11, 'fr', null, [21, 7, 'retirer']],
            ['Les Oliviers', 'Doucement mais sûrement.', 420, 12, 'tn', null, null],
            ['Les Vagues', 'Natation et bord de mer.', 60, 4, 'ar', [1, 0, $q([['Sais-tu nager ?', 1]])], null],
            ['Les Étoiles du Sud', 'Randonnées et nuits au désert.', 12500, 14, 'fr', [8, 60, []], [10, 3, 'retirer']],
            ['Night Runners', 'We run when the city sleeps.', 95, 5, 'en', null, null],
            ['Les Jasmins', 'Bien-être, sommeil et respiration.', 700, 7, 'tn', null, [30, 14, 'retrograder']],
            ['Les Renards gourmands', 'Cuisine saine et partage.', 250, 6, 'fr', null, null],
            ['Les Solitaires', '', 0, 1, null, null, null],
            ['Maison de la lecture', 'Lire chaque soir.', 330, 3, 'ar', [2, 10, $q([['Dernier livre lu ?', 1], ['Combien de pages par jour ?', 1], ['Ton genre préféré ?', 0]])], null],
        ];
        $imposes = ['Les Lanternes' => ['demo_chef', 'demo_officier', 'demo_membre', 'demo_inactif'], 'Les Faucons de Carthage' => ['demo_rival'], 'Les Oliviers' => ['demo_plein']];
        $libres = array_values(array_diff(array_keys($this->u), ['demo_chef', 'demo_officier', 'demo_membre', 'demo_inactif', 'demo_rival', 'demo_plein', 'demo_candidat', 'demo_recale', 'demo_nouveau', 'demo_bloque']));
        foreach ($liste as $k => [$nom, $desc, $xp, $nb, $langue, $cand, $inact]) {
            $pseudos = $imposes[$nom] ?? [];
            while (count($pseudos) < $nb && $libres) {
                $pseudos[] = array_shift($libres);
            }
            $m = array_map(fn ($p) => $this->u[$p], $pseudos);
            $id = $this->ins('guilde', [
                'nom' => $nom, 'description' => $desc ?: null, 'date_creation' => $this->jour(-60 + $k * 3), 'id_utilisateur_createur' => $m[0],
                'langue' => $langue, 'interets' => $langue ? json_encode(self::plusieurs($catIds, 3)) : null,
                'sur_candidature' => $cand ? 1 : 0, 'niveau_min' => $cand[0] ?? 1, 'anciennete_min' => $cand[1] ?? 0, 'questions' => json_encode($cand[2] ?? [], JSON_UNESCAPED_UNICODE),
                'inactivite_active' => $inact ? 1 : 0, 'jours_inactif' => $inact[0] ?? 14, 'jours_delai' => $inact[1] ?? 7, 'action_inactif' => $inact[2] ?? 'retrograder',
            ]);
            $this->g[$nom] = $id;
            $this->membres[$id] = $m;
            foreach ($m as $i => $u) {
                $role = $i === 0 ? 'chef' : ($i === 1 && $nb > 3 || $i === 4 && $nb > 8 ? 'officier' : 'membre');
                $this->lier($u, $id, $i === 0 ? -60 + $k * 3 : -mt_rand(25, 40), $role, $nom === 'Les Lanternes' && $i < 3 ? 1 : null);
            }
            // XP de départ, répartie entre les membres et les 25 derniers jours
            for ($reste = $xp, $n = 0; $reste > 0; $n++) {
                $x = min($reste, $xp > 5000 ? 250 : mt_rand(15, 60));
                $this->journal('quete', $id, $m[$n % count($m)], "demo-$id-$n", $x, $this->quand(-mt_rand(1, 24)));
                $reste -= $x;
            }
        }
    }

    private function lier(int $u, int $g, int $depuis, string $role, ?int $vu): void
    {
        $this->db->prepare('INSERT INTO adherer (id_utilisateur, id_guilde, date_adhesion, role, niveau_vu) VALUES (?, ?, ?, ?, ?)')->execute([$u, $g, $this->jour($depuis), $role, $vu]);
        $this->db->prepare('UPDATE utilisateur SET id_guilde = ? WHERE id_utilisateur = ?')->execute([$g, $u]);
        $this->ids['adherer'][] = "$u-$g";
    }

    private function journal(string $type, ?int $g, ?int $u, ?string $ref, int $xp, string $date, ?string $contenu = null, ?string $titre = null, ?string $statut = null): void
    {
        $this->ins('guilde_journal', ['id_guilde' => $g, 'id_utilisateur' => $u, 'type' => $type, 'reference' => $ref, 'titre' => $titre, 'contenu' => $contenu,
            'xp_base' => $xp, 'xp' => $xp, 'statut' => $statut, 'date_journal' => $date]);
    }

    private function quetesEtJournal(): void
    {
        $avec = array_keys(array_filter($this->quetes, static fn ($q) => count($q['acts']) > 0));
        $sans = array_keys(array_filter($this->quetes, static fn ($q) => count($q['acts']) === 0));
        $notes = ['Très bonne séance.', 'Un peu fatigué mais content.', 'Fait en famille.', 'À refaire demain.', null, null];
        $i = 0;
        foreach ($this->u as $pseudo => $u) {
            if ($pseudo === 'demo_nouveau') {
                continue;
            }
            $choix = self::plusieurs($avec, 10);
            $anciennes = $pseudo === 'demo_candidat' ? 8 : ($pseudo === 'demo_recale' ? 0 : mt_rand(3, 6));
            foreach ($choix as $k => $q) {
                $acts = $this->quetes[$q]['acts'];
                if ($k < $anciennes) {                                   // terminée : validée, ou expirée sans validation
                    $fin = -mt_rand(1, 20);
                    $ok = $k % 4 !== 3 || $pseudo === 'demo_candidat';
                    [$debut, $statut, $faites] = [$fin - 2, $ok ? 'validee' : 'programmee', $ok ? $acts : array_slice($acts, 0, 1)];
                } elseif ($k < $anciennes + 4) {                         // en cours : validée, à valider, commencée, sélectionnée
                    [$debut, $fin] = [-1, $k % 2 ? 0 : 1];
                    $cas = ($k - $anciennes + $i) % 4;
                    $statut = [0 => 'validee', 1 => 'programmee', 2 => 'programmee', 3 => 'selectionnee'][$cas];
                    $faites = $cas < 2 ? $acts : ($cas === 2 ? array_slice($acts, 0, 1) : []);
                } else {
                    continue;
                }
                $this->ins('programmation', ['id_utilisateur' => $u, 'id_quete' => $q, 'date_debut' => $this->jour($debut), 'date_fin' => $this->jour($fin), 'statut' => $statut]);
                foreach ($faites as $a) {
                    $this->db->prepare('INSERT INTO realiser (id_utilisateur, id_activite, ressenti, date_validation, note_preuve) VALUES (?, ?, ?, ?, ?)')
                        ->execute([$u, $a, mt_rand(0, 4) ? (string) mt_rand(1, 5) : null, $this->jour(min(0, max($debut, $fin - 1))), self::un($notes)]);
                    $this->ids['realiser'][] = "$u-$a";
                }
                if ($statut === 'validee') {
                    $c = $this->quetes[$q]['comp'];
                    $this->xp[$u][$c] = ($this->xp[$u][$c] ?? 0) + $this->quetes[$q]['xp'];
                }
            }
            if ($i % 10 === 0) {
                $this->ins('programmation', ['id_utilisateur' => $u, 'id_quete' => self::un($sans), 'date_debut' => $this->jour(0), 'date_fin' => $this->jour(2), 'statut' => 'programmee']);
            }
            $i++;
        }
    }

    private function propositions(): void
    {
        $titres = ['Marche de 30 minutes dans la médina', 'Pique-nique sain', 'Séance d’étirements collective', 'Nettoyer la plage', 'Soirée lecture', 'Course solidaire de 5 km', 'Atelier salade mechouia',
            'Réveil à 6 h', 'Défi sans sucre', 'Yoga au parc', 'Randonnée à Boukornine', 'Danse traditionnelle'];
        $n = 0;
        foreach ($this->g as $nom => $g) {
            foreach (self::plusieurs($titres, $nom === 'Les Solitaires' ? 0 : ($nom === 'Les Lanternes' ? 10 : 5)) as $k => $titre) {
                $q = $this->ins('quete', ['titre' => $titre, 'difficulte' => ['Facile', 'Moyenne', 'Difficile'][$n % 3], 'xp' => 30 + 10 * ($n % 8), 'id_categorie' => self::un($this->cat), 'id_competence' => self::un($this->comp)]);
                // ouvert, clôture aujourd'hui, adoptée, rejetée, égalité (rejetée), sans vote
                $fin = [6, 0, -3, -5, -8, 12][$k % 6];
                $p = $this->ins('proposition', ['date_proposition' => $this->jour(min($fin - 7, -1)), 'date_limite_vote' => $this->jour($fin), 'id_guilde' => $g, 'id_quete' => $q]);
                $m = $this->membres[$g];
                foreach ($m as $i => $u) {
                    $r = [0 => $i % 3 ? 'pour' : 'contre', 1 => $i % 2 ? 'pour' : 'contre', 2 => $i % 4 ? 'pour' : 'contre', 3 => $i % 4 ? 'contre' : 'pour',
                        4 => $i < 2 * intdiv(count($m), 2) ? ($i % 2 ? 'pour' : 'contre') : null, 5 => null][$k % 6];
                    // demo_chef et demo_membre ont encore des votes à donner
                    if ($r === null || ($fin >= 0 && (in_array($u, [$this->u['demo_chef'], $this->u['demo_membre']], true) || $i % 5 === 4))) {
                        continue;
                    }
                    $this->db->prepare('INSERT INTO voter (id_utilisateur, id_proposition, date_vote, reponse_vote) VALUES (?, ?, ?, ?)')->execute([$u, $p, $this->jour(min($fin, 0) - 1), $r]);
                    $this->ids['voter'][] = "$u-$p";
                }
                if ($k % 6 === 2) {   // adoptée : elle peut être programmée, avec des activités
                    $t = $this->db->query('SELECT MIN(id_type_act) FROM type_act')->fetchColumn();
                    foreach (['Se préparer', 'Réaliser la quête'] as $a) {
                        $this->ins('activite_quete', ['nom' => $a, 'quantite' => 1, 'description' => null, 'id_quete' => $q, 'id_type_act' => $t]);
                    }
                }
                $n++;
            }
        }
    }

    private function activiteGuildes(): void
    {
        $textes = ['Bonjour tout le monde !', 'Qui vient courir demain matin ?', 'Bravo pour le niveau gagné 👏', 'J’ai terminé ma quête du jour.', 'N’oubliez pas de voter.', 'On se retrouve à 18 h au parc ?',
            'Recette de salade partagée dans la communauté.', 'Petit coup de mou aujourd’hui…', 'Courage, on y est presque !', 'Le défi commence bientôt.', 'مرحبا بالجميع', 'Great job everyone!'];
        foreach ($this->g as $nom => $g) {
            foreach ($this->membres[$g] as $i => $u) {
                for ($k = 0; $k < ($nom === 'Les Lanternes' ? 4 : 2); $k++) {
                    $d = -mt_rand(1, 12);
                    $this->journal('message', $g, $u, "demo-m$g-$i-$k", 2, $this->quand($d), self::un($textes));
                }
                if ($i % 3 === 0) {
                    $this->journal('don', $g, $u, "demo-d$g-$i", mt_rand(1, 4) * 5, $this->quand(-mt_rand(2, 10)));
                }
            }
            if ($nom !== 'Les Solitaires') {
                $this->journal('historique', $g, null, null, 0, $this->quand(-15), 'La guilde passe au niveau 2 (badge Bronze).', 'niveau');
                $this->journal('historique', $g, $this->membres[$g][1], null, 0, $this->quand(-12), 'Un membre devient officier (décision du chef).', 'role');
            }
        }
        foreach (['Rappel : Course du samedi' => 'en_attente', 'Candidature reçue : Les Vagues' => 'simule', 'Vous êtes inactif dans « Les Jasmins »' => 'echec'] as $t => $s) {
            $this->journal('email', null, $this->u['demo_membre'], null, 0, $this->quand(-1), "Bonjour,\n\nMessage d’exemple.\n\nL’équipe YallaQuest", $t, $s);
        }
    }

    private function evenements(): void
    {
        $L = $this->g['Les Lanternes'];
        $F = $this->g['Les Faucons de Carthage'];
        $E = $this->g['Les Étoiles du Sud'];
        $O = $this->g['Les Oliviers'];
        $J = $this->g['Les Jasmins'];
        // guilde, adversaire, titre, début, durée en jours, statut, scores, vainqueur
        $liste = [
            [$L, $F, 'Duel des lanternes', 4, 3, 'accepte', null], [$F, $L, 'Défi de Carthage', 9, 2, 'propose', null], [$L, null, 'Course du samedi', 1, 1, 'accepte', null],
            [$L, null, 'Pique-nique de guilde', 12, 1, 'accepte', null], [$L, $E, 'Nord contre Sud', 15, 5, 'propose', null], [$L, $F, 'Bataille en cours', -1, 4, 'accepte', null],
            [$L, $F, 'Premier duel', -20, 3, 'termine', [180, 140, $L]], [$E, $L, 'Match des étoiles', -14, 2, 'termine', [210, 90, $E]], [$L, $O, 'Match nul', -10, 2, 'termine', [75, 75, null]],
            [$O, $L, 'Défi refusé', 6, 2, 'refuse', null], [$L, $J, 'Événement annulé', 7, 1, 'annule', null], [$F, $E, 'Coupe du golfe', 5, 3, 'accepte', null],
            [$J, null, 'Nuit de la méditation', 3, 1, 'accepte', null], [$O, $J, 'Oliviers contre Jasmins', 8, 3, 'accepte', null], [$E, $F, 'Revanche', -7, 2, 'termine', [160, 190, $F]],
            [$F, $L, 'À clôturer par la tâche', -3, 2, 'accepte', null],
        ];
        foreach ($liste as $k => [$g, $adv, $titre, $d, $duree, $statut, $res]) {
            $debut = $this->auj->modify("$d days")->setTime(18, 0);
            $id = $this->ins('guilde_evenement', ['id_guilde' => $g, 'id_adversaire' => $adv, 'id_createur' => $this->membres[$g][0], 'titre' => $titre, 'description' => $k % 2 ? '' : 'Événement d’exemple : venez nombreux.',
                'date_debut' => $debut->format('Y-m-d H:i:s'), 'date_fin' => $debut->modify("+$duree days")->format('Y-m-d H:i:s'), 'statut' => $statut,
                'score_guilde' => $res[0] ?? null, 'score_adversaire' => $res[1] ?? null, 'id_vainqueur' => $res[2] ?? null]);
            foreach ($statut === 'propose' || $adv === null ? [$g] : [$g, $adv] as $camp) {
                foreach ($this->membres[$camp] as $i => $u) {
                    if (($i + $k) % 4 === 3 || ($u === $this->u['demo_membre'] && $d > 2)) {
                        continue;
                    }
                    $rep = ($i + $k) % 3 === 2 ? 'peut_etre' : 'oui';
                    $this->db->prepare('INSERT INTO guilde_participation (id_evenement, id_utilisateur, id_guilde, reponse, rappel_envoye) VALUES (?, ?, ?, ?, ?)')->execute([$id, $u, $camp, $rep, $d < 0 ? 1 : 0]);
                    $this->ids['guilde_participation'][] = "$id-$u";
                    if ($statut === 'termine' && $rep === 'oui') {
                        $this->journal('evenement', $camp, $u, (string) $id, 20, $debut->modify("+$duree days")->format('Y-m-d H:i:s'));
                    }
                }
            }
            if (isset($res[2])) {
                $fin = $debut->modify("+$duree days")->format('Y-m-d H:i:s');
                $this->journal('victoire', $res[2], null, (string) $id, 50, $fin);
                $this->journal('historique', $res[2], null, null, 0, $fin, "Victoire dans « $titre ».", 'victoire');
            }
        }
    }

    private function candidatures(): void
    {
        $sansGuilde = [];
        foreach ($this->u as $p => $u) {
            if (!in_array($u, array_merge(...array_values($this->membres)), true) && !in_array($p, ['demo_nouveau', 'demo_bloque', 'demo_candidat', 'demo_recale'], true)) {
                $sansGuilde[] = $u;
            }
        }
        $motifs = ['niveau 1, minimum 3', 'compte de 4 jour(s), minimum 30', 'réponse obligatoire manquante', 'niveau 2, minimum 3 ; réponse obligatoire manquante', 'guilde complète'];
        foreach (['Les Lanternes' => [['Pourquoi nous rejoindre ?', 'Pour progresser à plusieurs.'], ['Ton sport préféré ?', 'La marche']], 'Les Vagues' => [['Sais-tu nager ?', 'Oui, depuis longtemps.']],
                  'Maison de la lecture' => [['Dernier livre lu ?', 'L’Étranger'], ['Combien de pages par jour ?', 'Une vingtaine'], ['Ton genre préféré ?', '']]] as $nom => $rep) {
            $reponses = json_encode(array_map(static fn ($r) => ['question' => $r[0], 'reponse' => $r[1]], $rep), JSON_UNESCAPED_UNICODE);
            $g = $this->g[$nom];
            foreach (array_slice($sansGuilde, 0, 5) as $k => $u) {
                $this->ins('guilde_candidature', ['id_guilde' => $g, 'id_utilisateur' => $u, 'statut' => 'en_attente', 'motif' => $motifs[$k], 'reponses' => $reponses, 'date_candidature' => $this->quand(-mt_rand(1, 6))]);
            }
            foreach (['acceptee', 'refusee', 'annulee'] as $k => $s) {
                $u = $s === 'acceptee' ? $this->membres[$g][2] : ($sansGuilde[5 + $k] ?? $sansGuilde[0]);
                $this->ins('guilde_candidature', ['id_guilde' => $g, 'id_utilisateur' => $u, 'statut' => $s, 'automatique' => $s === 'acceptee' ? 1 : 0, 'motif' => '', 'reponses' => $reponses,
                    'date_candidature' => $this->quand(-30), 'date_traitement' => $this->quand(-29), 'traitee_par' => $s === 'refusee' ? $this->membres[$g][0] : null]);
            }
        }
        // demo_recale : refusé il y a 2 jours, ne peut pas repostuler tout de suite
        $this->ins('guilde_candidature', ['id_guilde' => $this->g['Les Lanternes'], 'id_utilisateur' => $this->u['demo_recale'], 'statut' => 'refusee', 'motif' => 'niveau 1, minimum 3', 'reponses' => '[]',
            'date_candidature' => $this->quand(-4), 'date_traitement' => $this->quand(-2), 'traitee_par' => $this->u['demo_chef']]);
    }

    // Membres inactifs : badge seul, avertis, et délai dépassé (la tâche planifiée agira).
    private function inactifs(): void
    {
        $cas = [[$this->g['Les Lanternes'], $this->u['demo_inactif'], null], [$this->g['Les Lanternes'], $this->membres[$this->g['Les Lanternes']][4], -9]];
        foreach (['Les Faucons de Carthage', 'Les Étoiles du Sud', 'Les Jasmins'] as $n) {
            $m = $this->membres[$this->g[$n]];
            $cas[] = [$this->g[$n], $m[count($m) - 1], -20];
            $cas[] = [$this->g[$n], $m[count($m) - 2], -1];
        }
        foreach ($cas as [$g, $u, $av]) {
            $d = $this->quand(-45, 10);
            $this->db->prepare('UPDATE utilisateur SET guilde_derniere_visite = ? WHERE id_utilisateur = ?')->execute([$d, $u]);
            $this->db->prepare("UPDATE guilde_journal SET date_journal = ? WHERE id_utilisateur = ? AND type NOT IN ('historique', 'email')")->execute([$d, $u]);
            $this->db->prepare('UPDATE voter SET date_vote = ? WHERE id_utilisateur = ?')->execute([$this->jour(-45), $u]);
            $this->db->prepare('DELETE FROM realiser WHERE id_utilisateur = ?')->execute([$u]);
            $this->db->prepare('DELETE FROM programmation WHERE id_utilisateur = ?')->execute([$u]);
            $this->db->prepare('UPDATE adherer SET date_adhesion = ?, date_avertissement = ? WHERE id_utilisateur = ? AND id_guilde = ?')->execute([$this->jour(-50), $av === null ? null : $this->quand($av, 9), $u, $g]);
            if ($av !== null) {
                $this->journal('historique', $g, $u, null, 0, $this->quand($av, 9), 'Un membre a été averti : inactif depuis 45 jours.', 'avertissement');
            }
            unset($this->xp[$u]);
            $this->sansActivite[] = $u;
        }
    }

    private array $sansActivite = [];

    private function objectifs(): void
    {
        $liste = [['Méditer chaque matin', 'Santé mentale', 'Focus'], ['Courir un 10 km', 'Activité physique', 'Endurance'], ['Dormir 8 heures', 'Sommeil & Récupération', 'Focus'], ['Cuisiner maison', 'Nutrition & Santé', 'Nutrition'],
            ['Lire un livre par mois', 'Habitudes de vie', 'Focus'], ['Dix pompes d’affilée', 'Activité physique', 'Force'], ['Toucher ses pieds', 'Activité physique', 'Mobilité'], ['Boire assez d’eau', 'Nutrition & Santé', 'Nutrition']];
        $etapes = ['Choisir un moment fixe', 'Préparer le matériel', 'Faire une première séance', 'Tenir trois jours', 'Tenir une semaine', 'Faire le bilan'];
        $n = 0;
        foreach ($this->u as $p => $u) {
            foreach (self::plusieurs($liste, $p === 'demo_nouveau' ? 0 : (strpos($p, 'demo_') === 0 && $n < 30 ? 3 : 1)) as [$t, $c, $co]) {
                $cas = $n % 4;   // à venir, commencé, atteint, en retard
                $d = [5, -5, -20, -30][$cas];
                $id = $this->ins('objectif', ['titre' => $t, 'note' => $n % 3 ? 'Parce que ça me fait du bien.' : null, 'description' => null, 'date_debut' => $this->quand($d, 8), 'date_fin' => $this->quand($d + 14, 20),
                    'statut' => ['a_venir', 'en_cours', 'atteint', 'en_cours'][$cas], 'date_creation' => $this->quand(min($d, 0) - 1), 'id_utilisateur' => $u, 'id_categorie' => $this->cat[$c], 'id_competence' => $this->comp[$co]]);
                $nb = 2 + $n % 4;
                for ($k = 0; $k < $nb; $k++) {
                    $ok = [false, $k < 1, true, $k < $nb - 1][$cas];
                    $this->ins('etape_objectif', ['titre' => $etapes[$k], 'est_validee' => $ok ? 1 : 0, 'date_validation' => $ok ? $this->quand($d + 1) : null, 'id_objectif' => $id]);
                }
                $n++;
            }
        }
    }

    private function communaute(): void
    {
        $t = ['Petite victoire' => [['Mes premiers 5 km', 'Je n’y croyais pas, mais j’ai couru cinq kilomètres sans m’arrêter !'], ['Une semaine sans soda', 'Sept jours sans soda, et je dors déjà mieux.'], ['Réveil à 6 h', 'Trois matins de suite, une vraie victoire pour moi.']],
            'Conseil' => [['Bien s’hydrater', 'Gardez une gourde visible sur votre bureau, on boit sans y penser.'], ['Commencer petit', 'Deux minutes par jour suffisent pour lancer une habitude.'], ['Préparer la veille', 'Sortez vos affaires de sport le soir, le matin est plus simple.']],
            'Discussion' => [['Où courir à Tunis ?', 'Quels sont vos parcours préférés pour courir en sécurité le soir ?'], ['Vos recettes rapides', 'Partagez vos idées de repas sains en moins de quinze minutes.'], ['Motivation en hiver', 'Comment gardez-vous le rythme quand il fait froid ?']]];
        $us = array_values(array_diff($this->u, [$this->u['demo_bloque']]));
        $pubs = [];
        for ($i = 0; $i < 60; $i++) {
            $type = array_keys($t)[$i % 3];
            [$titre, $texte] = $t[$type][intdiv($i, 3) % 3];
            $d = -mt_rand(0, 40);
            $pubs[] = $this->ins('publication', ['type' => $type, 'titre' => $titre . ($i > 8 ? ' (' . (intdiv($i, 9) + 1) . ')' : ''), 'contenu' => $texte, 'date_publication' => $this->jour($d), 'heure_publication' => sprintf('%02d:%02d:00', $d ? mt_rand(7, 22) : 0, mt_rand(0, 59)),
                'statut' => $i % 10 === 8 ? 'draft' : ($i % 10 === 9 ? 'hidden' : 'published'), 'sources' => $i % 5 === 1 ? 'https://www.who.int/fr' : null, 'id_utilisateur' => $us[$i % count($us)]]);
        }
        for ($i = 0; $i < 30; $i++) {
            $this->ins('signalement', ['motif' => ['spam', 'inapproprie', 'dangereux', 'autre'][$i % 4], 'commentaire' => $i % 3 ? 'Ce contenu me semble poser problème.' : null, 'date_signalement' => $this->jour(-mt_rand(0, 15)),
                'statut' => ['pending', 'pending', 'reviewing', 'resolved', 'dismissed'][$i % 5], 'id_utilisateur' => $us[($i + 7) % count($us)], 'id_publication' => $pubs[$i % 20]]);
        }
    }

    // total_xp = somme des XP par compétence ; totem = seuil le plus élevé atteint (mêmes règles que le site).
    private function progression(): void
    {
        $totems = $this->db->query('SELECT id_competence, id_totem, seuil FROM totem')->fetchAll(PDO::FETCH_UNIQUE);
        $bonus = ['demo_chef' => 900, 'demo_officier' => 600, 'demo_membre' => 400, 'demo_rival' => 900, 'demo_candidat' => 700];
        foreach ($this->u as $p => $u) {
            $xp = $this->xp[$u] ?? [];
            if (isset($bonus[$p])) {
                foreach (array_values($this->comp) as $k => $c) {
                    $xp[$c] = ($xp[$c] ?? 0) + intdiv($bonus[$p], $k + 2);
                }
            }
            $meilleur = null;
            foreach ($xp as $c => $v) {
                $this->db->prepare('INSERT INTO exp_competence (id_utilisateur, id_competence, xp_c) VALUES (?, ?, ?)')->execute([$u, $c, $v]);
                $this->ids['exp_competence'][] = "$u-$c";
                $tt = $totems[$c] ?? null;
                if ($tt && $v >= $tt['seuil'] && ($meilleur === null || $tt['seuil'] > $meilleur['seuil'])) {
                    $meilleur = $tt;
                }
            }
            $this->db->prepare('UPDATE utilisateur SET total_xp = ?, id_totem = ?, date_obtention_totem = ? WHERE id_utilisateur = ?')
                ->execute([array_sum($xp), $meilleur['id_totem'] ?? null, $meilleur ? $this->jour(-3) : null, $u]);
        }
    }

    private function profils(): void
    {
        foreach (array_values($this->u) as $i => $u) {
            for ($k = 0; $k < $i % 3; $k++) {
                $this->ins('historique_modifications_profil', ['id_utilisateur' => $u, 'champ_modifie' => ['nom', 'prenom', 'mail', 'mot_de_passe', 'img_profil'][($i + $k) % 5], 'date_modification' => $this->quand(-mt_rand(1, 30))]);
            }
        }
    }

    // ==============================================================
    // SUPPRESSION : les exemples, et ce qui a été fait dessus pendant les tests
    // ==============================================================

    private function sup(string $table, string $cond): void
    {
        echo str_pad($table, 34) . $this->db->exec("DELETE FROM $table WHERE $cond") . "\n";
    }

    public function supprimer(): void
    {
        if (!is_file(self::MANIFESTE)) {
            throw new RuntimeException('Aucune donnée d’exemple à retirer (donnees_demo.json absent).');
        }
        $m = json_decode((string) file_get_contents(self::MANIFESTE), true);
        if (!is_array($m)) {
            throw new RuntimeException('donnees_demo.json est illisible.');
        }
        $in = static fn (string $t): string => 'IN (' . (implode(',', array_map('intval', $m[$t] ?? [])) ?: '0') . ')';
        $images = implode(',', array_map([$this->db, 'quote'], $m['images'] ?? [])) ?: "''";
        $this->db->beginTransaction();
        try {
            // Seulement les comptes du domaine d'exemple, même si le fichier a été modifié.
            $us = $this->db->query("SELECT id_utilisateur FROM utilisateur WHERE mail LIKE '%" . self::DOMAINE . "' AND id_utilisateur " . $in('utilisateur'))->fetchAll(PDO::FETCH_COLUMN);
            $U = 'IN (' . (implode(',', $us) ?: '0') . ')';
            // Une guilde, une publication ou un objectif créé par un compte d'exemple pendant les tests est aussi un exemple.
            $ids = fn (string $sql): string => 'IN (' . (implode(',', $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN)) ?: '0') . ')';
            $G = $ids("SELECT id_guilde FROM guilde WHERE id_guilde {$in('guilde')} OR id_utilisateur_createur $U");
            $QP = $ids("SELECT id_quete FROM proposition WHERE id_guilde $G");
            $Q = $ids("SELECT id_quete FROM quete WHERE id_quete {$in('quete')} OR id_quete $QP");
            $A = $ids("SELECT id_activite FROM activite_quete WHERE id_quete $Q");
            $P = $ids("SELECT id_proposition FROM proposition WHERE id_guilde $G OR id_quete $Q");
            $PU = $ids("SELECT id_publication FROM publication WHERE id_utilisateur $U");
            $O = $ids("SELECT id_objectif FROM objectif WHERE id_utilisateur $U");
            $this->sup('guilde_participation', "id_utilisateur $U OR id_guilde $G OR id_evenement {$in('guilde_evenement')}");
            $this->sup('guilde_evenement', "id_guilde $G OR id_adversaire $G");
            $this->sup('guilde_candidature', "id_utilisateur $U OR id_guilde $G");
            $this->sup('guilde_journal', "id_utilisateur $U OR id_guilde $G OR id_journal {$in('guilde_journal')}");
            $this->sup('voter', "id_utilisateur $U OR id_proposition $P");
            $this->sup('proposition', "id_proposition $P");
            $this->sup('realiser', "id_utilisateur $U OR id_activite $A");
            $this->sup('programmation', "id_utilisateur $U OR id_quete $Q");
            $this->sup('activite_quete', "id_activite $A");
            $this->sup('quete', "id_quete $Q");
            $this->db->exec("UPDATE utilisateur SET id_guilde = NULL WHERE id_guilde $G OR id_utilisateur $U");
            $this->sup('adherer', "id_utilisateur $U OR id_guilde $G");
            $this->sup('guilde', "id_guilde $G");
            $this->sup('signalement', "id_utilisateur $U OR id_publication $PU");
            $this->sup('publication', "id_publication $PU");
            $this->sup('etape_objectif', "id_objectif $O");
            $this->sup('objectif', "id_objectif $O");
            $this->sup('exp_competence', "id_utilisateur $U");
            $this->sup('historique_modifications_profil', "id_utilisateur $U");
            $this->db->exec("UPDATE utilisateur SET id_totem = NULL, date_obtention_totem = NULL WHERE id_totem {$in('totem')}");
            $this->db->exec("UPDATE utilisateur SET img_profil = NULL WHERE img_profil IN ($images)");
            $this->sup('utilisateur', "id_utilisateur $U");
            $this->sup('totem', "id_totem {$in('totem')}");
            $this->sup('images', "id_image IN ($images)");
            // Gardés s'ils servent maintenant à de vraies données.
            $this->sup('type_act', "id_type_act {$in('type_act')} AND id_type_act NOT IN (SELECT id_type_act FROM activite_quete)");
            $this->sup('categorie', "id_categorie {$in('categorie')} AND id_categorie NOT IN (SELECT id_categorie FROM quete) AND id_categorie NOT IN (SELECT id_categorie FROM objectif)");
            $this->sup('competence', "id_competence {$in('competence')} AND id_competence NOT IN (SELECT id_competence FROM quete) AND id_competence NOT IN (SELECT id_competence FROM exp_competence)
                AND id_competence NOT IN (SELECT id_competence FROM totem) AND id_competence NOT IN (SELECT COALESCE(id_competence, 0) FROM objectif)");
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
        unlink(self::MANIFESTE);
    }
}

try {
    $demo = new DonneesDemo();
    ($argv[1] ?? '') === '--supprimer' ? $demo->supprimer() : $demo->ajouter();
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
