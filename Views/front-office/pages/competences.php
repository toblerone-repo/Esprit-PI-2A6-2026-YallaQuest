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
// [DARINE · ÉQUILIBRE] Conseil et lignes de la balance (ta part face à l'objectif de chaque compétence).
$conseilEquilibre = CompetenceC::competenceAConseiller($progression, $utilisateur->getTotalXp());
$lignesEquilibre = array_map(fn(array $c) => [
    'nom' => $c['nom'],
    'objectif' => (float) ($c['pourcentage'] ?? 0),
    'part' => CompetenceC::partReelle((int) $c['xp_c'], $utilisateur->getTotalXp()),
], $progression);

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

    <div class="competences-totem-rangee">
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
        <div class="competences-actions">
          <button type="button" class="competences-bouton-3d" data-totem-3d
                  data-src="<?= $e($cheminModele($monTotem['visuel'])) ?>"
                  data-nom="<?= $e($monTotem['nom']) ?>">Voir en 3D</button>
        </div>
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

    <?php /* [DARINE · BIBLIOTHÈQUE] L'entrée de la bibliothèque : une case par totem, éclairée selon son état
             (lilas éveillé, or prêt, sombre verrouillé), dans le même ordre et avec le même numéro que dans la bibliothèque. */
          $nbEveilles = count(array_filter($totems, fn($t) => $etatTotem($t) === RituelC::EVEILLE)); ?>
    <div class="competences-portail">
      <div>
        <h3>Bibliothèque des totems</h3>
        <p class="competences-portail-compte"><strong><?= $nbEveilles ?> / <?= count($totems) ?></strong> totems éveillés</p>
      </div>
      <?php if (!empty($totems)): ?>
      <ol class="competences-portail-cases" aria-label="Totems de la collection">
        <?php $n = 0; foreach ($totems as $t):
            $etatCase = $etatTotem($t);
            $classeCase = $etatCase === RituelC::EVEILLE ? 'eveille' : ($etatCase === RituelC::PRET ? 'pret' : 'verrouille');
            $libelleCase = $etatCase === RituelC::EVEILLE ? 'éveillé' : ($etatCase === RituelC::PRET ? "prêt à s'éveiller" : 'verrouillé'); ?>
          <li class="competences-portail-case competences-portail-case-<?= $classeCase ?>" aria-label="Totem <?= ++$n ?> : <?= $libelleCase ?>"><?= sprintf('%02d', $n) ?></li>
        <?php endforeach; ?>
      </ol>
      <?php endif; ?>
      <a class="competences-bouton-3d" href="bibliotheque-totems.php">Ouvrir la bibliothèque des totems</a>
    </div>
    </div>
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
              <p class="competences-totem competences-totem-pret"><strong><?= $e($competence['nom_totem']) ?></strong> est prêt à s'éveiller</p>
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
        <!-- Jauge à segments (5 points chacun) ; le repère du palier est hors de la jauge pour ne pas être découpé. -->
        <div class="equilibre-jauge-cadre">
          <div class="equilibre-jauge" role="meter" aria-label="Score d'équilibre" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $e($scoreEquilibre) ?>">
            <div class="equilibre-jauge-remplissage" style="width: <?= $e($scoreEquilibre) ?>%;"></div>
          </div>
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

      <?php /* [DARINE · ÉQUILIBRE] La balance : pour chaque compétence, le trait central est l'objectif,
               la barre part du centre vers la gauche (sous l'objectif, or) ou vers la droite (au-dessus, lilas).
               Même échelle pour toutes les lignes : le plus grand écart, arrondi aux 5 points supérieurs. */
            $ecartMax = max(5, (int) ceil(max(array_map(fn($l) => abs($l['part'] - $l['objectif']), $lignesEquilibre) ?: [0]) / 5) * 5); ?>
      <div class="equilibre-detail">
        <p class="equilibre-legende" aria-hidden="true">
          <span class="equilibre-legende-sous">Sous l'objectif</span>
          <span class="equilibre-legende-cible">Objectif</span>
          <span class="equilibre-legende-dessus">Au-dessus</span>
        </p>
        <?php foreach ($lignesEquilibre as $ligne):
            $partTexte = CompetenceC::formatPourcentage($ligne['part']);
            $objectifTexte = CompetenceC::formatPourcentage($ligne['objectif']);
            $ecart = $ligne['part'] - $ligne['objectif'];
            $etatLigne = CompetenceC::etatObjectif($ligne['objectif'], $ligne['part'], $utilisateur->getTotalXp())['etat'] ?? 'ok';
            $sens = $ecart < 0 ? 'sous' : 'dessus';
            // demi-piste = 100 % de l'écart maximal ; la barre fait donc au plus 50 % de la piste
            $largeur = round(min(abs($ecart), $ecartMax) * 50 / $ecartMax, 1); ?>
          <div class="equilibre-ligne equilibre-ligne-<?= $e($etatLigne) ?>" title="<?= $e($ligne['nom']) ?> : ta part <?= $e($partTexte) ?> %, objectif <?= $e($objectifTexte) ?> %">
            <span class="equilibre-nom"><?= $e($ligne['nom']) ?></span>
            <div class="equilibre-piste">
              <div class="equilibre-part equilibre-part-<?= $sens ?>" style="width: <?= $e($largeur) ?>%;"></div>
              <span class="equilibre-cible"></span>
            </div>
            <span class="equilibre-valeurs"><span data-part="<?= $e($ligne['part']) ?>"><?= $e($partTexte) ?></span> % <small>/ <?= $e($objectifTexte) ?> %</small></span>
          </div>
        <?php endforeach; ?>
        <p class="equilibre-echelle" aria-hidden="true"><span>−<?= $ecartMax ?> pts</span><span>+<?= $ecartMax ?> pts</span></p>
      </div>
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
    <?php /* [DARINE · CLASSEMENT] Les trois premiers sur un podium (2e · 1er · 3e), le reste dans le tableau. */
          $podium = array_slice(array_values(array_filter($classement, fn($l) => (int) $l['rang'] <= 3)), 0, 3);
          $suite = array_slice($classement, count($podium));
          $pseudoMembre = fn(array $l) => $e($l['pseudo']); ?>
    <ol class="competences-podium" aria-label="Podium en <?= $e($nomsCompetences[$idClassement]) ?>">
      <?php foreach ($podium as $i => $ligne):
          $moi = (int) $ligne['id_utilisateur'] === $idUtilisateur; ?>
        <li class="competences-podium-place competences-podium-<?= $i + 1 ?><?= $moi ? ' competences-classement-moi' : '' ?>"<?= $moi ? ' aria-current="true"' : '' ?>>
          <span class="competences-podium-rang"><?= $e((int) $ligne['rang']) ?></span>
          <span class="competences-podium-pseudo"><?= $pseudoMembre($ligne) ?><?php if ($moi): ?> <span class="competences-classement-toi">toi</span><?php endif; ?></span>
          <span class="competences-podium-xp"><?= $e(number_format((int) $ligne['xp_c'], 0, ',', ' ')) ?> XP</span>
          <span class="competences-podium-totem"><?= $e($ligne['nom_totem'] ?? 'Aucun totem porté') ?></span>
        </li>
      <?php endforeach; ?>
    </ol>

    <?php if (!empty($suite)): ?>
    <div class="competences-tableau">
      <!-- Colonnes de largeur fixe ; sur mobile, le totem passe sous le pseudo (plus de colonne coupée). -->
      <table class="competences-classement">
        <caption class="competences-visuellement-cache">Suite du classement en <?= $e($nomsCompetences[$idClassement]) ?></caption>
        <colgroup>
          <col class="competences-col-rang">
          <col>
          <col class="competences-col-xp">
          <col class="competences-col-totem">
        </colgroup>
        <thead>
          <tr>
            <th scope="col">Rang</th>
            <th scope="col">Membre</th>
            <th scope="col" class="competences-classement-xp">XP</th>
            <th scope="col" class="competences-classement-totem">Totem porté</th>
          </tr>
        </thead>
        <tbody>
        <?php $rangPrecedent = (int) ($podium[count($podium) - 1]['rang'] ?? 0); ?>
        <?php foreach ($suite as $ligne) {
            $rang = (int) $ligne['rang'];
            $moi = (int) $ligne['id_utilisateur'] === $idUtilisateur;
            $totemPorte = $ligne['nom_totem'] ?? null;
        ?>
        <?php if ($rang > $rangPrecedent + 1 && $rangPrecedent >= 10): ?>
          <tr class="competences-classement-ecart"><td colspan="4">…</td></tr>
        <?php endif; ?>
        <tr class="<?= $moi ? 'competences-classement-moi' : '' ?>"<?= $moi ? ' aria-current="true"' : '' ?>>
          <td class="competences-rang"><?= $e($rang) ?></td>
          <td class="competences-classement-membre">
            <span class="competences-classement-pseudo"><?= $pseudoMembre($ligne) ?></span>
            <?php if ($moi): ?><span class="competences-classement-toi">toi</span><?php endif; ?>
            <?php if ($totemPorte !== null): ?>
              <span class="competences-classement-totem-mobile"><?= $e($totemPorte) ?></span>
            <?php endif; ?>
          </td>
          <td class="competences-classement-xp"><?= $e(number_format((int) $ligne['xp_c'], 0, ',', ' ')) ?> XP</td>
          <td class="competences-classement-totem<?= $totemPorte === null ? ' competences-classement-vide' : '' ?>"><?= $e($totemPorte ?? '—') ?></td>
        </tr>
        <?php $rangPrecedent = $rang; } ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
    <?php endif; ?>
    <?php endif; ?>
  </section>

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
