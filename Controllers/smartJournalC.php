<?php
// Eya : Smart Journal (journal d'activité intelligent) : calendrier heatmap et bilan hebdomadaire.
/* =====================================================================
   FRONT-OFFICE (l'identifiant du membre vient TOUJOURS de $_SESSION)
   $smartC->activitesParJour($idU, $debut)    -> [ 'Y-m-d' => [ activités terminées ce jour ] ]
   $smartC->series($joursActifs)              -> série actuelle et meilleure série de jours actifs
   $smartC->bilanDerniereSemaine($idU)        -> bilan de la semaine passée (généré le lundi, une seule fois)
   $smartC->bilan($idU, $lundi)               -> un bilan déjà généré
   $smartC->listeBilans($idU)                 -> semaines qui ont un bilan (les plus récentes d'abord)
   $smartC->regenererConseil($idU, $lundi)    -> redemande le conseil à l'IA pour un bilan existant
   $smartC->statsSemaine($idU, $lundi)        -> statistiques d'une semaine (lundi -> dimanche)

   Règles :
   - Une semaine va du lundi au dimanche. Chaque lundi (ou à la première visite qui suit), le bilan
     de la semaine qui vient de se terminer est généré puis enregistré dans la table bilan_hebdo :
     il n'est jamais recalculé ensuite, c'est un « instantané » de la semaine.
   - Le conseil est demandé à l'API Gemini de Google, offre gratuite (config-ia.php). Sans clé ou en cas d'erreur, un conseil
     local est calculé à partir des mêmes chiffres : la page fonctionne toujours.
   - Seules des statistiques anonymes sont envoyées à l'API (aucun nom, e-mail ni note du membre).
   ===================================================================== */

require_once __DIR__ . '/../config.php';

class SmartJournalC {

    // API Gemini (Google AI Studio), « Interactions API » recommandée par la documentation.
    const URL_API = 'https://generativelanguage.googleapis.com/v1beta/interactions';

    private static $tableVerifiee = false;

    private static function erreurSql(Exception $e) {
        error_log('SQL smart journal : ' . $e->getMessage());
        http_response_code(500);
        die('Une erreur est survenue lors du traitement des données.');
    }

    // La table bilan_hebdo est aussi dans yalla_quest.sql ; elle est créée ici si la base
    // a été importée avant l'ajout du Smart Journal.
    private static function assurerTable() {
        if (self::$tableVerifiee) {
            return;
        }
        try {
            config::getConnexion()->exec(
                "CREATE TABLE IF NOT EXISTS bilan_hebdo (
                    id_bilan int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                    id_utilisateur int(10) UNSIGNED NOT NULL,
                    semaine_debut date NOT NULL,
                    donnees text NOT NULL,
                    conseil text NOT NULL,
                    source_conseil varchar(10) NOT NULL DEFAULT 'local',
                    date_generation datetime NOT NULL,
                    PRIMARY KEY (id_bilan),
                    UNIQUE KEY uk_bilan_semaine (id_utilisateur, semaine_debut),
                    CONSTRAINT fk_bilan_utilisateur FOREIGN KEY (id_utilisateur)
                        REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        } catch (Exception $e) {
            self::erreurSql($e);
        }
        self::$tableVerifiee = true;
    }

    // Lundi de la semaine qui contient $date (format Y-m-d).
    public static function lundiDe($date) {
        $jour = new DateTime($date);
        $jour->modify('-' . ((int) $jour->format('N') - 1) . ' days');
        return $jour->format('Y-m-d');
    }

    public static function decaler($date, $jours) {
        return (new DateTime($date))->modify(($jours >= 0 ? '+' : '') . $jours . ' days')->format('Y-m-d');
    }

    public static function estDate($valeur) {
        if (!is_string($valeur) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur)) {
            return false;
        }
        [$a, $m, $j] = array_map('intval', explode('-', $valeur));
        return checkdate($m, $j, $a);
    }

