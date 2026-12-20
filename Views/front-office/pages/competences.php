<?php
// Darine : compétences et totems du membre. Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'competences';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
// La page affiche la progression du compte connecté : connexion obligatoire.
AuthController::requireAuth();

/* [DARINE · FRONT-OFFICE] Toutes les données viennent de la base :
   - XP total et niveau : table utilisateur
   - XP par compétence : exp_competence (jointure avec competence et totem)
   - totem porté : utilisateur.id_totem, mis à jour selon les seuils atteints */

require_once __DIR__ . '/../../../Controllers/utilisateurC.php';
require_once __DIR__ . '/../../../Controllers/competenceC.php';
require_once __DIR__ . '/../../../Controllers/totemC.php';
require_once __DIR__ . '/../../../Controllers/rituelC.php';

$idUtilisateur = (int) $_SESSION['user_id'];
$utilisateurC = new UtilisateurC();
$competenceC = new CompetenceC();
$totemC = new TotemC();

$utilisateur = $utilisateurC->getUtilisateur($idUtilisateur);
$totemC->actualiserTotemUtilisateur($idUtilisateur);
$monTotem = $totemC->getTotemUtilisateur($idUtilisateur);
$progression = $competenceC->progressionUtilisateur($idUtilisateur);
$scoreEquilibre = CompetenceC::scoreEquilibre($progression, $utilisateur->getTotalXp());
// [DARINE · ÉQUILIBRE] Barres « ta part / objectif » : même échelle pour toutes, arrondie à la dizaine supérieure.
$conseilEquilibre = CompetenceC::competenceAConseiller($progression, $utilisateur->getTotalXp());
$lignesEquilibre = array_map(fn(array $c) => [
    'nom' => $c['nom'],
    'objectif' => (float) ($c['pourcentage'] ?? 0),
    'part' => CompetenceC::partReelle((int) $c['xp_c'], $utilisateur->getTotalXp()),
], $progression);
$echelleEquilibre = max(10, (int) ceil(max([0, ...array_column($lignesEquilibre, 'objectif'), ...array_column($lignesEquilibre, 'part')]) / 10) * 10);

// [DARINE · RITUELS] État de chaque totem : verrouillé, prêt à s'éveiller, éveillé.
$infosRituels = (new RituelC())->rituelsUtilisateur($idUtilisateur);
$etatTotem = fn(array $ligne) => RituelC::etatTotem($ligne['xp_c'], $ligne['seuil'], $infosRituels[(int) $ligne['id_totem']] ?? null);

$messageRituel = $_SESSION['flash_rituel'] ?? null;
unset($_SESSION['flash_rituel']);

// Les totems éveillés servent à l'annonce « Nouveau totem débloqué ! » : une ligne par compétence qui a un totem.
$totems = array_filter($progression, fn(array $ligne) => $ligne['id_totem'] !== null);

// [DARINE · CLASSEMENT] Compétence affichée : celle choisie dans la liste (?classement=ID),
// sinon celle où le membre a le plus d'XP.
$nomsCompetences = array_column($progression, 'nom', 'id_competence');
$choix = $_GET['classement'] ?? '';
if (is_string($choix) && ctype_digit($choix) && isset($nomsCompetences[(int) $choix])) {
    $idClassement = (int) $choix;
} else {
    $meilleure = $progression;
    usort($meilleure, fn($a, $b) => (int) $b['xp_c'] <=> (int) $a['xp_c']);
    $idClassement = $meilleure ? (int) $meilleure[0]['id_competence'] : null;
}
$classement = $idClassement !== null ? $competenceC->classementCompetence($idClassement, $idUtilisateur) : [];

$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

// Le visuel d'un totem est un modèle 3D (.glb) rangé dans Views/models/totems/.
$cheminModele = fn($fichier) => '../../models/totems/' . rawurlencode((string) $fichier);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <?php
    $pageTitle = 'Mes compétences · YallaQuest';
    require_once __DIR__ . '/../includes/head.php';
  ?>
