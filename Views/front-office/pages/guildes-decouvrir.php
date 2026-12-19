<?php
// Guildes : page d'introduction publique (explique le concept, puis deux choix : toutes les guildes ou ma guilde).
// Vue seulement : les chiffres viennent de GuildePageC::apercu() et des constantes des contrôleurs.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
require_once __DIR__ . '/../../../Controllers/guildePageC.php';

$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? ($GLOBALS['cspNonce'] ?? bin2hex(random_bytes(16)));
$currentPage = 'guildes-decouvrir';
$pageTitle = 'Découvrir les guildes · Yalla Quest';

$connecte = AuthController::isAuthenticated() && !empty($_SESSION['user_id']);
$apercu = GuildePageC::apercu($connecte ? (int) $_SESSION['user_id'] : null);
$maGuilde = $apercu['maGuilde'];
$nbGuildes = (int) $apercu['nbGuildes'];
$aVoter = (int) $apercu['aVoter'];

$e = static fn ($texte): string => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
// Sans compte, les liens vers l'application passent par la connexion (login.php ne gère pas d'adresse de retour).
$lien = static fn (string $vue): string => $connecte ? 'guildes.php#' . $vue : 'login.php';
$liste = static function (array $mots): string {
    $mots = array_map(static fn ($m) => mb_strtolower((string) $m, 'UTF-8'), $mots);
    $dernier = array_pop($mots);
    return $mots ? implode(', ', $mots) . ' et ' . $dernier : (string) $dernier;
};

/* Images de Views/img/guildes/ (fournies à part) : ?v= change quand le fichier change. Tant qu'un fichier manque,
   un aplat de même format porte le nom de l'emplacement. Le cadre parent fixe le format. */
$image = static function (string $slot, int $largeur, int $hauteur, string $alt, string $attributs = '') use ($e): string {
    $fichier = __DIR__ . '/../../img/guildes/' . $slot . '.webp';
    $chargement = $slot === 'guildes-heros' ? ' fetchpriority="high"' : ' loading="lazy" decoding="async"';
    if (is_file($fichier)) {
        [$largeur, $hauteur] = @getimagesize($fichier) ?: [$largeur, $hauteur];   // taille réelle du fichier livré
        return '<img src="../../img/guildes/' . $e($slot) . '.webp?v=' . (int) filemtime($fichier) . '" width="' . $largeur
            . '" height="' . $hauteur . '" alt="' . $e($alt) . '"' . $chargement . $attributs . '>';
    }
    return '<div class="yq-gd-vide" role="img" aria-label="' . $e($alt) . '"' . $attributs . '><span aria-hidden="true">'
        . $e($slot) . '</span></div>';
};

// Petites icônes en pixels (grille 9 × 9) dessinées en lilas : « # » = case pleine.
$pixels = static function (array $lignes, string $classe = 'yq-gd-icone'): string {
    $cases = '';
    foreach ($lignes as $y => $ligne) {
        foreach (str_split($ligne) as $x => $c) {
            $cases .= $c === '#' ? 'M' . $x . ' ' . $y . 'h1v1h-1z' : '';
        }
    }
    return '<svg class="' . $classe . '" viewBox="0 0 9 9" width="28" height="28" aria-hidden="true" focusable="false" shape-rendering="crispEdges"><path d="' . $cases . '"/></svg>';
};
$iconeBanniere = $pixels(['#........', '#########', '#.#####.#', '#.#...#.#', '#.#####.#', '#..###..#', '#...#...#', '#........', '#........']);
$iconeCouronne = $pixels(['.........', '#...#...#', '##.###.##', '#########', '#.#.#.#.#', '#########', '#########', '.........', '.........']);