    // ==============================================================
    // CALENDRIER HEATMAP
    // ==============================================================

    // Activités terminées par le membre depuis $debut, regroupées par jour.
    public function activitesParJour($idUtilisateur, $debut) {
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                "SELECT r.date_validation, r.ressenti, a.nom, q.titre AS titre_quete
                 FROM realiser r
                 JOIN activite_quete a ON a.id_activite = r.id_activite
                 JOIN quete q ON q.id_quete = a.id_quete
                 WHERE r.id_utilisateur = :u AND r.date_validation >= :debut
                 ORDER BY r.date_validation ASC, a.id_activite ASC"
            );
            $query->execute(['u' => (int) $idUtilisateur, 'debut' => $debut]);
            $jours = [];
            foreach ($query->fetchAll() as $ligne) {
                $jours[$ligne['date_validation']][] = [
                    'nom' => $ligne['nom'],
                    'quete' => $ligne['titre_quete'],
                    'ressenti' => self::ressentiNumerique($ligne['ressenti']),
                ];
            }
            return $jours;
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // Série en cours (jours consécutifs jusqu'à aujourd'hui ou hier) et meilleure série.
    public function series(array $joursActifs) {
        $dates = array_keys($joursActifs);
        sort($dates);
        $meilleure = 0;
        $courante = 0;
        $precedent = null;
        foreach ($dates as $date) {
            $courante = ($precedent !== null && self::decaler($precedent, 1) === $date) ? $courante + 1 : 1;
            $meilleure = max($meilleure, $courante);
            $precedent = $date;
        }
        $aujourdhui = date('Y-m-d');
        $enCours = 0;
        if ($precedent === $aujourdhui || $precedent === self::decaler($aujourdhui, -1)) {
            $enCours = $courante;
        }
        return ['en_cours' => $enCours, 'meilleure' => $meilleure];
    }

    // ==============================================================
    // STATISTIQUES D'UNE SEMAINE
    // ==============================================================

    private static function ressentiNumerique($ressenti) {
        $ressenti = trim((string) $ressenti);
        return preg_match('/^[1-5]$/', $ressenti) ? (int) $ressenti : null;
    }

