<?php
// CAPTCHA « Puzzle Slider » YallaQuest : défi, images, vérification et jeton temporaire.
declare(strict_types=1);

/*
 * PRINCIPE
 *  1. Le navigateur demande un défi (POST index.php?action=captcha&op=new, avec le jeton CSRF).
 *     Le serveur tire une illustration, une position secrète (x, y) et renvoie DEUX images :
 *     le fond avec l'empreinte de la pièce, et la pièce seule. La position x n'est jamais envoyée.
 *  2. L'utilisateur glisse le curseur ; le navigateur envoie la position finale et le tracé du geste
 *     (op=verify). Le serveur compare à la position secrète (tolérance de quelques pixels),
 *     contrôle le geste (durée, nombre de points) et limite les essais.
 *  3. En cas de réussite, le serveur crée un jeton aléatoire, à usage unique, valable 2 minutes,
 *     gardé en session sous forme d'empreinte SHA-256. Le formulaire l'envoie dans « captcha_token ».
 *  4. index.php (connexion) et join_now.php (inscription) appellent consumeToken() avant tout traitement.
 *
 * Images : fabriquées en PHP pur (zlib), sans l'extension GD. Les illustrations
 * (cadrages des fonds gravés du front-office) sont stockées en pixels bruts compressés dans
 * Controllers/captcha-scenes/ (accès web refusé par .htaccess). Pour en ajouter : scene-N.rgb.z, 800×400 RGB, zlib.
 */

class CaptchaController
{
    // Mettre à false pour désactiver le CAPTCHA (tests automatisés, démonstration hors ligne).
    public const ACTIF = true;

    // Dimensions logiques (celles du navigateur) ; les images sont produites en ×2 pour les écrans denses.
    public const LARGEUR = 320;
    public const HAUTEUR = 160;
    private const ECHELLE = 2;
    private const COTE = 42;            // côté du carré de la pièce (logique)
    private const TENON = 8;            // rayon des tenons (logique)
    private const TOLERANCE = 5;        // écart accepté en pixels logiques
    private const ESSAIS_MAX = 4;       // essais par puzzle
    private const DUREE_DEFI = 180;     // secondes pour résoudre un puzzle
    private const DUREE_JETON = 120;    // secondes pour envoyer le formulaire après réussite
    private const DEFIS_MAX_10MIN = 40; // puzzles demandés par session sur 10 minutes
    private const GESTE_MIN_MS = 300;   // un humain met au moins ce temps à glisser

    // Illustrations sources : cadrages 800×400 des fonds gravés du front-office (Views/img/landing),
    // recadrés au hasard en 640×320 à chaque puzzle. Leur nombre est détecté dans captcha-scenes/.
    private const SOURCE_L = 800;
    private const SOURCE_H = 400;

    public const MESSAGE_FORMULAIRE = 'Complète le puzzle anti-robot avant d\'envoyer le formulaire.';