$places = (int) $apercu['membresMax'];
$avantages = $apercu['avantages'];   // cumul des avantages au dernier palier : places, bonus d'XP, badge
$concept = [
    ['Quêtes de groupe', 'Des quêtes|choisies ensemble', 'guildes-concept-1',
        'Des chevaliers animaux, béliers, chats, souris et grenouille, assis autour d’une table ronde en pierre, posent chacun une carte lumineuse au centre.',
        'Chaque membre propose une quête : sa compétence, sa difficulté, son XP. La guilde vote pour ou contre avant une date limite, '
        . (int) $apercu['voteJoursMax'] . ' jours au plus. Les quêtes adoptées rejoignent son catalogue.'],
    ['Événements', 'Des défis|entre guildes', 'guildes-concept-2',
        'Un bélier, une souris, une grenouille et un chat en armure penchés sur une carte de campagne avec ses bannières ; par la fenêtre, un camp de tentes attend le défi.',
        $apercu['metiersActifs']
            ? 'Les officiers lancent un défi, interne ou contre une autre guilde. Chaque membre répond « Je participe » ou « Peut-être ». Participer rapporte '
              . (int) $apercu['xpParticipation'] . ' XP à la guilde, et la gagnante empoche ' . (int) $apercu['xpVictoire'] . ' XP de plus.'
            : 'Les officiers lancent des défis, internes ou contre une autre guilde, et chaque membre dit s’il participe.'],
    ['Niveaux', 'Une guilde|qui grandit', 'guildes-concept-3',
        'Une petite souris voyageuse, bâton à la main, face à une immense porte circulaire en pierre dont les anneaux gravés s’illuminent un à un.',
        $apercu['metiersActifs']
            ? 'Chaque action remplit la jauge d’XP de la guilde : ' . $liste($apercu['sourcesXp']) . '. Chaque niveau apporte ses avantages : jusqu’à '
              . (int) $avantages['places'] . ' places de plus que les ' . $places . ' du départ, +' . (int) $avantages['bonus']
              . ' % d’XP et les badges ' . $liste($apercu['badges']) . '.'
            : 'Chaque quête adoptée et réalisée fait avancer la guilde, membre après membre.'],
];

// Carte « Ma guilde » : membre, connecté sans guilde, ou visiteur.
if ($maGuilde) {
    $carteMienne = ['Ma guilde', $maGuilde['nom'], 'Reprends là où tu t’es arrêté.', 'guildes.php#g' . (int) $maGuilde['id']];
} elseif ($connecte) {
    $carteMienne = ['Ma guilde', 'Trouver ma guilde', 'Des guildes choisies pour toi.',
        'guildes.php#' . ($apercu['metiersActifs'] ? 'recommandations' : 'guildes')];
} else {
    $carteMienne = ['Ma guilde', 'Rejoindre l’aventure', 'Connecte-toi pour retrouver ou choisir ta guilde.', 'login.php'];
}
$ligneToutes = match (true) {
    $nbGuildes === 0 => 'Aucune guilde pour l’instant : fonde la première.',
    $nbGuildes === 1 => '1 guilde t’attend. Compare ses membres, ses places libres et ses quêtes.',
    default => $nbGuildes . ' guildes t’attendent. Compare leurs membres, leurs places libres et leurs quêtes.',
};
?>
<!DOCTYPE html>
<html lang="fr" data-yq-page="guildes-decouvrir">
<head>
  <?php require_once __DIR__ . '/../includes/head.php'; ?>
</head>
<body class="yq-gd">
<a class="yq-gd-evitement" href="#contenu">Aller au contenu</a>
<?php include_once __DIR__ . '/../includes/navbar.php'; ?>

