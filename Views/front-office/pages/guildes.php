<?php
// Amine : guildes. Houssem : protection CSRF/XSS. Guildes : données de la base, formulaires « Créer une guilde » et « Proposer une quête ».
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'guildes';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireAuth();

require_once __DIR__ . '/../../../Controllers/guildePageC.php';

/* Vue = affichage uniquement. GuildePageC traite les formulaires et prépare toutes les données ($guildes, $maGuilde...).
   Une <section class="yq-view"> par adresse : #guildes, #g<id> (une par guilde), #quetes,
   #creer-guilde et #proposer (les deux formulaires). Sans adresse, la section .yq-default s'affiche.
   Styles : Views/css/guildes.css (préfixe g-). */

$page = GuildePageC::afficher((int) $_SESSION['user_id']);
extract($page, EXTR_SKIP);

require __DIR__ . '/../includes/guildeMetiers/aidesVue.php';

$libelleStatut = ['en_vote' => 'En vote', 'adoptee' => 'Adoptée', 'rejetee' => 'Rejetée'];

// Données déjà préparées par le contrôleur, réorganisées pour l'affichage (aucune requête ici).
$attente = $attente ?? [];   // candidatures en attente : seulement pour les officiers
$rolesMaGuilde = [];
foreach ($inactivite['membres'] ?? [] as $m) {
    $rolesMaGuilde[(int) $m['id_utilisateur']] = $m['role'];
}
$rangs = [];
foreach ($classement['total']['guildes'] ?? [] as $l) {
    $rangs[(int) $l['id_guilde']] = (int) $l['rang'];
}
$niveauMaGuilde = isset($niveauXp['prog']) ? (int) $niveauXp['prog']['niveau'] : null;
$enVoteMaGuilde = $maGuilde ? count(array_filter($propsParGuilde[(int) $maGuilde['id_guilde']] ?? [], static fn ($p) => $p['statut'] === 'en_vote')) : 0;

// Blason d'une guilde (image existante, passée en bichromie lilas par la feuille de style) et tuile d'une compétence.
$blason = static fn (int $id, string $classe = ''): string => '<span class="g-blason' . ($classe !== '' ? ' ' . $classe : '') . '" aria-hidden="true"><img src="../../img/competences/'
    . $e(GuildeC::image(null, $id)) . $e('?v=' . (int) @filemtime(__DIR__ . '/../../img/competences/' . GuildeC::image(null, $id))) . '" alt="" width="96" height="96" loading="lazy"></span>';
$tuile = static fn (?string $visuel, int $numero): string => '<span class="g-tuile" aria-hidden="true"><img src="../../img/competences/'
    . $e(GuildeC::image($visuel, $numero)) . $e('?v=' . (int) @filemtime(__DIR__ . '/../../img/competences/' . GuildeC::image($visuel, $numero))) . '" alt="" width="40" height="40" loading="lazy"></span>';
// « Clôture dans 3 jours », « Clôture demain »…
$cloture = static function (int $jours, string $date) use ($e): string {
    return match (true) {
        $jours <= 0 => 'Clôture aujourd’hui à 23:59',
        $jours === 1 => 'Clôture demain à 23:59',
        default => 'Clôture dans ' . $jours . ' jours <span class="g-discret">· le ' . $e(GuildeC::dateFr($date)) . '</span>',
    };
};

// Sous-barre commune à toutes les vues (sous la barre du site) : liens à gauche, « Ma guilde » à droite.
$nav = static function (string $route) use ($e, $maGuilde, $aVoter, $monNom, $metiersActifs, $blason): void {
    $courant = static fn (string $r): string => $r === $route ? ' aria-current="page"' : '';
    ?>
    <nav class="g-sousbarre" aria-label="Navigation des guildes">
      <div class="g-sousbarre-liens">
        <a class="g-lien" href="#guildes" data-route="guildes"<?= $courant('guildes') ?>>Toutes les guildes</a>
        <a class="g-lien" href="#quetes" data-route="quetes"<?= $courant('quetes') ?>>Quêtes</a>
        <?php if ($metiersActifs && !$maGuilde): ?><a class="g-lien" href="#recommandations" data-route="recommandations"<?= $courant('recommandations') ?>>Pour toi</a><?php endif; ?>
        <a class="g-lien" href="guildes-decouvrir.php">Découvrir</a>
      </div>
      <?php if ($maGuilde): $r = 'g' . (int) $maGuilde['id_guilde']; ?>
        <a class="g-mapuce" href="#<?= $r ?>" data-route="<?= $r ?>"<?= $courant($r) ?> title="<?= $e($monNom) ?> · membre de <?= $e($maGuilde['nom']) ?>">
          <span class="g-mapuce-libelle">Ma guilde</span><?= $blason((int) $maGuilde['id_guilde'], 'xs') ?><span class="g-mapuce-nom"><?= $e($maGuilde['nom']) ?></span><?php if ($aVoter > 0): ?><span class="g-compte g-compte--or" aria-label="<?= $aVoter ?> à voter"><?= $aVoter ?></span><?php endif; ?>
        </a>
      <?php else: ?>
        <a class="g-mapuce g-mapuce--creer" href="#creer-guilde" data-route="creer-guilde"<?= $courant('creer-guilde') ?> title="<?= $e($monNom) ?> · sans guilde">+ Créer une guilde</a>
      <?php endif; ?>
    </nav>
    <?php
};