</head>
<body>
<?php include_once __DIR__ . '/../includes/navbar.php'; ?>

<main class="competences-page">

  <section class="competences-hero">
    <p class="competences-sur-titre">Progression · Semaine <?= $e((int) date('W')) ?></p>
    <h1>Mes compétences</h1>
    <p class="competences-intro">Chaque quête terminée rapporte son XP à sa compétence. Atteins le seuil d'une compétence, puis réussis son rituel pour éveiller son totem, et suis les objectifs pour garder un bon équilibre entre tes compétences.</p>
    <?php if ($messageRituel): ?>
      <p class="competences-message competences-message-<?= $messageRituel['type'] === 'succes' ? 'succes' : 'erreur' ?>" role="status"><?= $e($messageRituel['texte']) ?></p>
    <?php endif; ?>
    <p class="competences-total-xp"><strong data-compteur="<?= $e($utilisateur->getTotalXp()) ?>"><?= $e(number_format($utilisateur->getTotalXp(), 0, ',', ' ')) ?> XP</strong> au total · Niveau <?= $e($utilisateur->getNiveauSelonXp()) ?></p>
  </section>

  <section class="competences-bloc">
    <h2>Mon totem</h2>

    <!-- Le membre porte un seul totem : le plus élevé parmi ceux qu'il a éveillés. -->
    <?php if ($monTotem): ?>
    <div class="competences-mon-totem">
      <!-- Modèle 3D qui tourne (on peut le faire pivoter à la souris). -->
      <model-viewer class="competences-totem-3d" src="<?= $e($cheminModele($monTotem['visuel'])) ?>"
                    alt="<?= $e($monTotem['nom']) ?>" auto-rotate camera-controls disable-zoom shadow-intensity="1"></model-viewer>
      <div>
        <h3><?= $e($monTotem['nom']) ?></h3>
        <p class="competences-totem-description"><?= $e($monTotem['description']) ?></p>
        <p class="competences-totem-date">
          <?php if (!empty($monTotem['date_obtention_totem'])): ?>
            Obtenu le <?= $e(date('d/m/Y', strtotime($monTotem['date_obtention_totem']))) ?> ·
          <?php endif; ?>
          compétence <?= $e($monTotem['nom_competence'] ?? '') ?>
        </p>
        <button type="button" class="competences-bouton-3d" data-totem-3d
                data-src="<?= $e($cheminModele($monTotem['visuel'])) ?>"
                data-nom="<?= $e($monTotem['nom']) ?>">Voir en 3D</button>
      </div>
    </div>
    <?php else: ?>
    <div class="competences-mon-totem">
      <div>
        <h3>Aucun totem pour l'instant</h3>
        <p class="competences-totem-description">Valide des quêtes pour gagner de l'XP et atteindre le seuil d'un totem.</p>
      </div>
    </div>
    <?php endif; ?>
  </section>

  <!-- [DARINE · ÉQUILIBRE] Score sur 100, palier, conseil, et pour chaque compétence : ta part (barre) face à l'objectif (trait). -->
  <section class="competences-bloc" id="equilibre">
    <h2>Mon équilibre</h2>

    <?php if ($scoreEquilibre === null): ?>
      <p class="competences-intro">Valide ta première quête pour découvrir ton score d'équilibre.</p>
    <?php else: ?>
    <div class="equilibre">
      <div class="equilibre-score<?= $scoreEquilibre >= CompetenceC::SEUIL_EQUILIBRE ? ' equilibre-score-max' : '' ?>">
        <p class="equilibre-chiffre"><span data-score="<?= $e($scoreEquilibre) ?>"><?= $e($scoreEquilibre) ?></span><small>/100</small></p>
        <p class="equilibre-palier"><?= $e(CompetenceC::palierEquilibre($scoreEquilibre)) ?></p>
        <div class="equilibre-jauge" role="meter" aria-label="Score d'équilibre" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $e($scoreEquilibre) ?>">
          <div class="equilibre-jauge-remplissage" style="width: <?= $e($scoreEquilibre) ?>%;"></div>
          <span class="equilibre-jauge-palier" style="left: <?= $e(CompetenceC::SEUIL_EQUILIBRE) ?>%;" title="Aventurier équilibré à partir de <?= $e(CompetenceC::SEUIL_EQUILIBRE) ?>"></span>
        </div>
        <p class="equilibre-conseil">
          <?php if ($scoreEquilibre >= CompetenceC::SEUIL_EQUILIBRE): ?>
            Tes compétences suivent tes objectifs. Garde ce rythme !
          <?php elseif ($conseilEquilibre !== null): ?>
            Prochain pas : une quête de <strong><?= $e($conseilEquilibre) ?></strong> ferait le plus monter ton score.
          <?php else: ?>
            Varie tes quêtes entre les compétences pour te rapprocher de <?= $e(CompetenceC::SEUIL_EQUILIBRE) ?>.
          <?php endif; ?>
        </p>
      </div>

      <div class="equilibre-detail">
        <p class="equilibre-legende" aria-hidden="true">
          <span class="equilibre-legende-part"></span> ta part de l'XP
          <span class="equilibre-legende-cible"></span> objectif
        </p>
        <?php foreach ($lignesEquilibre as $ligne):
            $partTexte = CompetenceC::formatPourcentage($ligne['part']);
            $objectifTexte = CompetenceC::formatPourcentage($ligne['objectif']); ?>
          <div class="equilibre-ligne" title="<?= $e($ligne['nom']) ?> : ta part <?= $e($partTexte) ?> %, objectif <?= $e($objectifTexte) ?> %">
            <span class="equilibre-nom"><?= $e($ligne['nom']) ?></span>
            <div class="equilibre-piste">
              <div class="equilibre-part" style="width: <?= $e(round($ligne['part'] * 100 / $echelleEquilibre, 1)) ?>%;"></div>
              <span class="equilibre-cible" style="left: <?= $e(round($ligne['objectif'] * 100 / $echelleEquilibre, 1)) ?>%;"></span>
            </div>
            <span class="equilibre-valeurs"><span data-part="<?= $e($ligne['part']) ?>"><?= $e($partTexte) ?></span> % <small>/ <?= $e($objectifTexte) ?> %</small></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </section>

  <section class="competences-bloc">
    <h2>XP par compétence</h2>

    <?php if (empty($progression)): ?>
      <p class="competences-intro">Aucune compétence n'a encore été créée.</p>
    <?php else: ?>
    <div class="competences-grille">
      <?php foreach ($progression as $competence) {
          $xp = (int) $competence['xp_c'];
          $aTotem = $competence['id_totem'] !== null;
          $seuil = $aTotem ? (int) $competence['seuil'] : 0;
          // barre : XP divisée par le seuil du totem, en pourcentage (100 % au maximum)
          $remplissage = !$aTotem ? 0 : ($seuil === 0 ? 100 : min(100, (int) round($xp * 100 / $seuil)));
          $etat = $aTotem ? $etatTotem($competence) : null;
          // [DARINE · ÉQUILIBRE] part réelle de l'XP comparée à l'objectif fixé par l'admin
          $part = CompetenceC::partReelle($xp, $utilisateur->getTotalXp());
          $objectif = CompetenceC::etatObjectif($competence['pourcentage'] ?? 0, $part, $utilisateur->getTotalXp());
          $seuilAtteint = $aTotem && $xp >= $seuil;
      ?>
      <article class="competences-carte">
        <?php if (!empty($competence['visuel'])): ?>
          <img src="../../img/competences/<?= $e(rawurlencode($competence['visuel'])) ?>?v=<?= (int) @filemtime(__DIR__ . '/../../img/competences/' . basename((string) $competence['visuel'])) ?>" alt="<?= $e($competence['nom']) ?>">
        <?php endif; ?>
        <div class="competences-carte-contenu">
          <h3><?= $e($competence['nom']) ?></h3>
          <!-- Objectif d'équilibre fixé par l'admin, comparé à la part réelle de l'XP du membre. -->
          <p class="competences-part">
            Objectif : <?= $e(CompetenceC::formatPourcentage($competence['pourcentage'] ?? 0)) ?> % de ton XP
            · ta part : <?= $e(CompetenceC::formatPourcentage($part)) ?> %
          </p>
          <?php if ($objectif !== null): $ecart = $e(CompetenceC::formatPourcentage($objectif['ecart'])); ?>
            <p class="competences-objectif">
            <?php if ($objectif['etat'] === 'retard'): ?>
              <span class="competences-badge competences-badge-retard">À rattraper</span>
              <?= $ecart ?> points sous ton objectif : choisis une quête de <?= $e($competence['nom']) ?>.
            <?php elseif ($objectif['etat'] === 'avance'): ?>
              <span class="competences-badge competences-badge-avance">Au-dessus</span>
              <?php if ($seuilAtteint): ?>
                Seuil atteint, mais <?= $ecart ?> points au-dessus de ton objectif : varie tes quêtes pour rester équilibré.
              <?php else: ?>
                <?= $ecart ?> points au-dessus de ton objectif : laisse de la place aux autres compétences.
              <?php endif; ?>
            <?php else: ?>
              <span class="competences-badge competences-badge-ok">Dans l'objectif</span>
              Ta part est proche de l'objectif, continue comme ça.
            <?php endif; ?>
            </p>
          <?php endif; ?>
          <div class="competences-barre">
            <div class="competences-remplissage" style="width: <?= $remplissage ?>%;"></div>
          </div>
          <?php if ($aTotem): ?>
            <p class="competences-xp"><strong data-compteur="<?= $e($xp) ?>"><?= $e($xp) ?> XP</strong> · seuil du totem : <?= $e($seuil) ?> XP</p>
            <?php if ($etat === RituelC::EVEILLE): ?>
              <p class="competences-totem">Totem éveillé : <strong><?= $e($competence['nom_totem']) ?></strong></p>
            <?php elseif ($etat === RituelC::PRET): ?>
              <p class="competences-totem competences-totem-pret">✨ <strong><?= $e($competence['nom_totem']) ?></strong> est prêt à s'éveiller</p>
              <a class="competences-bouton-rituel" href="rituel.php?totem=<?= (int) $competence['id_totem'] ?>">Lancer le rituel</a>
            <?php else: ?>
              <p class="competences-totem">Totem à débloquer : <strong><?= $e($competence['nom_totem']) ?></strong></p>
            <?php endif; ?>
          <?php else: ?>
            <p class="competences-xp"><strong data-compteur="<?= $e($xp) ?>"><?= $e($xp) ?> XP</strong></p>
            <p class="competences-totem">Pas encore de totem pour cette compétence</p>
          <?php endif; ?>
        </div>
      </article>
      <?php } ?>
    </div>
    <?php endif; ?>
  </section>

  <!-- [DARINE · CLASSEMENT] Top 10 d'une compétence ; le membre connecté est surligné
       (et ajouté en bas s'il n'est pas dans le top 10). -->
  <section class="competences-bloc" id="classement">
    <h2>Classement</h2>

    <?php if ($idClassement === null): ?>
      <p class="competences-intro">Aucune compétence n'a encore été créée.</p>
    <?php else: ?>
    <form method="GET" action="#classement" class="competences-classement-choix">
      <label for="classement-competence">Compétence</label>
      <select id="classement-competence" name="classement">
        <?php foreach ($nomsCompetences as $id => $nom) { ?>
          <option value="<?= (int) $id ?>" <?= (int) $id === $idClassement ? 'selected' : '' ?>><?= $e($nom) ?></option>
        <?php } ?>
      </select>
      <button type="submit" class="competences-bouton-3d">Voir</button>
    </form>

    <?php if (empty($classement)): ?>
      <p class="competences-intro">Personne n'a encore gagné d'XP en <?= $e($nomsCompetences[$idClassement]) ?>. Sois le premier !</p>
    <?php else: ?>
    <div class="competences-tableau">
      <table>
        <tr>
          <th>Rang</th>
          <th>Membre</th>
          <th>XP</th>
          <th>Totem porté</th>
        </tr>
        <?php $rangPrecedent = 0; ?>
        <?php foreach ($classement as $ligne) {
            $rang = (int) $ligne['rang'];
            $moi = (int) $ligne['id_utilisateur'] === $idUtilisateur;
        ?>
        <?php if ($rang > $rangPrecedent + 1 && $rangPrecedent >= 10): ?>
          <tr class="competences-classement-ecart"><td colspan="4">…</td></tr>
        <?php endif; ?>
        <tr class="<?= $moi ? 'competences-classement-moi' : '' ?>">
          <td><?= $rang <= 3 ? ['🥇', '🥈', '🥉'][$rang - 1] : $e($rang) ?></td>
          <td><?= $e($ligne['pseudo']) ?><?= $moi ? ' (toi)' : '' ?></td>
          <td><?= $e($ligne['xp_c']) ?> XP</td>
          <td><?= $e($ligne['nom_totem'] ?? '—') ?></td>
        </tr>
        <?php $rangPrecedent = $rang; } ?>
      </table>
    </div>
    <?php endif; ?>
    <?php endif; ?>
  </section>

  <section class="competences-bloc">
    <h2>Les totems</h2>
    <!-- [DARINE · BIBLIOTHÈQUE] Tous les totems, leur état et leur modèle 3D sont dans la bibliothèque. -->
    <p><a class="competences-bouton-3d" href="bibliotheque-totems.php">Ouvrir la bibliothèque des totems</a></p>

    <?php /* Annonce « Nouveau totem débloqué ! » (totem-3d.js) : une marque cachée par totem éveillé.
             La fenêtre s'ouvre une seule fois pour chacun (clé data-revelation retenue dans localStorage). */ ?>
    <?php foreach ($totems as $totem): ?>
      <?php if ($etatTotem($totem) === RituelC::EVEILLE): ?>
        <span hidden data-totem-3d
              data-revelation="yq-totem-vu-<?= $e($idUtilisateur) ?>-<?= $e((int) $totem['id_totem']) ?>"
              data-src="<?= $e($cheminModele($totem['visuel_totem'])) ?>"
              data-nom="<?= $e($totem['nom_totem']) ?>"></span>
      <?php endif; ?>
    <?php endforeach; ?>
  </section>

