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

// [DARINE · RITUELS] État de chaque totem : verrouillé, prêt à s'éveiller, en attente, éveillé.
$infosRituels = (new RituelC())->rituelsUtilisateur($idUtilisateur);
$etatTotem = fn(array $ligne) => RituelC::etatTotem($ligne['xp_c'], $ligne['seuil'], $infosRituels[(int) $ligne['id_totem']] ?? null);

$messageRituel = $_SESSION['flash_rituel'] ?? null;
unset($_SESSION['flash_rituel']);

// Les totems du tableau : une ligne par compétence qui a un totem.
$totems = array_filter($progression, fn(array $ligne) => $ligne['id_totem'] !== null);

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
    <p class="competences-total-xp"><strong data-compteur="<?= $e($utilisateur->getTotalXp()) ?>"><?= $e(number_format($utilisateur->getTotalXp(), 0, ',', ' ')) ?> XP</strong> au total · Niveau <?= $e($utilisateur->getNiveau()) ?></p>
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
      ?>
      <article class="competences-carte">
        <?php if (!empty($competence['visuel'])): ?>
          <img src="../../img/competences/<?= $e(rawurlencode($competence['visuel'])) ?>" alt="<?= $e($competence['nom']) ?>">
        <?php endif; ?>
        <div class="competences-carte-contenu">
          <h3><?= $e($competence['nom']) ?></h3>
          <!-- Objectif d'équilibre fixé par l'admin, comparé à la part réelle de l'XP du membre. -->
          <p class="competences-part">
            Objectif : <?= $e(CompetenceC::formatPourcentage($competence['pourcentage'] ?? 0)) ?> % de ton XP
            · ta part : <?= $e(CompetenceC::formatPourcentage(CompetenceC::partReelle($xp, $utilisateur->getTotalXp()))) ?> %
          </p>
          <div class="competences-barre">
            <div class="competences-remplissage" style="width: <?= $remplissage ?>%;"></div>
          </div>
          <?php if ($aTotem): ?>
            <p class="competences-xp"><strong data-compteur="<?= $e($xp) ?>"><?= $e($xp) ?> XP</strong> · seuil du totem : <?= $e($seuil) ?> XP</p>
            <?php if ($etat === RituelC::EVEILLE): ?>
              <p class="competences-totem">Totem éveillé : <strong><?= $e($competence['nom_totem']) ?></strong></p>
            <?php elseif ($etat === RituelC::PRET): ?>
              <p class="competences-totem competences-totem-pret">✨ <strong><?= $e($competence['nom_totem']) ?></strong> est prêt à s'éveiller</p>
              <?php $refus = $infosRituels[(int) $competence['id_totem']]['dernier_refus'] ?? null; ?>
              <?php if ($refus !== null): ?>
                <p class="competences-refus">Dernière photo refusée<?= $refus !== '' ? ' : ' . $e($refus) : '' ?></p>
              <?php endif; ?>
              <a class="competences-bouton-rituel" href="rituel.php?totem=<?= (int) $competence['id_totem'] ?>">Lancer le rituel</a>
            <?php elseif ($etat === RituelC::EN_ATTENTE): ?>
              <p class="competences-totem">⏳ Rituel de <strong><?= $e($competence['nom_totem']) ?></strong> en attente de validation</p>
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

  <section class="competences-bloc">
    <h2>Les totems</h2>

    <?php if (empty($totems)): ?>
      <p class="competences-intro">Aucun totem n'a encore été créé.</p>
    <?php else: ?>
    <div class="competences-tableau">
      <table>
        <tr>
          <th>Totem</th>
          <th>Compétence</th>
          <th>Seuil</th>
          <th>Statut</th>
          <th>3D</th>
        </tr>
        <?php foreach ($totems as $totem) {
            $etat = $etatTotem($totem);
            $atteint = $etat === RituelC::EVEILLE;
        ?>
        <tr>
          <td><?= $e($totem['nom_totem']) ?></td>
          <td><?= $e($totem['nom']) ?></td>
          <td><?= $e($totem['seuil']) ?> XP</td>
          <td>
            <?php if ($atteint): ?>
              <span class="competences-statut competences-atteint">Éveillé</span>
            <?php elseif ($etat === RituelC::PRET): ?>
              <span class="competences-statut competences-pret">Prêt à s'éveiller</span>
            <?php elseif ($etat === RituelC::EN_ATTENTE): ?>
              <span class="competences-statut competences-en-attente">En attente</span>
            <?php else: ?>
              <span class="competences-statut competences-verrouille">Verrouillé</span>
            <?php endif; ?>
          </td>
          <td>
            <!-- Le modèle 3D est une récompense : visible seulement quand le totem est atteint. -->
            <?php if ($atteint): ?>
              <!-- data-revelation : l'annonce « Nouveau totem débloqué ! » s'ouvre une fois pour chaque totem atteint -->
              <button type="button" class="competences-bouton-3d" data-totem-3d
                      data-revelation="yq-totem-vu-<?= $e($idUtilisateur) ?>-<?= $e((int) $totem['id_totem']) ?>"
                      data-src="<?= $e($cheminModele($totem['visuel_totem'])) ?>"
                      data-nom="<?= $e($totem['nom_totem']) ?>">Voir en 3D</button>
            <?php elseif ($etat === RituelC::PRET): ?>
              <a class="competences-bouton-rituel" href="rituel.php?totem=<?= (int) $totem['id_totem'] ?>">Lancer le rituel</a>
            <?php else: ?>
              <span class="competences-cadenas">À débloquer</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php } ?>
      </table>
    </div>
    <?php endif; ?>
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
<script nonce="<?= $e($cspNonce) ?>" src="../../js/competences-effets.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../js/totem-3d.js"></script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