// Onglets de « Ma guilde » (métiers), soulignés et collants sous la sous-barre.
$onglets = static function (string $route) use ($e, $maGuilde, $monRole, $jeSuisOfficier, $enVoteMaGuilde, $attente): void {
    if ($monRole === null) {
        return;
    }
    $id = (int) $maGuilde['id_guilde'];
    $liste = ['g' . $id => ['Quêtes', $enVoteMaGuilde], 'niveau' => ['Niveau', 0], 'classement' => ['Classement', 0], 'evenements' => ['Événements', 0], 'membres' => ['Membres', 0]];
    if ($jeSuisOfficier) {
        $liste += ['candidatures' => ['Candidatures', count($attente ?? [])], 'reglages' => ['Réglages', 0]];
    }
    echo '<div class="g-onglets"><div class="g-onglets-defile" role="tablist" aria-label="Ma guilde">';
    foreach ($liste as $r => [$l, $n]) {
        echo '<a role="tab" href="#' . $r . '" aria-selected="' . ($r === $route ? 'true' : 'false') . '">' . $e($l)
            . ($n > 0 ? ' <span class="g-compte" aria-label="' . $n . ($r === 'candidatures' ? ' en attente' : ' en vote') . '">' . $n . '</span>' : '') . '</a>';
    }
    echo '</div></div>';
};

// En-tête de page simple (listes et formulaires) : surtitre, titre, phrase, action.
$entetePage = static function (string $surtitre, string $titre, string $texte, string $action = '') use ($e): void { ?>
      <header class="g-entete g-entete--page">
        <div class="g-entete-ident"><div class="g-entete-texte">
          <p class="g-surtitre"><?= $e($surtitre) ?></p><h1><?= $e($titre) ?></h1><?php if ($texte !== ''): ?><p class="g-entete-phrase"><?= $texte ?></p><?php endif; ?>
        </div></div>
        <?php if ($action !== ''): ?><div class="g-entete-action"><?= $action ?></div><?php endif; ?>
      </header>
<?php };

// Message d'erreur sous un champ
$erreurChamp = static function (array $erreurs, string $champ) use ($e): void {
    if (isset($erreurs[$champ])) {
        echo '<span class="field-error" id="err-' . $e($champ) . '">' . $e($erreurs[$champ]) . '</span>';
    }
};
$boutonRejoindre = static function (array $g, string $classe) use ($e, $csrfToken, $capacites, $surCandidature): void {
    if ((int) $g['nb_membres'] >= $capacites[(int) $g['id_guilde']]) {
        echo '<span class="g-badge g-badge--or">Complète</span>';
        return;
    }
    if ($surCandidature[(int) $g['id_guilde']]) {
        echo '<a class="' . $e($classe) . '" href="#postuler-' . (int) $g['id_guilde'] . '">Postuler</a>';
        return;
    } ?>
    <form method="post" action="guildes.php#g<?= (int) $g['id_guilde'] ?>" class="inline-form">
      <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
      <input type="hidden" name="form" value="rejoindre">
      <input type="hidden" name="id_guilde" value="<?= (int) $g['id_guilde'] ?>">
      <button class="<?= $e($classe) ?>" type="submit">Rejoindre</button>
    </form>
    <?php
};
$invalide = static fn (array $erreurs, string $champ): string =>
    isset($erreurs[$champ]) ? ' aria-invalid="true" aria-describedby="err-' . $champ . '"' : '';
?>
<!DOCTYPE html>
<html lang="fr" data-yq-page="guildes"<?= $levelUp !== null ? ' data-level-up="' . (int) $levelUp . '"' : '' ?>>
<head>
<meta name="csrf-token" content="<?= $e($csrfToken) ?>">
  <?php
    $pageTitle = 'Guildes · Yalla Quest';
    $currentPage = 'guildes';
    require_once __DIR__ . '/../includes/head.php';
  ?>
