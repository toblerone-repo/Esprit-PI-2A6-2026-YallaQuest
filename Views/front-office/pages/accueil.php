<?php
// Accueil public du site (index.php). Vue seulement : les chiffres viennent de AccueilC.
// Accès direct au fichier : on repasse par le routeur.
if (!defined('YQ_ROUTEUR')) {
    header('Location: ../../../index.php');
    exit();
}

require_once __DIR__ . '/../../../Controllers/AuthController.php';
require_once __DIR__ . '/../../../Controllers/accueilC.php';

$csrfToken = AuthController::getCsrfToken();
$currentPage = 'accueil';
$pageTitle = 'YallaQuest · Chaque habitude est une quête';

$connecte = AuthController::isAuthenticated();
$admin = in_array($_SESSION['role'] ?? '', ['admin', 'super_admin'], true);   // Houssem : super-admin aussi
$lienEspace = '../../../index.php?action=' . ($admin ? 'home' : 'dashboard');
$lienCommencer = $connecte ? 'quetes-programmation.php' : 'join_now.php';

$accueilC = new AccueilC();
$totem = $accueilC->dernierTotem();
$niveaux = $accueilC->niveaux($totem);
$duree = $accueilC->dureeQuete();

$e = static fn ($texte): string => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
// Images de l'accueil : ?v= change quand le fichier change, le navigateur ne garde pas l'ancienne version.
$img = static fn (string $fichier): string => '../../img/landing/' . $fichier . '?v=' . (int) @filemtime(__DIR__ . '/../../img/landing/' . $fichier);

$modules = [
    ['Quêtes', 'Choisis ton défi', 'quetes-programmation.php', 'module-quetes.webp',
        'Pioche dans le catalogue, programme tes quêtes du jour ou laisse la quête surprise décider pour toi.'],
    ['Journal', 'Garde la trace', 'journal.php', 'module-journal.webp',
        'Termine tes activités une par une, note ton ressenti et lis ton bilan de la semaine dans le Smart Journal IA.'],
    ['Compétences & totems', 'Éveille ton totem', 'competences.php', 'module-competences.webp',
        'Fais grandir force, endurance, mobilité, focus et nutrition. Le Bélier, totem de force, t’attend à 300 XP.'],
    ['Guildes', 'Avance en équipe', 'guildes-decouvrir.php', 'module-guildes.webp',
        'Propose des quêtes à ta guilde, vote pour les prochaines et pose tes questions à son chatbot.'],
    ['Objectifs', 'Vise plus loin', 'front-objectifs.php', 'module-objectifs.webp',
        'Découpe un grand but en étapes et laisse l’assistant te proposer un plan de départ.'],
    ['Communauté', 'Partage l’élan', 'communaute.php', 'module-communaute.webp',
        'Publie tes conseils et aime ceux des autres, pendant que YallaBot aide à la modération.'],
];

// Lignes du tableau : [libellé, précision, fonction qui donne la valeur d'un niveau].
$lignes = [
    ['Idéal pour', '', static fn (array $n): string => ['Facile' => 'Installer une habitude', 'Moyenne' => 'Garder le rythme', 'Difficile' => 'Te dépasser'][$n['nom']]],
    ['XP par quête', 'Selon la quête choisie', static fn (array $n): string => $n['xp_min'] . ' à ' . $n['xp_max'] . ' XP'],
    ['XP en moyenne', '', static fn (array $n): string => $n['xp_moyen'] . ' XP'],
    ['Quêtes au catalogue', '', static fn (array $n): string => (string) $n['quetes']],
    ['Compétence phare', 'La plus représentée à ce niveau', static fn (array $n): string => $n['competence']],
    ['Activités par quête', 'En moyenne', static fn (array $n): string => (string) $n['activites']],
    ['Durée', 'Prolongeable d’un jour', static fn (array $n): string => $duree . ' jours'],
];
if ($totem) {
    $lignes[] = ['Récompense', $totem['nom'] . ', totem à ' . $totem['seuil'] . ' XP',
        static fn (array $n): string => 'En ' . $n['quetes_totem'] . ' quêtes environ'];
}
$niveauActif = 0;
foreach ($niveaux as $i => $niveau) {
    if ($niveau['populaire']) {
        $niveauActif = $i;
    }
}