    // ------------------------------------------------------------------
    // Point d'entrée AJAX (appelé par index.php?action=captcha&op=…)
    // Le routeur a déjà vérifié le jeton CSRF des requêtes POST.
    // ------------------------------------------------------------------
    public static function handle(string $op): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, max-age=0');
        header('X-Content-Type-Options: nosniff');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            self::json(['ok' => false, 'message' => 'Méthode non autorisée.'], 405);
        }
        try {
            if ($op === 'new') {
                self::json(self::nouveauDefi());
            }
            if ($op === 'verify') {
                self::json(self::verifier($_POST));
            }
            self::json(['ok' => false, 'message' => 'Opération inconnue.'], 400);
        } catch (RuntimeException $e) {
            error_log('CAPTCHA : ' . $e->getMessage());
            self::json(['ok' => false, 'message' => 'Le puzzle est momentanément indisponible.'], 500);
        }
    }

    // ------------------------------------------------------------------
    // Jeton : à appeler par les contrôleurs des formulaires protégés.
    // Usage unique : le jeton est retiré de la session même s'il est expiré.
    // ------------------------------------------------------------------
    public static function consumeToken($jeton): bool
    {
        if (!self::ACTIF) {
            return true;
        }
        if (!is_string($jeton) || !preg_match('/\A[a-f0-9]{64}\z/', $jeton)) {
            return false;
        }
        $empreinte = hash('sha256', $jeton);
        $etat = &self::etat();
        $jetons = &$etat['jetons'];
        $expiration = $jetons[$empreinte] ?? null;
        unset($jetons[$empreinte]);
        return is_int($expiration) && $expiration >= time();
    }

    // ------------------------------------------------------------------
    // Création d'un puzzle
    // ------------------------------------------------------------------
    private static function nouveauDefi(): array
    {
        $etat = &self::etat();
        $maintenant = time();

        // Limite de fréquence par session
        $etat['emis'] = array_values(array_filter($etat['emis'], static fn ($t) => $t > $maintenant - 600));
        if (count($etat['emis']) >= self::DEFIS_MAX_10MIN) {
            self::json(['ok' => false, 'message' => 'Trop de puzzles demandés. Patiente quelques minutes.'], 429);
        }
        $etat['emis'][] = $maintenant;

        [$pieceL, $pieceH, , ] = self::geometrie();
        $l = intdiv($pieceL, self::ECHELLE);
        $h = intdiv($pieceH, self::ECHELLE);

        $scene = random_int(0, self::nombreScenes() - 1);
        $cx = random_int(0, self::SOURCE_L - self::LARGEUR * self::ECHELLE);
        $cy = random_int(0, self::SOURCE_H - self::HAUTEUR * self::ECHELLE);
        $lignes = self::lignes($scene, $cx, $cy);

        // Emplacement : parmi 14 tirages, celui où l'illustration est la plus détaillée
        // (les fonds gravés ont de grandes zones sombres où la pièce serait illisible).
        $meilleur = null;
        for ($essai = 0; $essai < 14; $essai++) {
            // x : loin du départ pour qu'un simple « tirer jusqu'au bout » ne suffise pas
            $x = random_int($l + 16, self::LARGEUR - $l - 6);
            $y = random_int(6, self::HAUTEUR - $h - 6);
            $score = self::detail($lignes, $x * self::ECHELLE, $y * self::ECHELLE, $l * self::ECHELLE, $h * self::ECHELLE);
            if ($meilleur === null || $score > $meilleur[2]) {
                $meilleur = [$x, $y, $score];
            }
        }

        $defi = [
            'scene' => $scene,
            'cx'    => $cx,
            'cy'    => $cy,
            'grain' => random_int(1, PHP_INT_MAX),
            'x'     => $meilleur[0],
            'y'     => $meilleur[1],
            't'     => $maintenant,
            'essais' => 0,
        ];
        $id = bin2hex(random_bytes(12));

        // On garde au plus 3 puzzles ouverts par session (onglets connexion / inscription).
        $etat['defis'] = array_filter($etat['defis'], static fn ($d) => $d['t'] > $maintenant - self::DUREE_DEFI);
        while (count($etat['defis']) >= 3) {
            array_shift($etat['defis']);
        }
        $etat['defis'][$id] = $defi;

        [$fond, $piece] = self::dessiner($defi, $lignes);

        return [
            'ok'      => true,
            'id'      => $id,
            'largeur' => self::LARGEUR,
            'hauteur' => self::HAUTEUR,
            'pieceL'  => $l,
            'pieceH'  => $h,
            'y'       => $defi['y'],
            'essais'  => self::ESSAIS_MAX,
            'fond'    => 'data:image/' . (str_starts_with($fond, "\x89PNG") ? 'png' : 'jpeg') . ';base64,' . base64_encode($fond),
            'piece'   => 'data:image/png;base64,' . base64_encode($piece),
        ];
    }

    // ------------------------------------------------------------------
    // Vérification de la position envoyée par le curseur
    // ------------------------------------------------------------------
    private static function verifier(array $post): array
    {
        $etat = &self::etat();
        $id = is_string($post['id'] ?? null) ? $post['id'] : '';
        $defi = $etat['defis'][$id] ?? null;

        if ($defi === null || $defi['t'] < time() - self::DUREE_DEFI) {
            unset($etat['defis'][$id]);
            return ['ok' => false, 'expire' => true, 'message' => 'Ce puzzle a expiré. En voici un nouveau.'];
        }

        $etat['defis'][$id]['essais']++;
        $restants = self::ESSAIS_MAX - $etat['defis'][$id]['essais'];

        $x = filter_var($post['x'] ?? null, FILTER_VALIDATE_FLOAT);
        $duree = filter_var($post['duree'] ?? null, FILTER_VALIDATE_INT);
        $trace = json_decode(is_string($post['trace'] ?? null) ? $post['trace'] : '[]', true);

        $reussi = $x !== false && $duree !== false
            && abs($x - $defi['x']) <= self::TOLERANCE
            && self::gesteHumain(is_array($trace) ? $trace : [], (int) $duree, (float) $x);

        if ($reussi) {
            unset($etat['defis'][$id]);
            $jeton = bin2hex(random_bytes(32));
            // Nettoyage des jetons expirés, 5 jetons au plus
            $etat['jetons'] = array_filter($etat['jetons'], static fn ($exp) => $exp >= time());
            while (count($etat['jetons']) >= 5) {
                array_shift($etat['jetons']);
            }
            $etat['jetons'][hash('sha256', $jeton)] = time() + self::DUREE_JETON;
            return ['ok' => true, 'jeton' => $jeton, 'duree' => self::DUREE_JETON];
        }

        if ($restants <= 0) {
            unset($etat['defis'][$id]);
            return ['ok' => false, 'expire' => true, 'restants' => 0, 'message' => 'Plus d\'essais pour ce puzzle. En voici un nouveau.'];
        }
        return ['ok' => false, 'restants' => $restants, 'message' => 'Presque ! Ajuste la pièce et réessaie.'];
    }

    // Contrôles légers du geste : écartent les envois directs et les glissements parfaitement mécaniques
    // sans gêner un humain (souris, doigt ou clavier).
    private static function gesteHumain(array $trace, int $duree, float $x): bool
    {
        if ($duree < self::GESTE_MIN_MS || $duree > self::DUREE_DEFI * 1000) {
            return false;
        }
        $n = count($trace);
        if ($n < 3 || $n > 400) {
            return false;
        }
        $tPrec = -1.0;
        $pas = [];
        $xPrec = null;
        foreach ($trace as $point) {
            if (!is_array($point) || count($point) < 2 || !is_numeric($point[0]) || !is_numeric($point[1])) {
                return false;
            }
            $t = (float) $point[0];
            if ($t < $tPrec || $t > $duree + 50) {
                return false;          // le temps doit avancer
            }
            if ($xPrec !== null) {
                $pas[] = round((float) $point[1] - $xPrec, 1) . '/' . round($t - $tPrec);
            }
            $tPrec = $t;
            $xPrec = (float) $point[1];
        }
        if (abs($xPrec - $x) > 2) {
            return false;              // le tracé doit finir là où la pièce a été lâchée
        }
        // Mouvement parfaitement régulier (même pas, même intervalle) : script.
        return $n < 8 || count(array_unique($pas)) > 1;
    }

    // ------------------------------------------------------------------
    // Dessin : fond troué + pièce (PNG produits sans GD)
    // ------------------------------------------------------------------

    // [largeur pièce, hauteur pièce, origine X du carré, origine Y du carré] en pixels réels (×2).
    private static function geometrie(): array
    {
        $c = self::COTE * self::ECHELLE;
        $r = self::TENON * self::ECHELLE;
        $marge = 3;
        $haut = (int) ceil($r * 1.5) + $marge;     // tenon du haut
        $droite = (int) ceil($r * 1.5) + $marge;   // tenon de droite
        $l = $marge + $c + $droite;
        $h = $haut + $c + $marge;
        // dimensions paires pour tomber juste en pixels logiques
        return [$l + ($l % 2), $h + ($h % 2), $marge, $haut];
    }

    // Distance signée à la forme de la pièce (négative à l'intérieur) : carré + 2 tenons − 1 encoche.
    private static function distance(float $px, float $py, int $ox, int $oy): float
    {
        $c = self::COTE * self::ECHELLE;
        $r = self::TENON * self::ECHELLE;
        $mx = $ox + $c / 2;
        $my = $oy + $c / 2;
        $dx = abs($px - $mx) - $c / 2;
        $dy = abs($py - $my) - $c / 2;
        $carre = min(max($dx, $dy), 0.0) + hypot(max($dx, 0.0), max($dy, 0.0));
        $haut = hypot($px - $mx, $py - ($oy - $r * 0.45)) - $r;
        $droite = hypot($px - ($ox + $c + $r * 0.45), $py - $my) - $r;
        $encoche = hypot($px - ($ox + $r * 0.4), $py - $my) - $r * 0.85;
        return max(min($carre, $haut, $droite), -$encoche);
    }

    // Lignes de pixels RGB (640×320) de la scène, recadrées en (cx, cy).
    private static function lignes(int $scene, int $cx, int $cy): array
    {
        $fichier = __DIR__ . '/captcha-scenes/scene-' . $scene . '.rgb.z';
        $brut = is_readable($fichier) ? gzuncompress((string) file_get_contents($fichier)) : false;
        if ($brut === false || strlen($brut) !== self::SOURCE_L * self::SOURCE_H * 3) {
            throw new RuntimeException('Illustration manquante ou invalide : ' . basename($fichier));
        }
        $L = self::LARGEUR * self::ECHELLE;
        $lignes = [];
        for ($y = 0; $y < self::HAUTEUR * self::ECHELLE; $y++) {
            $lignes[] = substr($brut, (($cy + $y) * self::SOURCE_L + $cx) * 3, $L * 3);
        }
        return $lignes;
    }

    // Mesure du détail d'une zone : luminosité moyenne + écarts entre pixels voisins (échantillonnés).
    private static function detail(array $lignes, int $x0, int $y0, int $l, int $h): float
    {
        $somme = 0; $ecarts = 0; $n = 0;
        for ($j = 0; $j < $h; $j += 4) {
            $ligne = $lignes[$y0 + $j];
            $prec = null;
            for ($i = 0; $i < $l; $i += 3) {
                $v = ord($ligne[($x0 + $i) * 3 + 1]);   // canal vert ≈ luminosité
                $somme += $v;
                if ($prec !== null) {
                    $ecarts += abs($v - $prec);
                }
                $prec = $v;
                $n++;
            }
        }
        return $n ? ($somme / $n) * 0.6 + ($ecarts / $n) * 2.0 : 0.0;
    }

    private static function dessiner(array $d, array $lignes): array
    {
        $L = self::LARGEUR * self::ECHELLE;
        $H = self::HAUTEUR * self::ECHELLE;

        // Grain propre à chaque puzzle : quelques pixels éclaircis ou assombris (invisible à l'œil),
        // pour qu'une simple différence avec le fond public ne révèle pas l'empreinte.
        mt_srand((int) ($d['grain'] ?? 1));
        foreach ($lignes as &$l) {
            for ($n = 0; $n < 160; $n++) {
                $k = mt_rand(0, $L - 1) * 3 + mt_rand(0, 2);
                $l[$k] = chr(max(0, min(255, ord($l[$k]) + mt_rand(-14, 14))));
            }
        }
        unset($l);
        mt_srand();

        [$pl, $ph, $ox, $oy] = self::geometrie();
        $x0 = $d['x'] * self::ECHELLE;
        $y0 = $d['y'] * self::ECHELLE;
        // 1er passage : couverture anti-crénelée de la forme (0 = dehors, 1 = dedans)
        $couv = [];
        for ($j = 0; $j < $ph; $j++) {
            for ($i = 0; $i < $pl; $i++) {
                $couv[$j][$i] = max(0.0, min(1.0, 0.5 - self::distance($i + 0.5, $j + 0.5, $ox, $oy)));
            }
        }
        // Voisinage en disque de rayon 2 px : sert à tracer le liseré intérieur.
        $voisins = [];
        for ($v = -2; $v <= 2; $v++) {
            for ($u = -2; $u <= 2; $u++) {
                if ($u * $u + $v * $v <= 5 && ($u || $v)) {
                    $voisins[] = [$u, $v];
                }
            }
        }

        // 2e passage : pièce (RGBA) et empreinte dans le fond
        $piece = [];
        for ($j = 0; $j < $ph; $j++) {
            $ligne = &$lignes[$y0 + $j];
            $rgba = '';
            for ($i = 0; $i < $pl; $i++) {
                $c = $couv[$j][$i];
                $bord = 0.0;
                if ($c > 0) {
                    $min = $c;
                    foreach ($voisins as [$u, $v]) {
                        $min = min($min, $couv[$j + $v][$i + $u] ?? 0.0);
                    }
                    $bord = $c - $min;                          // liseré d'environ 2 px, à l'intérieur
                }
                $k = ($x0 + $i) * 3;
                $r = ord($ligne[$k]); $g = ord($ligne[$k + 1]); $b = ord($ligne[$k + 2]);

                // Pièce : pixels d'origine + liseré lilas clair, transparente hors de la forme
                $rgba .= chr((int) ($r + (243 - $r) * $bord * 0.9))
                    . chr((int) ($g + (215 - $g) * $bord * 0.9))
                    . chr((int) ($b + (247 - $b) * $bord * 0.9))
                    . chr((int) round($c * 255));

                if ($c > 0) {
                    // Empreinte : assombrie + liseré clair
                    $ombre = $c * 0.66;
                    $r = $r * (1 - $ombre); $g = $g * (1 - $ombre); $b = $b * (1 - $ombre);
                    $r += (255 - $r) * $bord * 0.85; $g += (255 - $g) * $bord * 0.85; $b += (255 - $b) * $bord * 0.85;
                    $ligne[$k] = chr((int) $r); $ligne[$k + 1] = chr((int) $g); $ligne[$k + 2] = chr((int) $b);
                }
            }
            unset($ligne);
            $piece[] = $rgba;
        }

        return [self::compresserFond(self::png($L, $H, $lignes, 2)), self::png($pl, $ph, $piece, 6)];
    }

    // Les gravures se compressent mal en PNG (~500 Ko) : si l'extension GD est présente (cas de XAMPP),
    // le fond est converti en JPEG (~70 Ko). Sinon, le PNG reste utilisable.
    public static function formatFond(): string
    {
        return function_exists('imagecreatefromstring') && function_exists('imagejpeg') ? 'jpeg' : 'png';
    }

    private static function compresserFond(string $png): string
    {
        if (self::formatFond() !== 'jpeg') {
            return $png;
        }
        $image = @imagecreatefromstring($png);
        if ($image === false) {
            return $png;
        }
        ob_start();
        imagejpeg($image, null, 84);
        $jpeg = (string) ob_get_clean();
        imagedestroy($image);
        return $jpeg !== '' ? $jpeg : $png;
    }

    // Encodeur PNG minimal : type 2 (RGB) ou 6 (RGBA), filtre « aucun », compression zlib.
    private static function png(int $l, int $h, array $lignes, int $type): string
    {
        $chunk = static function (string $nom, string $donnees): string {
            return pack('N', strlen($donnees)) . $nom . $donnees . pack('N', crc32($nom . $donnees));
        };
        $brut = "\0" . implode("\0", $lignes);
        return "\x89PNG\r\n\x1a\n"
            . $chunk('IHDR', pack('NNCCCCC', $l, $h, 8, $type, 0, 0, 0))
            . $chunk('IDAT', (string) gzcompress($brut, 6))
            . $chunk('IEND', '');
    }

    // ------------------------------------------------------------------
    // Outils
    // ------------------------------------------------------------------
    private static function nombreScenes(): int
    {
        $n = 0;
        while (is_file(__DIR__ . '/captcha-scenes/scene-' . $n . '.rgb.z')) {
            $n++;
        }
        if ($n === 0) {
            throw new RuntimeException('Aucune illustration dans Controllers/captcha-scenes/.');
        }
        return $n;
    }

    private static function &etat(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            require_once __DIR__ . '/../session.php';
        }
        if (!is_array($_SESSION['yq_captcha'] ?? null)) {
            $_SESSION['yq_captcha'] = ['defis' => [], 'jetons' => [], 'emis' => []];
        }
        return $_SESSION['yq_captcha'];
    }

    private static function json(array $donnees, int $code = 200): void
    {
        http_response_code($code);
        echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