</head>
<body>
<?php require __DIR__ . '/../includes/spinner.php'; ?>
<?php include_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="app">
  <main class="canvas" id="canvas" tabindex="-1">
    <?php if ($messageOk): ?>
      <div class="g-toast g-toast--ok" role="status"><p><?= $e($messageOk) ?></p><button type="button" class="g-toast-fermer" data-g-fermer aria-label="Fermer le message">✕</button></div>
    <?php endif; ?>
    <?php if ($messageErreur): ?>
      <div class="g-toast g-toast--erreur" role="alert"><p><?= $e($messageErreur) ?></p><button type="button" class="g-toast-fermer" data-g-fermer aria-label="Fermer le message">✕</button></div>
    <?php endif; ?>

    <!-- ===================== Toutes les guildes ===================== -->
    <section class="yq-view<?= $vueParDefaut === 'guildes' ? ' yq-default' : '' ?>" id="guildes">
      <?php $nav('guildes'); ?>
      <?php $entetePage($kicker . ' · guildes', 'Guildes',
          'Une seule guilde par membre, ' . GuildeC::MEMBRES_MAX . ' membres' . ($metiersActifs ? ' au départ' : ' au plus') . '. '
          . ($maGuilde ? 'Tu es membre de <a class="g-lien-texte" href="#g' . (int) $maGuilde['id_guilde'] . '">' . $e($maGuilde['nom']) . '</a>.'
              . ($aVoter > 0 ? ' <strong>' . $aVoter . ' vote' . ($aVoter > 1 ? 's t’attendent' : ' t’attend') . '.</strong>' : '')
            : 'Rejoins-en une ou crée la tienne.'),
          $maGuilde ? '<a class="btn primary" href="#proposer">Proposer une quête</a>' : '<a class="btn primary" href="#creer-guilde">Créer une guilde</a>'); ?>
      <?php if (empty($guildes)): ?>
        <div class="g-vide"><p>Aucune guilde pour l’instant.</p><a class="btn primary" href="#creer-guilde">Créer la première</a></div>
      <?php else: ?>
      <h2 class="sr">Liste des guildes</h2>
      <div class="g-cartes">
        <?php foreach ($guildes as $g): $id = (int) $g['id_guilde']; $estMienne = $id === $idMaGuilde;
            $nb = (int) $g['nb_membres']; $cap = (int) $capacites[$id]; $complete = $nb >= $cap; ?>
        <article class="g-gcarte<?= $estMienne ? ' g-gcarte--mienne' : '' ?>" aria-labelledby="nom-g<?= $id ?>">
          <div class="g-gcarte-tete">
            <?= $blason($id) ?>
            <div class="g-gcarte-titre">
              <h3 id="nom-g<?= $id ?>"><a class="g-lien-carte" href="#g<?= $id ?>"><?= $e($g['nom']) ?></a></h3>
              <?php if ($complete): ?><span class="g-badge g-badge--or">Complète</span>
              <?php elseif ($surCandidature[$id]): ?><span class="g-badge">Sur candidature</span>
              <?php else: ?><span class="g-badge g-badge--sauge">Ouverte</span><?php endif; ?>
            </div>
          </div>
          <p class="g-gcarte-desc"><?= (string) $g['description'] !== '' ? $e($g['description']) : '<span class="g-discret">Pas encore de description.</span>' ?></p>
          <div class="g-capacite"><span><b><?= $nb ?> / <?= $cap ?></b> membres</span><span class="g-barre"><i data-w="<?= min(100, $nb * 100 / max(1, $cap)) ?>" style="width:<?= min(100, $nb * 100 / max(1, $cap)) ?>%"></i></span></div>
          <p class="g-gcarte-meta">Fondée par <?= (int) $g['id_utilisateur_createur'] === $idUser ? 'toi' : $e($g['createur']) ?> · <?= $e(GuildeC::dateFr($g['date_creation'])) ?><?php if ((int) $g['nb_en_vote'] > 0): ?> · <span class="g-accent"><?= (int) $g['nb_en_vote'] ?> en vote</span><?php endif; ?></p>
          <div class="g-gcarte-actions">
            <?php if ($estMienne): ?><a class="btn primary" href="#g<?= $id ?>">Ta guilde</a>
            <?php else: ?><a class="btn" href="#g<?= $id ?>">Voir</a><?php if (!$maGuilde && !$complete) { $boutonRejoindre($g, 'btn primary'); } ?><?php endif; ?>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>

    <!-- ===================== Une section par guilde ===================== -->
    <?php foreach ($guildes as $g):
        $id = (int) $g['id_guilde'];
        $estMienne = $id === $idMaGuilde;
        $props = $propsParGuilde[$id] ?? [];
        $membres = $membresParGuilde[$id] ?? [];
        $nbMembres = count($membres);
        $enVote = array_values(array_filter($props, static fn ($p) => $p['statut'] === 'en_vote'));
        $adoptees = array_values(array_filter($props, static fn ($p) => $p['statut'] === 'adoptee'));
        $wCap = min(100, $nbMembres * 100 / max(1, $capacites[$id]));
    ?>
    <section class="yq-view<?= $vueParDefaut === 'g' . $id ? ' yq-default' : '' ?>" id="g<?= $id ?>">
      <?php $nav('g' . $id); ?>
      <header class="g-entete g-entete--guilde">
        <div class="g-entete-ident">
          <?= $blason($id, 'lg') ?>
          <div class="g-entete-texte">
            <p class="g-surtitre"><?= $e($kicker) ?> · guilde</p>
            <h1><?= $e($g['nom']) ?></h1>
            <?php $desc = (string) $g['description']; if ($desc !== ''): ?>
              <?php if (mb_strlen($desc) > 90): ?>
              <details class="g-desc"><summary><span class="g-desc-court"><?= $e($desc) ?></span><span class="g-desc-plus">Lire plus</span></summary><p><?= $e($desc) ?></p></details>
              <?php else: ?><p class="g-entete-phrase"><?= $e($desc) ?></p><?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
        <div class="g-entete-action">
          <?php if ($estMienne): ?>
            <a class="btn primary" href="#proposer">Proposer une quête</a>
          <?php elseif ($maGuilde): ?>
            <span class="g-badge">Tu es membre de <?= $e($maGuilde['nom']) ?></span>
          <?php else: $boutonRejoindre($g, 'btn primary'); endif; ?>
        </div>
        <dl class="g-stats">
          <div><dt>Membres</dt><dd><?= $nbMembres ?> / <?= $capacites[$id] ?><span class="g-barre g-barre--mini"><i data-w="<?= $wCap ?>" style="width:<?= $wCap ?>%"></i></span></dd></div>
          <?php if ($estMienne && $niveauMaGuilde !== null): ?><div><dt>Niveau</dt><dd class="g-or"><?= $niveauMaGuilde ?></dd></div><?php endif; ?>
          <div><dt>En vote</dt><dd><?= count($enVote) ?></dd></div>
          <div><dt>Adoptées</dt><dd class="g-sauge"><?= count($adoptees) ?></dd></div>
          <?php if (isset($rangs[$id])): ?><div><dt>Rang</dt><dd class="g-or">#<?= $rangs[$id] ?></dd></div><?php endif; ?>
        </dl>
        <p class="g-entete-note"><?php if ($estMienne && $aVoter > 0): ?><strong><?= $aVoter ?> proposition<?= $aVoter > 1 ? 's attendent' : ' attend' ?> ton vote.</strong><?php elseif (!$estMienne): ?>Seuls les membres de <?= $e($g['nom']) ?> votent ici.<?php endif; ?></p>
      </header>
      <?php if ($estMienne) { $onglets('g' . $id); } ?>
      <div class="g-grille">
        <section class="g-principal" aria-labelledby="h-props--g<?= $id ?>">
          <h2 id="h-props--g<?= $id ?>" class="sr">Propositions de quêtes</h2>
          <?php if (empty($props)): ?>
            <div class="g-vide"><p>Aucune quête proposée pour l’instant.</p><?php if ($estMienne): ?><a class="btn primary" href="#proposer">Proposer la première</a><?php endif; ?></div>
          <?php endif; ?>
          <?php foreach ($props as $p):
              $pid = (int) $p['id_proposition'];
              $total = max($nbMembres, $p['pour'] + $p['contre'], 1);
              $wPour = round($p['pour'] * 100 / $total, 4);
              $wContre = round($p['contre'] * 100 / $total, 4);
              $sansVote = max(0, $nbMembres - $p['pour'] - $p['contre']);
              $joursRestants = (int) (new DateTimeImmutable($aujourdhui))->diff(new DateTimeImmutable($p['date_limite_vote']))->format('%r%a');
              $vote = $mesVotes[$pid] ?? null;
              $votants = $votes[$pid] ?? [];
          ?>
          <article class="g-prop g-prop--carte" aria-labelledby="t-p<?= $pid ?>">
            <img class="g-prop-art" src="../../img/competences/<?= $e(GuildeC::image($p['visuel'], (int) $p['id_quete'])) ?>?v=<?= (int) @filemtime(__DIR__ . '/../../img/competences/' . GuildeC::image($p['visuel'], (int) $p['id_quete'])) ?>" alt="" loading="lazy">
            <div class="g-prop-corps">
            <div class="g-prop-tete">
              <p class="g-meta"><?= $e($p['competence'] ?? 'Compétence') ?> · <?= $e($p['categorie'] ?? 'Catégorie') ?> · <?= $e($p['difficulte']) ?> · <b class="g-xp"><?= (int) $p['xp'] ?> XP</b></p>
              <span class="g-statut g-statut--<?= $e($p['statut']) ?>"><?= $e($libelleStatut[$p['statut']]) ?></span>
            </div>
            <h3 id="t-p<?= $pid ?>"><?= $e($p['titre']) ?></h3>
            <div class="votebar" role="img" aria-label="<?= $p['pour'] ?> pour, <?= $p['contre'] ?> contre, <?= $sansVote ?> sans vote">
              <i class="pour" data-w="<?= $wPour ?>" style="width:<?= $wPour ?>%"></i><i class="contre" data-w="<?= $wContre ?>" style="width:<?= $wContre ?>%"></i></div>
            <p class="votelegend"><span><b class="k pour"></b><?= $p['pour'] ?> pour</span><span><b class="k contre"></b><?= $p['contre'] ?> contre</span><span><b class="k none"></b><?= $sansVote ?> <?= $sansVote > 1 ? 'n’ont' : 'n’a' ?> pas voté</span></p>
            <div class="g-prop-pied">
              <?php if ($p['statut'] === 'en_vote'): ?>
                <p class="g-cloture<?= $joursRestants <= 1 ? ' g-cloture--proche' : '' ?>"><?= $cloture($joursRestants, $p['date_limite_vote']) ?><?= !$estMienne && !$maGuilde ? ' <span class="g-discret">· rejoins la guilde pour voter</span>' : '' ?></p>
                <?php if ($estMienne): ?>
                <form class="choice g-segment" role="group" aria-label="Ton vote sur « <?= $e($p['titre']) ?> »" method="post" action="guildes.php#g<?= $id ?>">
                  <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                  <input type="hidden" name="form" value="vote">
                  <input type="hidden" name="id_proposition" value="<?= $pid ?>">
                  <?php foreach (['pour' => 'Pour', 'contre' => 'Contre'] as $valeur => $libelle): ?>
                    <button type="submit" name="reponse" value="<?= $valeur ?>" data-vote="p<?= $pid ?>" data-answer="<?= $valeur ?>" aria-pressed="<?= $vote && $vote['reponse_vote'] === $valeur ? 'true' : 'false' ?>"><?= $libelle ?></button>
                  <?php endforeach; ?>
                </form>
                <?php if ($vote): ?><p class="mine">Tu as voté <?= $e($vote['reponse_vote']) ?> le <?= $e(GuildeC::dateFr($vote['date_vote'])) ?> · modifiable jusqu’à la clôture</p><?php endif; ?>
                <?php endif; ?>
              <?php else: ?>
                <p class="g-cloture">Vote clos le <?= $e(GuildeC::dateFr($p['date_limite_vote'])) ?></p>
              <?php endif; ?>
            </div>
            <?php if (empty($votants)): ?>
              <p class="mine">Proposée le <?= $e(GuildeC::dateFr($p['date_proposition'])) ?> · aucun vote pour l’instant</p>
            <?php else: ?>
            <details class="voters">
              <summary>Proposée le <?= $e(GuildeC::dateFr($p['date_proposition'])) ?> · voir <?= count($votants) ?> vote<?= count($votants) > 1 ? 's' : '' ?></summary>
              <ul><?php foreach ($votants as $v): $estMoi = (int) $v['id_utilisateur'] === $idUser; ?><li><span class="avatar sm" aria-hidden="true"><?= $e(GuildeC::initiales($v['nom_affiche'])) ?></span><span class="nm"><?= $estMoi ? 'toi' : $e($v['nom_affiche']) ?></span><span class="ans ans--<?= $e($v['reponse_vote']) ?>"><?= $e($v['reponse_vote']) ?></span><span class="g-discret"><?= $e(GuildeC::dateFr($v['date_vote'])) ?></span></li><?php endforeach; ?></ul>
            </details>
            <?php endif; ?>
            </div>
          </article>
          <?php endforeach; ?>
        </section>
        <aside class="g-cote">
          <section class="g-panneau" aria-labelledby="h-mem--g<?= $id ?>"><h2 id="h-mem--g<?= $id ?>" class="g-panneau-titre">Membres</h2>
            <div class="g-capacite"><span><b><?= $nbMembres ?> / <?= $capacites[$id] ?></b> membres · fondée le <?= $e(GuildeC::dateFr($g['date_creation'])) ?></span><span class="g-barre"><i data-w="<?= $wCap ?>" style="width:<?= $wCap ?>%"></i></span></div>
            <ul class="g-liste">
              <?php foreach ($membres as $m): $uid = (int) $m['id_utilisateur']; $estMoi = $uid === $idUser; $fondateur = $uid === (int) $g['id_utilisateur_createur']; $role = $estMienne ? ($rolesMaGuilde[$uid] ?? null) : null; ?>
              <li class="g-ligne<?= $estMoi ? ' me' : '' ?>"><span class="avatar sm" aria-hidden="true"><?= $e(GuildeC::initiales($m['nom_affiche'])) ?></span>
                <span class="who"><strong><?= $e($m['nom_affiche']) ?><?= $estMoi ? ' (toi)' : '' ?></strong><span>depuis le <?= $e(GuildeC::dateFr($m['date_adhesion'])) ?></span></span>
                <?php if ($fondateur): ?><span class="g-badge g-badge--or">Fondateur</span><?php elseif ($role === 'chef'): ?><span class="g-badge g-badge--or">Chef</span><?php elseif ($role === 'officier'): ?><span class="g-badge g-badge--lilas">Officier</span><?php endif; ?>
              </li>
              <?php endforeach; ?>
            </ul>
          </section>
          <section class="g-panneau" aria-labelledby="h-adopt--g<?= $id ?>"><h2 id="h-adopt--g<?= $id ?>" class="g-panneau-titre">Quêtes adoptées <span class="g-compte"><?= count($adoptees) ?></span></h2>
            <?php if (empty($adoptees)): ?><p class="g-discret">Aucune quête adoptée pour l’instant.</p><?php else: ?>
            <ul class="g-liste">
              <?php foreach ($adoptees as $p): ?>
              <li class="g-ligne"><?= $tuile($p['visuel'], (int) $p['id_quete']) ?><span class="who"><strong><?= $e($p['titre']) ?></strong><span><?= $e($p['competence'] ?? '') ?> · adoptée le <?= $e(GuildeC::dateFr($p['date_limite_vote'])) ?></span></span><b class="g-xp"><?= (int) $p['xp'] ?> XP</b></li>
              <?php endforeach; ?>
            </ul>
            <?php endif; ?>
          </section>
        </aside>
      </div>
    </section>
    <?php endforeach; ?>

    <?php if ($metiersActifs) { require __DIR__ . '/../includes/guildeMetiers/affichage.php'; } ?>

    <!-- ===================== Quêtes proposées (catalogue, lecture seule) ===================== -->
    <section class="yq-view" id="quetes">
      <?php $nav('quetes'); ?>
      <?php $entetePage($kicker . ' · catalogue', 'Quêtes',
          '<strong>' . count($propositions) . ' quête' . (count($propositions) > 1 ? 's' : '') . ' proposée' . (count($propositions) > 1 ? 's' : '') . '.</strong> Chaque quête crédite une compétence principale ; elle rejoint une guilde quand ses membres l’adoptent par vote.',
          $maGuilde ? '<a class="btn primary" href="#proposer">Proposer une quête</a>' : ''); ?>
      <?php if (empty($propositions)): ?>
        <div class="g-vide"><p>Aucune quête proposée pour l’instant.</p><?php if ($maGuilde): ?><a class="btn primary" href="#proposer">Proposer une quête</a><?php endif; ?></div>
      <?php else: ?>
      <h2 class="sr">Toutes les propositions</h2>
      <div class="g-cartes g-cartes--quetes">
        <?php foreach ($propositions as $p): ?>
        <article class="g-prop g-prop--compacte">
          <div class="g-prop-tete">
            <?= $tuile($p['visuel'], (int) $p['id_quete']) ?>
            <p class="g-meta"><?= $e($p['competence'] ?? '') ?> · <?= $e($p['categorie'] ?? '') ?> · <?= $e($p['difficulte']) ?> · <b class="g-xp"><?= (int) $p['xp'] ?> XP</b></p>
            <span class="g-statut g-statut--<?= $e($p['statut']) ?>"><?= $e($libelleStatut[$p['statut']]) ?></span>
          </div>
          <h3><?= $e($p['titre']) ?></h3>
          <p class="g-gcarte-meta">Proposée le <?= $e(GuildeC::dateFr($p['date_proposition'])) ?> · <a class="g-lien-texte" href="#g<?= (int) $p['id_guilde'] ?>"><?= $e($p['guilde']) ?></a></p>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>

    <!-- ===================== Formulaire : créer une guilde ===================== -->
    <section class="yq-view<?= $vueParDefaut === 'creer-guilde' ? ' yq-default' : '' ?>" id="creer-guilde">
      <?php $nav('creer-guilde'); ?>
      <div class="g-colonne">
      <?php $entetePage($kicker . ' · nouvelle guilde', 'Créer une guilde', 'Tu en seras le fondateur et le premier membre.'); ?>
      <?php if ($maGuilde && $vueFormulaire !== 'creer-guilde'): ?>
        <div class="g-vide"><p>Tu es déjà membre de <strong><?= $e($maGuilde['nom']) ?></strong> : un membre ne peut appartenir qu’à une seule guilde.</p><a class="btn" href="#g<?= (int) $maGuilde['id_guilde'] ?>">Ouvrir ma guilde</a></div>
      <?php else: ?>
      <form class="gform g-formulaire" method="post" action="guildes.php#creer-guilde">
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="form" value="guilde">
        <?php if (isset($erreursGuilde['general'])): ?><p class="alert" role="alert"><?= $e($erreursGuilde['general']) ?></p><?php endif; ?>
        <div class="field">
          <label for="guilde-nom">Nom de la guilde <span class="req">*</span></label>
          <input class="input" type="text" id="guilde-nom" name="nom" value="<?= $e($oldGuilde['nom']) ?>" placeholder="Ex : Les Lanternes" required minlength="3" maxlength="100" autocomplete="off"<?= $invalide($erreursGuilde, 'nom') ?>>
          <span class="hint">3 à 100 caractères : lettres, chiffres, espaces, apostrophes et tirets. Doit être unique.</span>
          <?php $erreurChamp($erreursGuilde, 'nom'); ?>
        </div>
        <div class="field">
          <label for="guilde-description">Description</label>
          <textarea class="input" id="guilde-description" name="description" rows="3" maxlength="300" placeholder="Ex : Marcher, s'étirer et cuisiner ensemble après les cours."<?= $invalide($erreursGuilde, 'description') ?>><?= $e($oldGuilde['description']) ?></textarea>
          <span class="hint">Facultative, 300 caractères au plus.</span>
          <?php $erreurChamp($erreursGuilde, 'description'); ?>
        </div>
        <div class="gform-actions">
          <button class="btn primary" type="submit">Créer la guilde</button>
          <a class="btn" href="#guildes">Annuler</a>
        </div>
      </form>
      <?php endif; ?>
      </div>
    </section>

    <!-- ===================== Formulaire : proposer une quête ===================== -->
    <section class="yq-view<?= $vueParDefaut === 'proposer' ? ' yq-default' : '' ?>" id="proposer">
      <?php $nav('proposer'); ?>
      <div class="g-colonne">
      <?php $entetePage($kicker . ' · nouvelle proposition', 'Proposer une quête',
          $maGuilde ? 'La quête sera soumise au vote des membres de <strong>' . $e($maGuilde['nom']) . '</strong>.' : 'Seuls les membres d’une guilde peuvent proposer une quête.'); ?>
      <?php if (!$maGuilde): ?>
        <div class="g-vide"><p>Tu n’as pas encore de guilde.</p><a class="btn primary" href="#creer-guilde">Créer une guilde</a></div>
      <?php elseif (empty($competences) || empty($categories)): ?>
        <div class="g-vide"><p>Aucune compétence ou catégorie n’est encore enregistrée : importez yalla_quest.sql pour les ajouter.</p></div>
      <?php else: ?>
      <form class="gform g-formulaire" method="post" action="guildes.php#proposer">
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="form" value="proposition">
        <?php if (isset($erreursQuete['general'])): ?><p class="alert" role="alert"><?= $e($erreursQuete['general']) ?></p><?php endif; ?>
        <div class="field">
          <label for="quete-titre">Titre de la quête <span class="req">*</span></label>
          <input class="input" type="text" id="quete-titre" name="titre" value="<?= $e($oldQuete['titre']) ?>" placeholder="Ex : Marcher 30 minutes dans la médina" required minlength="3" maxlength="150" autocomplete="off"<?= $invalide($erreursQuete, 'titre') ?>>
          <?php $erreurChamp($erreursQuete, 'titre'); ?>
        </div>
        <div class="field">
          <label for="quete-competence">Compétence <span class="req">*</span></label>
          <select class="input" id="quete-competence" name="id_competence" required<?= $invalide($erreursQuete, 'id_competence') ?>>
            <option value="">Choisir…</option>
            <?php foreach ($competences as $c): ?>
              <option value="<?= (int) $c['id_competence'] ?>"<?= (string) $c['id_competence'] === $oldQuete['id_competence'] ? ' selected' : '' ?>><?= $e($c['nom']) ?></option>
            <?php endforeach; ?>
          </select>
          <?php $erreurChamp($erreursQuete, 'id_competence'); ?>
        </div>
        <div class="field">
          <label for="quete-categorie">Catégorie <span class="req">*</span></label>
          <select class="input" id="quete-categorie" name="id_categorie" required<?= $invalide($erreursQuete, 'id_categorie') ?>>
            <option value="">Choisir…</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int) $c['id_categorie'] ?>"<?= (string) $c['id_categorie'] === $oldQuete['id_categorie'] ? ' selected' : '' ?>><?= $e($c['nom']) ?></option>
            <?php endforeach; ?>
          </select>
          <?php $erreurChamp($erreursQuete, 'id_categorie'); ?>
        </div>
        <div class="field">
          <label for="quete-difficulte">Difficulté <span class="req">*</span></label>
          <select class="input" id="quete-difficulte" name="difficulte" required<?= $invalide($erreursQuete, 'difficulte') ?>>
            <option value="">Choisir…</option>
            <?php foreach (GuildeC::DIFFICULTES as $d): ?>
              <option value="<?= $e($d) ?>"<?= $d === $oldQuete['difficulte'] ? ' selected' : '' ?>><?= $e($d) ?></option>
            <?php endforeach; ?>
          </select>
          <?php $erreurChamp($erreursQuete, 'difficulte'); ?>
        </div>
        <div class="field">
          <label for="quete-xp">XP gagnés <span class="req">*</span></label>
          <input class="input" type="number" id="quete-xp" name="xp" value="<?= $e($oldQuete['xp']) ?>" min="<?= GuildeC::XP_MIN ?>" max="<?= GuildeC::XP_MAX ?>" step="1" required<?= $invalide($erreursQuete, 'xp') ?>>
          <span class="hint">Entre <?= GuildeC::XP_MIN ?> et <?= GuildeC::XP_MAX ?>.</span>
          <?php $erreurChamp($erreursQuete, 'xp'); ?>
        </div>
        <div class="field">
          <label for="quete-date">Fin du vote <span class="req">*</span></label>
          <input class="input" type="date" id="quete-date" name="date_limite_vote" value="<?= $e($oldQuete['date_limite_vote']) ?>" min="<?= $e($dateMin) ?>" max="<?= $e($dateMax) ?>" required<?= $invalide($erreursQuete, 'date_limite_vote') ?>>
          <span class="hint">Les membres votent jusqu’à ce jour inclus (de demain à <?= GuildeC::VOTE_JOURS_MAX ?> jours au plus).</span>
          <?php $erreurChamp($erreursQuete, 'date_limite_vote'); ?>
        </div>
        <div class="gform-actions">
          <button class="btn primary" type="submit">Proposer la quête</button>
          <a class="btn" href="#g<?= (int) $maGuilde['id_guilde'] ?>">Annuler</a>
        </div>
      </form>
      <?php endif; ?>
      </div>
    </section>
  </main>