    public function statsSemaine($idUtilisateur, $lundi) {
        $dimanche = self::decaler($lundi, 6);
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                "SELECT r.date_validation, r.ressenti, a.nom, a.quantite,
                        t.nom AS nom_type, t.unite_mesure, q.titre AS titre_quete
                 FROM realiser r
                 JOIN activite_quete a ON a.id_activite = r.id_activite
                 JOIN type_act t ON t.id_type_act = a.id_type_act
                 JOIN quete q ON q.id_quete = a.id_quete
                 WHERE r.id_utilisateur = :u AND r.date_validation BETWEEN :d AND :f
                 ORDER BY r.date_validation ASC, a.id_activite ASC"
            );
            $query->execute(['u' => (int) $idUtilisateur, 'd' => $lundi, 'f' => $dimanche]);
            $lignes = $query->fetchAll();
        } catch (Exception $e) {
            self::erreurSql($e);
        }

        $activites = [];
        $totaux = [];      // "type|unité" => quantité totale
        $quetes = [];      // titre => nombre d'activités
        $jours = [];       // date => nombre d'activités
        $ressentis = [];
        foreach ($lignes as $l) {
            $ressenti = self::ressentiNumerique($l['ressenti']);
            $activites[] = [
                'date' => $l['date_validation'],
                'nom' => $l['nom'],
                'quete' => $l['titre_quete'],
                'ressenti' => $ressenti,
            ];
            $cle = $l['nom_type'] . '|' . ($l['unite_mesure'] ?? '');
            $totaux[$cle] = ($totaux[$cle] ?? 0) + (float) $l['quantite'];
            $quetes[$l['titre_quete']] = ($quetes[$l['titre_quete']] ?? 0) + 1;
            $jours[$l['date_validation']] = ($jours[$l['date_validation']] ?? 0) + 1;
            if ($ressenti !== null) {
                $ressentis[] = $ressenti;
            }
        }

        $listeTotaux = [];
        foreach ($totaux as $cle => $quantite) {
            [$type, $unite] = explode('|', $cle, 2);
            $listeTotaux[] = ['type' => $type, 'unite' => $unite, 'quantite' => round($quantite, 2)];
        }
        usort($listeTotaux, function ($a, $b) { return $b['quantite'] <=> $a['quantite']; });
        arsort($quetes);
        $meilleurJour = null;
        if ($jours) {
            arsort($jours);
            $meilleurJour = array_key_first($jours);
        }

        return [
            'debut' => $lundi,
            'fin' => $dimanche,
            'nb_activites' => count($lignes),
            'jours_actifs' => count($jours),
            'ressenti_moyen' => $ressentis ? round(array_sum($ressentis) / count($ressentis), 1) : null,
            'totaux' => $listeTotaux,
            'quetes' => $quetes,
            'meilleur_jour' => $meilleurJour,
            'activites' => $activites,
        ];
    }

    // ==============================================================
    // BILAN HEBDOMADAIRE
    // ==============================================================

    // Bilan de la dernière semaine terminée (lundi -> dimanche). Il est généré au premier passage
    // à partir du lundi, enregistré, puis affiché tel quel toute la semaine jusqu'au lundi suivant,
    // où le bilan de la nouvelle semaine passée le remplace. Il est toujours généré, même pour une
    // semaine sans activité (le conseil aide alors à démarrer ou à reprendre).
    public function bilanDerniereSemaine($idUtilisateur) {
        $lundi = self::decaler(self::lundiDe(date('Y-m-d')), -7);
        $bilan = $this->bilan($idUtilisateur, $lundi);
        return $bilan ?: $this->genererBilan($idUtilisateur, $lundi);
    }

    // Date du prochain bilan (lundi prochain) : le bilan actuel reste affiché jusque-là.
    public static function prochainBilan() {
        return self::decaler(self::lundiDe(date('Y-m-d')), 7);
    }

    private function aDejaRealise($idUtilisateur, $jusquau) {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT COUNT(*) FROM realiser WHERE id_utilisateur = :u AND date_validation <= :f");
            $query->execute(['u' => (int) $idUtilisateur, 'f' => $jusquau]);
            return (int) $query->fetchColumn() > 0;
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function bilan($idUtilisateur, $lundi) {
        self::assurerTable();
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT * FROM bilan_hebdo WHERE id_utilisateur = :u AND semaine_debut = :s");
            $query->execute(['u' => (int) $idUtilisateur, 's' => $lundi]);
            $ligne = $query->fetch();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
        return $ligne ? self::decoderBilan($ligne) : null;
    }

    public function listeBilans($idUtilisateur, $limite = 12) {
        self::assurerTable();
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                "SELECT semaine_debut FROM bilan_hebdo WHERE id_utilisateur = :u
                 ORDER BY semaine_debut DESC LIMIT :limite"
            );
            $query->bindValue(':u', (int) $idUtilisateur, PDO::PARAM_INT);
            $query->bindValue(':limite', (int) $limite, PDO::PARAM_INT);
            $query->execute();
            return $query->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    private static function decoderBilan(array $ligne) {
        $donnees = json_decode($ligne['donnees'], true) ?: [];
        $donnees['conseil'] = $ligne['conseil'];
        $donnees['source_conseil'] = $ligne['source_conseil'];
        $donnees['date_generation'] = $ligne['date_generation'];
        return $donnees;
    }

    private function genererBilan($idUtilisateur, $lundi) {
        $semaine = $this->statsSemaine($idUtilisateur, $lundi);
        $precedente = $this->statsSemaine($idUtilisateur, self::decaler($lundi, -7));
        $donnees = [
            'semaine' => $semaine,
            'precedente' => [
                'nb_activites' => $precedente['nb_activites'],
                'jours_actifs' => $precedente['jours_actifs'],
                'ressenti_moyen' => $precedente['ressenti_moyen'],
            ],
            'comparaison' => self::comparer($semaine, $precedente),
            // Aucune activité avant la fin de cette semaine : premier bilan d'un nouveau membre.
            'debutant' => !$this->aDejaRealise($idUtilisateur, $semaine['fin']),
        ];
        [$conseil, $source] = $this->conseil($donnees);

        self::assurerTable();
        $db = config::getConnexion();
        try {
            // INSERT IGNORE : si deux onglets génèrent le bilan en même temps, une seule ligne est gardée.
            $query = $db->prepare(
                "INSERT IGNORE INTO bilan_hebdo (id_utilisateur, semaine_debut, donnees, conseil, source_conseil, date_generation)
                 VALUES (:u, :s, :d, :c, :src, NOW())"
            );
            $query->execute([
                'u' => (int) $idUtilisateur,
                's' => $lundi,
                'd' => json_encode($donnees, JSON_UNESCAPED_UNICODE),
                'c' => $conseil,
                'src' => $source,
            ]);
        } catch (Exception $e) {
            self::erreurSql($e);
        }
        return $this->bilan($idUtilisateur, $lundi);
    }

    // Redemande le conseil (utile quand la clé d'API vient d'être configurée). Les chiffres ne changent pas.
    public function regenererConseil($idUtilisateur, $lundi) {
        $bilan = $this->bilan($idUtilisateur, $lundi);
        if (!$bilan) {
            return false;
        }
        [$conseil, $source] = $this->conseil($bilan);
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                "UPDATE bilan_hebdo SET conseil = :c, source_conseil = :src, date_generation = NOW()
                 WHERE id_utilisateur = :u AND semaine_debut = :s"
            );
            $query->execute(['c' => $conseil, 'src' => $source, 'u' => (int) $idUtilisateur, 's' => $lundi]);
        } catch (Exception $e) {
            self::erreurSql($e);
        }
        return $source;
    }

    private static function comparer(array $semaine, array $precedente) {
        $ecartRessenti = null;
        if ($semaine['ressenti_moyen'] !== null && $precedente['ressenti_moyen'] !== null) {
            $ecartRessenti = round($semaine['ressenti_moyen'] - $precedente['ressenti_moyen'], 1);
        }
        $pourcentage = null;
        if ($precedente['nb_activites'] > 0) {
            $pourcentage = (int) round(($semaine['nb_activites'] - $precedente['nb_activites']) * 100 / $precedente['nb_activites']);
        }
        return [
            'ecart_activites' => $semaine['nb_activites'] - $precedente['nb_activites'],
            'ecart_pourcentage' => $pourcentage,
            'ecart_jours' => $semaine['jours_actifs'] - $precedente['jours_actifs'],
            'ecart_ressenti' => $ecartRessenti,
        ];
    }

    // ==============================================================
    // CONSEIL : IA (API Gemini) puis repli local
    // ==============================================================

    // Retourne [texte du conseil, 'ia' | 'local'].
    private function conseil(array $donnees) {
        $texte = $this->conseilIA($donnees);
        if ($texte !== null) {
            return [$texte, 'ia'];
        }
        return [self::conseilLocal($donnees), 'local'];
    }

    private static function configIA() {
        $fichier = __DIR__ . '/../config-ia.php';
        $config = is_file($fichier) ? require $fichier : [];
        return array_merge([
            'cle_api' => getenv('JOURNAL_API_KEY') ?: '',   // variable locale de chaque poste (voir config-ia.php)
            'modele' => 'gemini-3.5-flash-lite',
            'modeles_secours' => ['gemini-3.1-flash-lite', 'gemini-3.6-flash'],
            'timeout' => 60,
        ], is_array($config) ? $config : []);
    }

    public static function iaConfiguree() {
        return trim((string) self::configIA()['cle_api']) !== '' && function_exists('curl_init');
    }

    private function conseilIA(array $donnees) {
        $config = self::configIA();
        $cle = trim((string) $config['cle_api']);
        if ($cle === '' || !function_exists('curl_init')) {
            return null;
        }

        // Données anonymes : chiffres de la semaine, sans nom, e-mail ni note du membre.
        $semaine = $donnees['semaine'];
        $resume = [
            'semaine' => $semaine['debut'] . ' au ' . $semaine['fin'],
            'activites_terminees' => $semaine['nb_activites'],
            'jours_actifs_sur_7' => $semaine['jours_actifs'],
            'ressenti_moyen_sur_5' => $semaine['ressenti_moyen'],
            'totaux_par_type' => $semaine['totaux'],
            'activites_par_quete' => $semaine['quetes'],
            'detail' => array_map(function ($a) {
                return ['jour' => $a['date'], 'activite' => $a['nom'], 'quete' => $a['quete'], 'ressenti' => $a['ressenti']];
            }, array_slice($semaine['activites'], 0, 40)),
            'semaine_precedente' => $donnees['precedente'],
            'comparaison' => $donnees['comparaison'],
            'nouveau_membre' => !empty($donnees['debutant']),
        ];

        $corps = [
            'system_instruction' => "Tu es le coach bienveillant de YallaQuest, une application où chaque habitude devient une quête "
                      . "découpée en activités. Le ressenti va de 1 (très dur) à 5 (super). "
                      . "À partir du bilan hebdomadaire fourni en JSON, écris UN conseil personnalisé pour la semaine suivante : "
                      // Langue du site (Controllers/langue.php) : le conseil est écrit dans la langue choisie.
                      . (function_exists('yqLangue') && yqLangue() === 'en' ? 'en anglais (English, "you" informel), ' : 'en français, en tutoyant, ')
                      . "2 à 4 phrases, concret et réaliste, appuyé sur les chiffres (régularité, "
                      . "ressenti, comparaison avec la semaine précédente, quêtes travaillées). "
                      . "Si la semaine est vide, encourage à reprendre doucement avec une petite action précise ; "
                      . "si nouveau_membre vaut true, souhaite-lui la bienvenue et aide-le à démarrer. "
                      . "Texte brut uniquement : pas de titre, pas de liste, pas de markdown, pas d'emoji.",
            'input' => json_encode($resume, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            // La limite compte aussi les jetons de réflexion du modèle.
            'generation_config' => ['max_output_tokens' => 2048],
            'store' => false,   // Google n'a pas besoin de garder l'échange
        ];

        // Modèle principal, puis modèles de secours si Google est surchargé (offre gratuite).
        $modeles = array_values(array_unique(array_filter(array_merge(
            [(string) $config['modele']], (array) ($config['modeles_secours'] ?? [])
        ))));
        foreach ($modeles as $i => $modele) {
            $corpsModele = $corps;
            $corpsModele['model'] = $modele;
            if ($i === 0 && $modele === 'gemini-3.5-flash-lite') {
                $corpsModele['generation_config']['thinking_level'] = 'minimal';   // conseil court : réflexion minimale
            }
            [$texte, $reessayer] = $this->appelGemini($cle, $corpsModele, (int) $config['timeout']);
            if ($texte !== null || !$reessayer) {
                return $texte;
            }
        }
        return null;
    }

    // Un appel à l'API Gemini. Retourne [texte ou null, true si un autre modèle peut être essayé].
    private function appelGemini($cle, array $corps, $timeout) {
        $curl = curl_init(self::URL_API);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $cle,
                'Api-Revision: 2026-05-20',
            ],
            CURLOPT_POSTFIELDS => json_encode($corps, JSON_UNESCAPED_UNICODE),
        ]);
        $reponse = curl_exec($curl);
        $code = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $erreur = curl_error($curl);
        curl_close($curl);

        if ($reponse === false || $code !== 200) {
            // Le détail est journalisé côté serveur, jamais affiché au membre (pas de clé dans le message).
            error_log('Smart journal IA (' . $corps['model'] . ') : HTTP ' . $code . ' ' . $erreur . ' ' . mb_substr((string) $reponse, 0, 300));
            // Surcharge, quota ou panne passagère : un autre modèle peut répondre.
            return [null, $reponse === false || in_array($code, [404, 429, 500, 503], true)];
        }
        // Réponse : objet « Interaction ». Le texte est dans les étapes de type model_output.
        $interaction = json_decode($reponse, true);
        if (!is_array($interaction) || ($interaction['status'] ?? '') !== 'completed' || !empty($interaction['errors'])) {
            error_log('Smart journal IA (' . $corps['model'] . ') : réponse incomplète ou illisible (' . ($interaction['status'] ?? '?') . ').');
            return [null, true];
        }
        $texte = '';
        foreach ($interaction['steps'] ?? [] as $etape) {
            if (($etape['type'] ?? '') !== 'model_output') {
                continue;
            }
            foreach ($etape['content'] ?? [] as $bloc) {
                if (($bloc['type'] ?? '') === 'text') {
                    $texte .= $bloc['text'];
                }
            }
        }
        $texte = trim(preg_replace('/[*#_`]+/', '', $texte));
        return $texte !== '' ? [mb_substr($texte, 0, 1200), false] : [null, true];
    }

    // Conseil calculé sans IA, à partir des mêmes chiffres.
    public static function conseilLocal(array $donnees) {
        $s = $donnees['semaine'];
        $c = $donnees['comparaison'];
        $phrases = [];

        if ($s['nb_activites'] === 0 && !empty($donnees['debutant'])) {
            return "Bienvenue dans ton Smart Journal ! Ta première semaine commence : choisis une quête, termine une "
                 . "première activité simple dès aujourd'hui et note ton ressenti. Lundi prochain, ton bilan comptera "
                 . "tout ce que tu auras accompli cette semaine.";
        }
        if ($s['nb_activites'] === 0) {
            return "Ta semaine a été calme : aucune activité terminée. Pour reprendre en douceur, choisis une seule activité "
                 . "facile d'une de tes quêtes et planifie-la dès lundi : un petit pas suffit pour relancer la dynamique.";
        }

        if ($c['ecart_activites'] > 0) {
            $phrases[] = "Belle progression : " . $c['ecart_activites'] . " activité(s) de plus que la semaine précédente.";
        } elseif ($c['ecart_activites'] < 0) {
            $phrases[] = "Tu as terminé " . abs($c['ecart_activites']) . " activité(s) de moins que la semaine précédente, sans gravité : la régularité compte plus que le volume.";
        } else {
            $phrases[] = "Ton rythme est stable par rapport à la semaine précédente.";
        }

        if ($s['jours_actifs'] <= 2) {
            $phrases[] = "Tes activités sont concentrées sur " . $s['jours_actifs'] . " jour(s) : essaie de les répartir sur au moins 4 jours pour ancrer l'habitude.";
        } elseif ($s['jours_actifs'] >= 5) {
            $phrases[] = "Tu as été actif " . $s['jours_actifs'] . " jours sur 7, garde cette régularité.";
        }

        if ($s['ressenti_moyen'] !== null) {
            if ($s['ressenti_moyen'] < 2.5) {
                $phrases[] = "Ton ressenti moyen (" . $s['ressenti_moyen'] . "/5) montre que c'était difficile : allège la semaine prochaine avec des activités plus courtes.";
            } elseif ($s['ressenti_moyen'] >= 4) {
                $phrases[] = "Avec un ressenti de " . $s['ressenti_moyen'] . "/5, tu peux te lancer un défi un peu plus ambitieux.";
            }
        }

        if (count($s['quetes']) === 1) {
            $phrases[] = "Pense aussi à avancer une autre de tes quêtes pour équilibrer tes compétences.";
        }
        return implode(' ', array_slice($phrases, 0, 3));
    }
}