</main>

<!-- Fenêtre 3D : sert au bouton « Voir en 3D » et à l'annonce de chaque nouveau totem atteint (une seule fois). -->
<dialog class="competences-fenetre-3d" id="fenetre-totem-3d">
  <p class="competences-fenetre-annonce" hidden>Nouveau totem débloqué !</p>
  <h2 class="competences-fenetre-titre"></h2>
  <!-- Particules dorées de l'annonce (créées par competences-effets.js) -->
  <div class="competences-fenetre-particules" aria-hidden="true"></div>
  <model-viewer class="competences-fenetre-modele" alt="" auto-rotate auto-rotate-delay="0" camera-controls shadow-intensity="1"></model-viewer>
  <form method="dialog">
    <button type="submit" class="competences-bouton-3d">Fermer</button>
  </form>
</dialog>

<script type="module" nonce="<?= $e($cspNonce) ?>" src="../../lib/model-viewer/model-viewer.min.js"></script>
<!-- Animations (mêmes bibliothèques locales que le module Guildes) : GSAP, ScrollTrigger, SplitType -->
<script nonce="<?= $e($cspNonce) ?>" src="../../lib/gsap/gsap.min.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../lib/gsap/ScrollTrigger.min.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../lib/splittype/split-type.min.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../js/competences-effets.js?v=<?= (int) @filemtime(__DIR__ . '/../../js/competences-effets.js') ?>"></script><!-- ?v= : recharge le script quand le fichier change -->
<script nonce="<?= $e($cspNonce) ?>" src="../../js/totem-3d.js"></script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