</div>
<script nonce="<?= $e($cspNonce ?? '') ?>">/* messages : bouton « Fermer » */
document.querySelectorAll('[data-g-fermer]').forEach(function (b) { b.addEventListener('click', function () { b.closest('.g-toast').remove(); }); });</script>
<?php if ($metiersActifs): $n = $e($cspNonce ?? ''); require __DIR__ . '/../includes/guildeMetiers/chatbotVue.php'; ?>
<!-- Métiers : Chart.js et FullCalendar (versions fixées, empreintes vérifiées par le navigateur) -->
<script nonce="<?= $n ?>" src="../../js/guildeMetiers/niveauXp.js"></script>
<script nonce="<?= $n ?>" src="../../js/guildeMetiers/chatbot.js"></script>
<?php if ($maGuilde): ?>
<script nonce="<?= $n ?>" src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.js" integrity="sha384-G436+Z2nlA8+PNoeRvWdxKbvOf8E/y+lYxqht2iBwNHTQDV5CJr3+AGVj8fGZi5t" crossorigin="anonymous"></script>
<script nonce="<?= $n ?>" src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js" integrity="sha384-B1OFx8Gy9GjPu8UbUyXbGQpzll9ubAUQ9agInFJ8NnD7nYG1u/CLR+Sqr5yifl4q" crossorigin="anonymous"></script>
<script nonce="<?= $n ?>" src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.15/locales/fr.global.min.js" integrity="sha384-JAvKXRZVkNs+jHQB9thGYPx3J0NTR+B8/bjh00vSzKTuOs7TZUN3ioWKYalj2Yhb" crossorigin="anonymous"></script>
<script nonce="<?= $n ?>" src="../../js/guildeMetiers/classement.js"></script>
<script nonce="<?= $n ?>" src="../../js/guildeMetiers/evenements.js"></script>
<?php endif; endif; ?>
<?php include_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