<main id="contenu" tabindex="-1">

  <!-- ===== Héros : l'illustration à gauche, le titre à droite ===== -->
  <section class="yq-gd-heros" aria-labelledby="yq-gd-titre">
    <div class="yq-gd-heros-media">
      <?= $image('guildes-heros', 1344, 756, 'Trois compagnons en armure côte à côte sous un ciel d’étoiles et d’orbites : un chevalier au heaume fermé, un chat en tenue de cuir, un chevalier au casque à cornes de bélier.', ' data-yq-parallaxe="5"') ?>
    </div>
    <div class="yq-gd-heros-texte">
      <h1 id="yq-gd-titre"><span data-yq-entree>Plus fort</span> <span data-yq-entree>en</span> <span data-yq-entree>guilde.</span></h1>
      <p class="yq-gd-chapo" data-yq-entree>Une guilde, c’est une petite équipe qui choisit ses quêtes ensemble, vote, et grandit à chaque effort de ses membres.</p>
      <div class="yq-gd-actions" data-yq-entree>
        <a class="yq-gd-bouton yq-gd-bouton-contour" href="#concept">Comment ça marche</a>
        <a class="yq-gd-bouton" href="#choix">Choisir ma voie</a>
      </div>
    </div>
  </section>

  <!-- ===== Le concept : trois colonnes numérotées ===== -->
  <section class="yq-gd-section" id="concept" aria-labelledby="yq-gd-concept">
    <div class="yq-gd-cadre">
      <h2 id="yq-gd-concept" class="yq-gd-titre-icone" data-yq-revele>Le concept<?= $iconeBanniere ?></h2>
      <div class="yq-gd-colonnes">
        <?php foreach ($concept as $i => [$etiquette, $titre, $slot, $alt, $texte]): ?>
        <article class="yq-gd-colonne" data-yq-revele>
          <p class="yq-gd-etiquette">#<?= $i + 1 ?> · <?= $e($etiquette) ?></p>
          <h3><?= implode('<br>', array_map($e, explode('|', $titre))) ?></h3><!-- « | » : retour à la ligne voulu -->
          <p class="yq-gd-texte"><?= $e($texte) ?></p>
          <div class="yq-gd-carre"><?= $image($slot, 1000, 1000, $alt) ?></div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ===== Fonder ta guilde : bouton en haut à droite, image panoramique ===== -->
  <section class="yq-gd-section yq-gd-fonder" aria-labelledby="yq-gd-fonder">
    <div class="yq-gd-cadre">
      <div class="yq-gd-entete">
        <h2 id="yq-gd-fonder" class="yq-gd-titre-icone" data-yq-revele>Fonder ta guilde<?= $iconeCouronne ?></h2>
        <?php if (!$maGuilde): ?>
        <a class="yq-gd-bouton" href="<?= $e($lien('creer-guilde')) ?>">Créer une guilde</a>
        <?php endif; ?>
      </div>
      <?php if ($maGuilde): ?>
      <p class="yq-gd-intro">Tu fais déjà partie de <strong><?= $e($maGuilde['nom']) ?></strong>. Tu peux <a class="yq-gd-lien" href="guildes.php#proposer">proposer une quête à ta guilde</a>.</p>
      <?php else: ?>
      <p class="yq-gd-intro">Tu en deviens le fondateur : tu choisis le nom, la description et la façon de recruter. Tes officiers t’aident à animer la guilde.</p>
      <p class="yq-gd-intro">Pas encore prêt ? Commence par <a class="yq-gd-lien" href="#choix">en rejoindre une</a>.</p>
      <?php endif; ?>
      <div class="yq-gd-large">
        <?= $image('guildes-fonder', 2000, 857, 'Un gantelet d’armure appose un sceau lumineux sur une charte vierge posée sur une table en bois, entre une plume, des cartes et une petite bannière.', ' data-yq-parallaxe="6"') ?>
      </div>
    </div>
  </section>

  <!-- ===== Les deux choix ===== -->
  <section class="yq-gd-section yq-gd-choix" id="choix" aria-labelledby="yq-gd-choix">
    <div class="yq-gd-cadre">
      <h2 id="yq-gd-choix" data-yq-revele>Choisis ta voie</h2>
      <div class="yq-gd-cartes">
        <article class="yq-gd-carte" data-yq-revele>
          <div class="yq-gd-carte-image"><?= $image('guildes-choix-toutes', 1200, 900, 'De nuit, un voyageur renard, bâton à la main, contemple depuis un rocher une vallée semée de châteaux et de villages à bannières, traversée par une rivière.') ?></div>
          <div class="yq-gd-carte-corps">
            <p class="yq-gd-etiquette">Explorer</p>
            <h3><a class="yq-gd-etendu" href="<?= $e($lien('guildes')) ?>">Voir toutes les guildes</a></h3>
            <p class="yq-gd-texte"><?= $e($ligneToutes) ?></p>
            <span class="yq-gd-fleche" aria-hidden="true">→</span>
          </div>
        </article>
        <article class="yq-gd-carte yq-gd-carte-mise" data-yq-revele>
          <div class="yq-gd-carte-image">
            <span class="yq-gd-badge">Pour toi</span>
            <?= $image('guildes-choix-mienne', 1200, 900, 'Un chevalier chat pousse les deux battants d’une grande porte : derrière, la salle de sa guilde, sa bannière, son feu et ses compagnons qui l’accueillent.') ?>
          </div>
          <div class="yq-gd-carte-corps">
            <p class="yq-gd-etiquette"><?= $e($carteMienne[0]) ?></p>
            <h3><a class="yq-gd-etendu" href="<?= $e($carteMienne[3]) ?>"><?= $e($carteMienne[1]) ?></a></h3>
            <p class="yq-gd-texte"><?= $e($carteMienne[2]) ?></p>
            <?php if ($maGuilde && $aVoter > 0): ?>
            <p><span class="yq-gd-badge"><?= $aVoter ?> vote<?= $aVoter > 1 ? 's t’attendent' : ' t’attend' ?></span></p>
            <?php elseif ($connecte && !$maGuilde): ?>
            <p><a class="yq-gd-lien yq-gd-dessus" href="guildes.php#creer-guilde">ou en créer une</a></p>
            <?php endif; ?>
            <span class="yq-gd-fleche" aria-hidden="true">→</span>
          </div>
        </article>
      </div>
    </div>
  </section>
</main>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
<?php require_once __DIR__ . '/../includes/scripts.php'; ?>
</body>
</html>
