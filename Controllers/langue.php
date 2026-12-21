<?php
// Langue du site : français (par défaut) ou anglais, choisie dans « Mon profil ».
declare(strict_types=1);

/* Fonctionnement
   - Les pages restent écrites en français. Quand la langue choisie est l'anglais, la page HTML
     produite par PHP est traduite juste avant l'envoi (tampon de sortie), avec le dictionnaire
     lang/en.php (texte français => texte anglais).
   - Les textes ajoutés ensuite par JavaScript (messages, fenêtres, contenus chargés) sont traduits
     dans le navigateur par Views/js/yq-langue.js, avec le même dictionnaire (lang/dictionnaire.php).
   - Un texte absent du dictionnaire reste en français. Pour le traduire : ajouter une ligne dans
     lang/en.php. Pour lister les textes manquants : créer le fichier vide lang/manquants.txt,
     parcourir le site en anglais, puis lire ce fichier (il se remplit tout seul).
   - Les contenus ajoutés dans la base (quêtes, totems, guildes…) sont traduits automatiquement
     une seule fois, puis enregistrés : voir Controllers/traductionAuto.php.
   - Choix enregistré dans le cookie yq_langue (1 an) : index.php?action=changer-langue. */

require_once __DIR__ . '/traductionAuto.php';

const YQ_LANGUES = ['fr', 'en'];

function yqLangue(): string
{
    static $langue = null;
    if ($langue === null) {
        $cookie = $_COOKIE['yq_langue'] ?? 'fr';
        $langue = in_array($cookie, YQ_LANGUES, true) ? $cookie : 'fr';
    }
    return $langue;
}

// Dossier du site vu depuis le navigateur (ex. /Esprit-PI-2A6-2026-YallaQuest), même calcul que session.php.
function yqBaseUrl(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $racine = str_replace('\\', '/', dirname(__DIR__));
    $fichier = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    if ($fichier !== '' && stripos($fichier, $racine . '/') === 0) {
        $relatif = substr($fichier, strlen($racine));          // ex. /Views/front-office/pages/x.php
        if (substr($script, -strlen($relatif)) === $relatif) {
            return rtrim(substr($script, 0, -strlen($relatif)), '/');
        }
    }
    $vues = strpos($script, '/Views/');
    return rtrim($vues === false ? dirname($script) : substr($script, 0, $vues), '/.');
}

function yqChangerLangue(string $langue): void
{
    $langue = in_array($langue, YQ_LANGUES, true) ? $langue : 'fr';
    setcookie('yq_langue', $langue, [
        'expires' => time() + 365 * 24 * 3600,
        'path' => (yqBaseUrl() === '' ? '' : yqBaseUrl()) . '/',
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => false,   // lu aussi par yq-langue.js
    ]);
    $_COOKIE['yq_langue'] = $langue;
}

// ------------------------------------------------------------------
// Dictionnaire
// ------------------------------------------------------------------

function yqNormaliser(string $texte): string
{
    return trim((string) preg_replace('/\s+/u', ' ', $texte));
}