$questions = [
    ['Qu’est-ce qu’une quête ?',
        'Une habitude que tu transformes en défi. Chaque quête a une difficulté, une compétence et une récompense en XP, et se découpe en activités. « Préparer une salade saine », par exemple, devient laver une laitue, puis râper 100 g de carottes.'],
    ['Comment gagner de l’XP ?',
        'Programme une quête, termine ses activités dans ton journal, puis valide-la. Son XP s’ajoute à ton total et à la compétence travaillée : force, endurance, mobilité, focus ou nutrition.'],
    ['Qu’est-ce qu’un totem ?',
        'La récompense d’une compétence. Chaque totem a un seuil d’XP à atteindre. Le Bélier, par exemple, illustre la force avec un seuil de 300 XP.'],
    ['Comment rejoindre une guilde ?',
        'Connecte-toi, ouvre la page Guildes et choisis celle qui te ressemble. Certaines s’ouvrent en un clic, d’autres recrutent sur candidature. Tu peux appartenir à une seule guilde à la fois, ou créer la tienne.'],
    ['Qui peut voir mes publications ?',
        'Tout le monde : la page Communauté se lit même sans compte, et ton pseudo apparaît avec ton conseil. Il faut être connecté pour publier, aimer, commenter ou signaler. Les administrateurs traitent les signalements.'],
];
$ancre = '/' . ltrim(strtok((string) ($_SERVER['REQUEST_URI'] ?? '/'), '#'), '/');
?>
<!DOCTYPE html>
<html lang="fr" data-yq-page="accueil">
<head>
    <base href="Views/front-office/pages/">
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
</head>
<body class="yq-ac">
<a class="yq-ac-evitement" href="<?= $e($ancre) ?>#contenu">Aller au contenu</a>
<?php include_once __DIR__ . '/../includes/navbar.php'; ?>