/** @return array{textes: array<string,string>, motifs: list<array{0:string,1:string,2:string}>, index: array<string,list<int>>} */
function yqDictionnaire(): array
{
    static $dico = null;
    if ($dico !== null) {
        return $dico;
    }
    $brut = is_file(__DIR__ . '/../lang/en.php') ? require __DIR__ . '/../lang/en.php' : [];
    $textes = [];
    foreach (($brut['textes'] ?? []) as $fr => $en) {
        $textes[yqNormaliser((string) $fr)] = (string) $en;
    }
    // Motifs à trous : « Niveau {0} » => « Level {0} » ; {0#} n'accepte qu'un nombre (« {0#} jours »).
    // Rangés par début de texte pour aller vite.
    $motifs = [];
    $index = [];
    foreach (($brut['motifs'] ?? []) as $fr => $en) {
        $fr = yqNormaliser((string) $fr);
        $morceaux = preg_split('/(\{\d+#?\})/', $fr, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $regex = '';
        foreach ($morceaux as $m) {
            $regex .= preg_match('/^\{(\d+)(#?)\}$/', $m, $n)
                ? '(?<v' . $n[1] . '>' . ($n[2] === '#' ? '[\d\s.,+−-]*\d' : '.+?') . ')'
                : preg_quote($m, '/');
        }
        $motifs[] = [$fr, (string) $en, '/^' . $regex . '$/su'];
        $index[yqCleMotif($fr)][] = count($motifs) - 1;
    }
    // Les motifs les plus précis (le plus de texte fixe) sont essayés d'abord.
    $fixe = static fn (int $i): int => mb_strlen((string) preg_replace('/\{\d+#?\}/', '', $motifs[$i][0]));
    foreach ($index as &$liste) {
        usort($liste, static fn (int $x, int $y): int => $fixe($y) <=> $fixe($x));
    }
    unset($liste);
    return $dico = ['textes' => $textes, 'motifs' => $motifs, 'index' => $index];
}

function yqCleMotif(string $texte): string
{
    // Clé = 2 premiers caractères s'ils sont fixes (pas une partie variable), sinon « * » (essayé pour tout texte).
    return preg_match('/^[^{]{2}/u', $texte) ? mb_strtolower(mb_substr($texte, 0, 2)) : '*';
}

// Traduit un texte (déjà décodé) ; renvoie null s'il n'est pas dans le dictionnaire.
// Ordre : texte exact, motif à trous, dates françaises, puis morceau par morceau (« Course à pied - Facile »).
function yqTraduireTexte(string $texte): ?string
{
    $cle = yqNormaliser($texte);
    if ($cle === '' || !preg_match('/\p{L}/u', $cle)) {
        return null;
    }
    // Absent du dictionnaire : traduction automatique déjà enregistrée (contenus de la base), sinon morceau par morceau.
    $traduit = yqTraduireSimple($cle) ?? yqAutoTraduire($cle) ?? yqTraduireMorceaux($cle);
    if ($traduit === null) {
        yqNoterManquant($cle);
    }
    return $traduit;
}

function yqTraduireSimple(string $cle): ?string
{
    $traduit = yqTraduireExactOuMotif($cle);
    if ($traduit !== null) {
        return $traduit;
    }
    $dates = yqDatesEnAnglais($cle);
    if ($dates !== $cle) {
        return yqTraduireExactOuMotif($dates) ?? (yqResteFrancais($dates) ? null : $dates);
    }
    return null;
}

function yqTraduireExactOuMotif(string $cle): ?string
{
    $dico = yqDictionnaire();
    if (isset($dico['textes'][$cle])) {
        return $dico['textes'][$cle];
    }
    foreach (array_merge($dico['index'][mb_strtolower(mb_substr($cle, 0, 2))] ?? [], $dico['index']['*'] ?? []) as $i) {
        [, $en, $regex] = $dico['motifs'][$i];
        if (preg_match($regex, $cle, $m)) {
            $traduit = (string) preg_replace_callback('/\{(\d+)\}/', static function (array $n) use ($m, $dico): string {
                $valeur = $m['v' . $n[1]] ?? '';
                return $dico['textes'][$valeur] ?? $dico['textes'][mb_strtolower($valeur)] ?? yqAutoTraduire($valeur) ?? yqDatesEnAnglais($valeur);
            }, $en);
            if ($traduit !== $cle) {
                return $traduit;
            }
        }
    }
    return null;
}

const YQ_SEPARATEURS = '/(\s+·\s*|\s*·\s+|\s+[-–—]\s+|\s*:\s+|^:\s*|\s*\(\s*|\s*\)\s*|…$)/u';

// « Abdos du soir - Moyenne », « Course à pied (km) » : chaque morceau traduit à part.
function yqTraduireMorceaux(string $cle): ?string
{
    $morceaux = preg_split(YQ_SEPARATEURS, $cle, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($morceaux === false || count($morceaux) < 2) {
        return null;
    }
    $traduits = 0;
    foreach ($morceaux as $i => $m) {
        if ($i % 2 === 1) {
            $morceaux[$i] = preg_replace('/^\s+:\s+$/u', ': ', $m);   // « a : b » => « a: b »
            continue;
        }
        if (!preg_match('/\p{L}/u', $m)) {
            continue;
        }
        $t = yqTraduireSimple(trim($m));
        if ($t !== null) {
            $morceaux[$i] = $t;
            $traduits++;
        } else {
            yqNoterManquant(trim($m));
        }
    }
    return $traduits > 0 ? implode('', $morceaux) : null;
}

// Dates écrites en français par PHP ou JavaScript : « lundi 21 décembre », « 10 déc. 2026 à 18:30 ».
function yqDatesEnAnglais(string $texte): string
{
    static $mois = ['janvier' => 'January', 'février' => 'February', 'mars' => 'March', 'avril' => 'April', 'mai' => 'May',
        'juin' => 'June', 'juillet' => 'July', 'août' => 'August', 'septembre' => 'September', 'octobre' => 'October',
        'novembre' => 'November', 'décembre' => 'December', 'janv.' => 'Jan.', 'févr.' => 'Feb.', 'avr.' => 'Apr.',
        'juil.' => 'Jul.', 'sept.' => 'Sept.', 'oct.' => 'Oct.', 'nov.' => 'Nov.', 'déc.' => 'Dec.'];
    static $jours = ['lundi' => 'Monday', 'mardi' => 'Tuesday', 'mercredi' => 'Wednesday', 'jeudi' => 'Thursday',
        'vendredi' => 'Friday', 'samedi' => 'Saturday', 'dimanche' => 'Sunday'];
    $texte = (string) preg_replace_callback('/\b(\d{1,2})(?:er)?\s+(janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre|janv\.|févr\.|avr\.|juil\.|sept\.|oct\.|nov\.|déc\.)(?=\s|$|[,.;)·])/iu',
        static fn (array $m): string => $m[1] . ' ' . $mois[mb_strtolower($m[2])], $texte);
    $texte = (string) preg_replace_callback('/\b(lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche)\b(?=\s+\d)/iu',
        static fn (array $m): string => $jours[mb_strtolower($m[1])], $texte);
    return (string) preg_replace('/(\d{4}|\d{1,2}\s+\p{Lu}[\p{L}.]+)\s+à\s+(\d{1,2}[:h]\d{2})/u', '$1 at $2', $texte);
}

function yqResteFrancais(string $texte): bool
{
    return preg_match("/[À-ÿœ’«»]|\\b(le|la|les|de|des|du|un|une|et|ou|en|au|aux|ton|ta|tes|votre|vos|pour|par|sur|avec|dans|pas|est|aucun|aucune|il|elle|jours?)\\b/iu", $texte) === 1;
}

// Garde la même mise en forme : espaces avant / après le texte.
function yqTraduireEnGardantEspaces(string $texte): ?string
{
    $traduit = yqTraduireTexte($texte);
    if ($traduit === null) {
        return null;
    }
    preg_match('/^\s*/u', $texte, $avant);
    preg_match('/\s*$/u', $texte, $apres);
    return $avant[0] . $traduit . $apres[0];
}

function yqNoterManquant(string $texte): void
{
    static $vus = [];
    $journal = __DIR__ . '/../lang/manquants.txt';
    if (isset($vus[$texte]) || !is_file($journal) || mb_strlen($texte) < 2) {
        return;
    }
    $vus[$texte] = true;
    // Seulement ce qui ressemble à du français (accent ou petit mot courant).
    if (!yqResteFrancais($texte)) {
        return;
    }
    $page = (string) ($_SERVER['REQUEST_URI'] ?? 'js');
    @file_put_contents($journal, str_replace(["\n", "\t"], ' ', $texte) . "\t" . $page . "\n", FILE_APPEND | LOCK_EX);
}

// ------------------------------------------------------------------
// Traduction d'une page HTML
// ------------------------------------------------------------------

const YQ_ATTRIBUTS_TRADUITS = ['placeholder', 'title', 'alt', 'aria-label', 'label', 'data-confirm', 'data-message',
    'data-title', 'data-titre', 'data-texte', 'data-tooltip', 'data-bs-original-title'];

function yqTraduireHtml(string $html): string
{
    if (!preg_match('/<[a-z!]/i', $html)) {
        return yqTraduireEnGardantEspaces($html) ?? $html;   // réponse en texte simple (ex. exit('...'))
    }
    $morceaux = preg_split('/(<script\b.*?<\/script\s*>|<style\b.*?<\/style\s*>|<textarea\b.*?<\/textarea\s*>|<!--.*?-->|<[a-z!\/][^>]*>)/is',
        $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($morceaux === false) {
        return $html;
    }
    $sortie = '';
    $optionSansValeur = null;   // index du morceau <option> sans attribut value
    $nePasTraduire = 0;         // profondeur dans un élément translate="no" / data-no-translate (une seule balise suivie)
    $baliseNePasTraduire = null;
    foreach ($morceaux as $i => $m) {
        if ($m === '') {
            continue;
        }
        if ($m[0] === '<') {
            if (preg_match('/^<(script|style|textarea|!--)/i', $m, $bloc)) {
                // Contenu jamais traduit (code, saisie de l'utilisateur) ; le placeholder d'un textarea l'est.
                if (strtolower($bloc[1]) === 'textarea' && $nePasTraduire === 0 && preg_match('/^<textarea\b[^>]*>/i', $m, $ouverture)) {
                    $m = yqTraduireAttributs($ouverture[0], 'textarea') . substr($m, strlen($ouverture[0]));
                }
                $sortie .= $m;
                continue;
            }
            if (preg_match('/^<([a-z][a-z0-9-]*)\b/i', $m, $b)) {
                $nom = strtolower($b[1]);
                if ($nePasTraduire > 0 && $nom === $baliseNePasTraduire && substr($m, -2) !== '/>') {
                    $nePasTraduire++;
                } elseif ($nePasTraduire === 0 && preg_match('/\s(translate\s*=\s*["\']no["\']|data-no-translate\b)/i', $m)) {
                    $nePasTraduire = 1;
                    $baliseNePasTraduire = $nom;
                }
                if ($nom === 'html') {
                    $m = preg_replace('/\slang\s*=\s*(["\'])fr\1/i', ' lang="en"', $m);
                }
                $m = $nePasTraduire > 0 ? $m : yqTraduireAttributs($m, $nom);
                $optionSansValeur = ($nom === 'option' && !preg_match('/\svalue\s*=/i', $m)) ? strlen($sortie) + strlen($m) - 1 : null;
                if ($optionSansValeur !== null) {
                    $sortie .= substr($m, 0, -1);
                    $optionSansValeur = strlen($sortie);
                    $sortie .= '>';
                    continue;
                }
            } elseif ($nePasTraduire > 0 && preg_match('/^<\/([a-z][a-z0-9-]*)/i', $m, $b) && strtolower($b[1]) === $baliseNePasTraduire) {
                $nePasTraduire--;
            }
            $sortie .= $m;
            continue;
        }
        // Texte entre deux balises
        if ($nePasTraduire > 0 || !preg_match('/\p{L}/u', $m)) {
            $sortie .= $m;
            continue;
        }
        $decode = html_entity_decode($m, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $traduit = yqTraduireEnGardantEspaces($decode);
        if ($traduit === null) {
            $sortie .= $m;
            continue;
        }
        if ($optionSansValeur !== null) {
            // <option>Texte</option> sans value : le formulaire doit toujours envoyer le texte français.
            $valeur = ' value="' . htmlspecialchars(yqNormaliser($decode), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
            $sortie = substr($sortie, 0, $optionSansValeur) . $valeur . substr($sortie, $optionSansValeur);
            $optionSansValeur = null;
        }
        $sortie .= htmlspecialchars($traduit, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    return $sortie;
}

function yqTraduireAttributs(string $balise, string $nom): string
{
    $attributs = YQ_ATTRIBUTS_TRADUITS;
    if ($nom === 'input' && preg_match('/\stype\s*=\s*["\']?(submit|button|reset)/i', $balise)) {
        $attributs[] = 'value';
    }
    if ($nom === 'meta' && preg_match('/\s(name|property)\s*=\s*["\'](description|og:title|og:description)["\']/i', $balise)) {
        $attributs[] = 'content';
    }
    $liste = implode('|', array_map(static fn ($a) => preg_quote($a, '/'), $attributs));
    return (string) preg_replace_callback('/(\s(?:' . $liste . ')\s*=\s*)("([^"]*)"|\'([^\']*)\')/i', static function (array $a): string {
        $valeur = $a[2][0] === '"' ? $a[3] : ($a[4] ?? '');
        $traduit = yqTraduireTexte(html_entity_decode($valeur, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        return $traduit === null ? $a[0] : $a[1] . '"' . htmlspecialchars($traduit, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
    }, $balise);
}

// Scripts du navigateur ajoutés en tête de page : dictionnaire puis traducteur.
function yqScriptsLangue(): string
{
    $base = yqBaseUrl();
    $nonce = htmlspecialchars((string) ($GLOBALS['cspNonce'] ?? ''), ENT_QUOTES, 'UTF-8');
    $version = (int) @filemtime(__DIR__ . '/../lang/en.php') . '-' . (int) @filemtime(__DIR__ . '/../Views/js/yq-langue.js')
        . '-' . yqAutoVersion();
    return "\n<script nonce=\"$nonce\" src=\"$base/lang/dictionnaire.php?v=$version\"></script>"
        . "\n<script nonce=\"$nonce\" src=\"$base/Views/js/yq-langue.js?v=$version\"></script>\n";
}

function yqTamponTraduction(string $tampon, int $phase): string
{
    // Seules les pages HTML (et le texte simple) sont traduites ; JSON, images, fichiers : inchangés.
    foreach (headers_list() as $entete) {
        if (stripos($entete, 'Content-Type:') === 0 && !preg_match('#text/(html|plain)#i', $entete)) {
            return $tampon;
        }
        if (stripos($entete, 'Location:') === 0) {
            return $tampon;
        }
    }
    if ($tampon === '') {
        return $tampon;
    }
    $traduit = yqTraduireHtml($tampon);
    // Contenus de la base pas encore traduits : un appel à l'API, puis la page est traduite à nouveau.
    try {
        if (yqAutoTraduireFile()) {
            $traduit = yqTraduireHtml($tampon);
        }
    } catch (Throwable $e) {
        error_log('Traduction auto : ' . $e->getMessage());
    }
    if (preg_match('/<head\b[^>]*>/i', $traduit, $h, PREG_OFFSET_CAPTURE)) {
        $fin = $h[0][1] + strlen($h[0][0]);
        $traduit = substr($traduit, 0, $fin) . yqScriptsLangue() . substr($traduit, $fin);
    }
    return $traduit;
}

// Démarrage : une seule fois par requête, avant toute sortie.
if (yqLangue() === 'en' && PHP_SAPI !== 'cli' && !defined('YQ_LANGUE_ACTIVE')) {
    define('YQ_LANGUE_ACTIVE', true);
    $GLOBALS['navbarLangue'] = 'en';
    ob_start('yqTamponTraduction');
}