<main id="contenu" tabindex="-1">

  <!-- ===== Héros ===== -->
  <section class="yq-ac-heros" aria-labelledby="yq-ac-titre">
    <img class="yq-ac-heros-fond" src="<?= $e($img('heros.webp')) ?>" width="2200" height="1238" alt="" fetchpriority="high" data-yq-parallaxe="14">
    <div class="yq-ac-cadre yq-ac-heros-texte">
      <h1 id="yq-ac-titre"><span data-yq-entree>Chaque habitude</span> <span data-yq-entree>est une quête.</span></h1>
      <p class="yq-ac-chapo" data-yq-entree>Transforme une habitude en quête, découpe-la en activités et suis ta progression grâce à l’XP, aux niveaux et aux totems.</p>
      <div class="yq-ac-actions" data-yq-entree>
        <?php if ($connecte): ?>
        <a class="yq-ac-bouton yq-ac-bouton-grand" href="<?= $e($lienEspace) ?>">Mon espace</a>
        <a class="yq-ac-lien" href="quetes-programmation.php">Voir mes quêtes</a>
        <?php else: ?>
        <a class="yq-ac-bouton yq-ac-bouton-grand" href="join_now.php">Rejoindre</a>
        <a class="yq-ac-lien" href="login.php">Se connecter</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="yq-ac-cadre yq-ac-scene-zone" data-yq-scene>
      <div class="yq-ac-fenetre">
        <div class="yq-ac-fenetre-onglets" role="tablist" aria-label="Aperçu de l’application">
          <i aria-hidden="true"></i><i aria-hidden="true"></i><i aria-hidden="true"></i>
          <button type="button" role="tab" id="yq-ac-onglet-0" aria-controls="yq-ac-vue-0" aria-selected="true">Mes quêtes</button>
          <button type="button" role="tab" id="yq-ac-onglet-1" aria-controls="yq-ac-vue-1" aria-selected="false" tabindex="-1">Mes compétences</button>
        </div>
        <div class="yq-ac-fenetre-vues">
          <div id="yq-ac-vue-0" role="tabpanel" aria-labelledby="yq-ac-onglet-0"><img src="<?= $e($img('app-quetes.webp')) ?>" width="1920" height="1074" alt="La page Mes quêtes : cinq cartes de quêtes du jour avec leur compétence, leur difficulté et leur XP."></div>
          <div id="yq-ac-vue-1" role="tabpanel" aria-labelledby="yq-ac-onglet-1" hidden><img src="<?= $e($img('app-competences.webp')) ?>" width="1920" height="1074" loading="lazy" alt="La page Mes compétences : le totem porté et les barres d’XP par compétence."></div>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== Modules ===== -->
  <section class="yq-ac-section yq-ac-modules" aria-labelledby="yq-ac-modules">
    <div class="yq-ac-cadre">
      <h2 id="yq-ac-modules" data-yq-revele>Six façons d’avancer</h2>
      <div class="yq-ac-modules-grille">
        <?php foreach ($modules as $i => [$etiquette, $titre, $lien, $image, $texte]): ?>
        <article class="yq-ac-module" data-yq-revele>
          <p class="yq-ac-etiquette">#<?= $i + 1 ?> · <?= $e($etiquette) ?></p>
          <h3><a href="<?= $e($lien) ?>"><?= $e($titre) ?></a></h3>
          <p class="yq-ac-module-texte"><?= $e($texte) ?></p>
          <div class="yq-ac-module-image"><img src="<?= $e($img($image)) ?>" width="1000" height="960" loading="lazy" alt=""></div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ===== Niveaux de difficulté ===== -->
  <section class="yq-ac-section yq-ac-niveaux" aria-labelledby="yq-ac-niveaux">
    <div class="yq-ac-cadre">
      <?php if ($niveaux): ?>
      <ul class="yq-ac-puces" aria-hidden="true">
        <?php foreach ($niveaux as $niveau): ?><li><?= $e($niveau['nom']) ?></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <h2 id="yq-ac-niveaux" data-yq-revele>Une progression pour chaque rythme</h2>
      <p class="yq-ac-intro">Trois difficultés, une même règle : chaque quête validée rapporte son XP à une compétence. Et tout est gratuit.</p>
      <div class="yq-ac-bandeau"><img src="<?= $e($img('totems.webp')) ?>" width="2000" height="857" loading="lazy" alt="Trois arches : un rat sème une graine sous le soleil (facile), un chat en armure suit un long chemin (moyenne), un bélier escalade une falaise sous l’orage (difficile)."></div>

      <?php if ($niveaux): ?>
      <div class="yq-ac-choix" role="group" aria-label="Difficulté affichée">
        <?php foreach ($niveaux as $i => $niveau): ?>
        <button type="button" data-yq-niveau="<?= $i ?>" aria-pressed="<?= $i === $niveauActif ? 'true' : 'false' ?>"><?= $e($niveau['nom']) ?></button>
        <?php endforeach; ?>
      </div>
      <div class="yq-ac-tableau">
        <table data-niveau="<?= $niveauActif ?>">
          <caption class="yq-ac-masque">Comparaison des niveaux de difficulté des quêtes</caption>
          <thead>
            <tr>
              <td></td>
              <?php foreach ($niveaux as $i => $niveau): ?>
              <th scope="col" data-col="<?= $i ?>"<?= $niveau['populaire'] ? ' class="yq-ac-populaire"' : '' ?>><?= $e($niveau['nom']) ?><?php if ($niveau['populaire']): ?> <span class="yq-ac-badge">Populaire</span><?php endif; ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($lignes as [$libelle, $precision, $valeur]): ?>
            <tr>
              <th scope="row"><?= $e($libelle) ?><?php if ($precision !== ''): ?><small><?= $e($precision) ?></small><?php endif; ?></th>
              <?php foreach ($niveaux as $i => $niveau): ?>
              <td data-col="<?= $i ?>"<?= $niveau['populaire'] ? ' class="yq-ac-populaire"' : '' ?>><?= $e($valeur($niveau)) ?></td>
              <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
            <tr>
              <td></td>
              <?php foreach ($niveaux as $i => $niveau): ?>
              <td data-col="<?= $i ?>"<?= $niveau['populaire'] ? ' class="yq-ac-populaire"' : '' ?>><a class="yq-ac-bouton<?= $niveau['populaire'] ? '' : ' yq-ac-bouton-contour' ?>" href="<?= $e($lienCommencer) ?>" aria-label="Commencer avec une quête de difficulté <?= $e(mb_strtolower($niveau['nom'], 'UTF-8')) ?>">Commencer</a></td>
              <?php endforeach; ?>
            </tr>
          </tbody>
        </table>
      </div>
      <?php else: ?>
      <p class="yq-ac-intro"><a class="yq-ac-bouton" href="<?= $e($lienCommencer) ?>">Commencer</a></p>
      <?php endif; ?>
    </div>
  </section>

  <!-- ===== Espaces ===== -->
  <section class="yq-ac-section yq-ac-espaces" aria-labelledby="yq-ac-espaces">
    <div class="yq-ac-cadre yq-ac-centre">
      <h2 id="yq-ac-espaces" data-yq-revele>YallaQuest partout</h2>
      <p class="yq-ac-intro">Un seul compte pour jouer, gérer et te faire aider.</p>
    </div>
    <div class="yq-ac-cadre yq-ac-espaces-grille">
      <div class="yq-ac-espaces-liste">
        <article data-yq-espace="0" class="est-actif">
          <p class="yq-ac-etiquette">Sur ordinateur et sur mobile</p>
          <p class="yq-ac-badge yq-ac-badge-contour">Recommandé</p>
          <h3>Espace membre</h3>
          <p>Tes quêtes, ton journal, tes totems et ta guilde au même endroit. Tu reprends là où tu t’es arrêté.</p>
          <a class="yq-ac-bouton" href="<?= $e($connecte ? $lienEspace : 'join_now.php') ?>"><?= $connecte ? 'Ouvrir mon espace' : 'Créer mon compte' ?></a>
        </article>
        <article data-yq-espace="1">
          <h3>Back-office admin</h3>
          <p>L’équipe y gère les comptes, les quêtes, les totems, les guildes et les signalements.</p>
          <?php if (!$connecte || $admin): ?>
          <a class="yq-ac-bouton yq-ac-bouton-contour" href="../../../index.php?action=admin">Ouvrir le back-office</a>
          <?php else: ?>
          <p class="yq-ac-note">Réservé aux administrateurs.</p>
          <?php endif; ?>
        </article>
        <article data-yq-espace="2">
          <h3>Assistants IA</h3>
          <p>Un coup de main pour tes objectifs, ton bilan de la semaine et ta guilde. Exemple avec l’assistant d’objectifs :</p>
          <div class="yq-ac-dialogue">
            <p class="yq-ac-bulle yq-ac-bulle-moi"><span class="yq-ac-masque">Toi : </span>Méditer 10 minutes</p>
            <div class="yq-ac-bulle"><span class="yq-ac-masque">Assistant : </span>
              <p>Voici un plan pour démarrer :</p>
              <ol>
                <li>Choisir un endroit calme et programmer un rappel.</li>
                <li>Méditer 10 minutes en portant mon attention sur ma respiration.</li>
                <li>Noter les séances réalisées et faire un bilan après une semaine.</li>
              </ol>
            </div>
          </div>
          <a class="yq-ac-lien" href="front-objectifs.php">Essayer l’assistant</a>
        </article>
      </div>
      <div class="yq-ac-espaces-scene">
        <div class="yq-ac-fenetre">
          <div class="yq-ac-fenetre-onglets" aria-hidden="true"><i></i><i></i><i></i><span data-yq-espace-titre>Espace membre</span></div>
          <div class="yq-ac-fenetre-vues yq-ac-fondu">
            <img class="est-actif" src="<?= $e($img('app-espace.webp')) ?>" width="1920" height="1290" loading="lazy" alt="Le journal d’un membre avec ses quêtes en cours.">
            <img src="<?= $e($img('app-admin.webp')) ?>" width="1920" height="1290" loading="lazy" alt="La gestion des totems dans le back-office.">
            <img src="<?= $e($img('app-assistant.webp')) ?>" width="1920" height="1290" loading="lazy" alt="L’assistant d’objectifs et ses suggestions.">
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== Questions ===== -->
  <section class="yq-ac-section yq-ac-faq" aria-labelledby="yq-ac-faq">
    <p class="yq-ac-faq-filigrane" aria-hidden="true" data-yq-derive>Questions</p>
    <div class="yq-ac-faq-cadre">
      <div class="yq-ac-faq-entete">
        <h2 id="yq-ac-faq" data-yq-revele>Questions</h2>
        <a class="yq-ac-lien" href="https://github.com/toblerone-repo/Esprit-PI-2A6-2026-YallaQuest#readme">Voir la doc</a>
      </div>
      <?php foreach ($questions as $i => [$question, $reponse]): ?>
      <details<?= $i === 0 ? ' open' : '' ?>>
        <summary><h3><?= $e($question) ?></h3><i aria-hidden="true"></i></summary>
        <p><?= $e($reponse) ?></p>
      </details>
      <?php endforeach; ?>
    </div>
  </section>

  <div class="yq-ac-final" aria-hidden="true"><img src="<?= $e($img('pied.webp')) ?>" width="1800" height="1013" loading="lazy" alt="" data-yq-parallaxe="8"></div>
</main>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
<?php require_once __DIR__ . '/../includes/scripts.php'; ?>
</body>
</html>
