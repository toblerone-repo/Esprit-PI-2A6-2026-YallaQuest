<?php
// Eya : activités. Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'activites';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();

require_once __DIR__ . '/../../../Controllers/activiteQueteC.php';
require_once __DIR__ . '/../../../Controllers/typeActC.php';
require_once __DIR__ . '/../../../Controllers/realiserC.php';
require_once __DIR__ . '/../../../Controllers/abandonC.php';

$activiteC = new ActiviteQueteC();
$typeActC = new TypeActC();
$realiserC = new RealiserC();

/* ---------- Ajout d'une activité (POST) ---------- */
$erreurs = [];
$valeurs = ['nom' => '', 'quantite' => '', 'description' => '', 'id_quete' => '', 'id_type_act' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ajouter') {
    foreach ($valeurs as $cle => $v) {
        $valeurs[$cle] = is_string($_POST[$cle] ?? null) ? trim($_POST[$cle]) : '';
    }
    $erreurs = $activiteC->verifierActivite($valeurs);
    if (empty($erreurs)) {
        $description = $valeurs['description'];
        $activite = new ActiviteQuete(
            null,
            $valeurs['nom'],
            (float) str_replace(',', '.', $valeurs['quantite']),
            $description === '' ? null : $description,
            (int) $valeurs['id_quete'],
            (int) $valeurs['id_type_act']
        );
        $activiteC->addActivite($activite);
        $_SESSION['journal_admin_message'] = ['succes', "L'activité « " . $valeurs['nom'] . " » a été ajoutée."];
        header('Location: activites.php?id_quete=' . (int) $valeurs['id_quete'] . '#liste');
        exit;
    }
}

$message = $_SESSION['journal_admin_message'] ?? null;
unset($_SESSION['journal_admin_message']);

/* ---------- Filtres de la liste des activités ---------- */
$filtreQuete = isset($_GET['id_quete']) && is_string($_GET['id_quete']) && ctype_digit($_GET['id_quete']) ? (int) $_GET['id_quete'] : null;
$recherche = isset($_GET['q']) && is_string($_GET['q']) ? trim(mb_substr($_GET['q'], 0, 100)) : '';

$quetes = $activiteC->afficheQuetes();
$types = $typeActC->afficheTypes();
$activites = $activiteC->listActivites($filtreQuete, $recherche);

// Regroupement par quête, comme dans la maquette.
$groupes = [];
foreach ($activites as $a) {
    $groupes[(int) $a['id_quete']]['titre'] = $a['titre_quete'];
    $groupes[(int) $a['id_quete']]['activites'][] = $a;
}

/* ---------- Avancement des membres (consultation) ---------- */
$parPage = 10;
$rechercheMembre = isset($_GET['membre']) && is_string($_GET['membre']) ? trim(mb_substr($_GET['membre'], 0, 100)) : '';
$filtreEtat = isset($_GET['etat']) && is_string($_GET['etat']) && array_key_exists($_GET['etat'], RealiserC::ETATS) ? $_GET['etat'] : '';
$totalAvancement = $realiserC->compterAvancement($rechercheMembre, $filtreEtat);
$pagesAvancement = max(1, (int) ceil($totalAvancement / $parPage));
$pageAvancement = isset($_GET['page_m']) && is_string($_GET['page_m']) && ctype_digit($_GET['page_m']) ? min(max(1, (int) $_GET['page_m']), $pagesAvancement) : 1;
$avancement = $realiserC->avancementMembres($rechercheMembre, $filtreEtat, $parPage, ($pageAvancement - 1) * $parPage);

/* ---------- Dernières activités terminées (consultation) ---------- */
$totalRealisations = $realiserC->compterRealisations();
$pagesRealisations = max(1, (int) ceil($totalRealisations / $parPage));
$pageRealisations = isset($_GET['page_r']) && is_string($_GET['page_r']) && ctype_digit($_GET['page_r']) ? min(max(1, (int) $_GET['page_r']), $pagesRealisations) : 1;
$dernieres = $realiserC->dernieresRealisations($parPage, ($pageRealisations - 1) * $parPage);

/* ---------- Détection des abandons (consultation) ---------- */
// Filtre : durée d'inactivité (3, 7, 15 ou 30 jours), 7 par défaut.
$joursAbandon = isset($_GET['jours']) && is_string($_GET['jours']) && ctype_digit($_GET['jours'])
    && in_array((int) $_GET['jours'], AbandonC::DUREES, true) ? (int) $_GET['jours'] : 7;
$abandons = (new AbandonC())->abandons($joursAbandon);

function e($valeur): string {
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function journalDate($date): string {
    return $date ? date('d/m/Y', strtotime($date)) : '-';
}

// Lien de pagination qui conserve les autres filtres de la page.
function lienPage(string $parametre, int $page, string $ancre): string {
    $params = $_GET;
    $params[$parametre] = $page;
    return 'activites.php?' . http_build_query($params) . $ancre;
}

function pagination(string $parametre, int $page, int $pages, string $ancre): string {
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav class="journal-pagination" aria-label="Pagination">';
    if ($page > 1) {
        $html .= '<a class="journal-bouton journal-petit" href="' . e(lienPage($parametre, $page - 1, $ancre)) . '">Précédent</a>';
    }
    $html .= '<span class="journal-aide">Page ' . $page . ' sur ' . $pages . '</span>';
    if ($page < $pages) {
        $html .= '<a class="journal-bouton journal-petit" href="' . e(lienPage($parametre, $page + 1, $ancre)) . '">Suivant</a>';
    }
    return $html . '</nav>';
}

$classesEtat = [
    'en_cours' => 'journal-en-cours',
    'a_valider' => 'journal-a-valider',
    'validee' => 'journal-validee',
    'expiree' => 'journal-expiree',
];
?>
<?php
$title           = 'Activités - Administration YallaQuest';
$currentPage     = 'activites';
require_once __DIR__ . '/../partials/head.php';
?>


<div class="journal-admin">

  <div class="journal-entete-page">
    <div>
      <p class="journal-sous-titre">Journal d'activité</p>
      <h1>Activités</h1>
    </div>
    <div class="journal-actions">
      <a class="journal-bouton" href="#abandons">Détection des abandons</a>
      <a class="journal-bouton journal-principal" href="#formulaire">+ Nouvelle activité</a>
    </div>
  </div>

  <?php if ($message): ?>
  <p class="journal-message journal-<?= e($message[0]) ?>" role="<?= $message[0] === 'erreur' ? 'alert' : 'status' ?>"><?= e($message[1]) ?></p>
  <?php endif; ?>

  <!-- Liste des activités par quête -->
  <section class="journal-panneau" id="liste">
    <div class="journal-entete-panneau">
      <h2>Activités par quête</h2>
      <p class="journal-aide"><?= count($activites) ?> activité(s) dans <?= count($groupes) ?> quête(s)</p>
    </div>

    <form class="journal-filtres" action="activites.php#liste" method="get">
      <div class="journal-champ">
        <label for="filtre-quete">Quête</label>
        <select id="filtre-quete" name="id_quete">
          <option value="">Toutes les quêtes</option>
          <?php foreach ($quetes as $q): ?>
          <option value="<?= (int) $q['id_quete'] ?>"<?= $filtreQuete === (int) $q['id_quete'] ? ' selected' : '' ?>><?= e($q['titre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="journal-champ">
        <label for="filtre-recherche">Rechercher</label>
        <input type="search" id="filtre-recherche" name="q" maxlength="100" value="<?= e($recherche) ?>" placeholder="Nom ou description">
      </div>
      <button type="submit" class="journal-bouton journal-principal">Filtrer</button>
      <a class="journal-bouton" href="activites.php#liste">Réinitialiser</a>
    </form>

    <?php if (!$activites): ?>
    <p class="journal-vide"><?= $filtreQuete !== null || $recherche !== '' ? 'Aucune activité ne correspond à ces filtres.' : 'Aucune activité pour le moment. Ajoute la première avec le formulaire ci-dessous.' ?></p>
    <?php else: ?>
    <div class="journal-tableau">
      <table>
        <tr>
          <th>ID</th>
          <th>Nom</th>
          <th>Description</th>
          <th>Quantité</th>
          <th>Unité</th>
          <th>Type</th>
          <th>Actions</th>
        </tr>
        <?php foreach ($groupes as $groupe): ?>
        <tr class="journal-titre-groupe">
          <td colspan="7"><?= e($groupe['titre']) ?> <span>- <?= count($groupe['activites']) ?> activité(s)</span></td>
        </tr>
        <?php foreach ($groupe['activites'] as $a): ?>
        <tr>
          <td><?= (int) $a['id_activite'] ?></td>
          <td><strong><?= e($a['nom']) ?></strong></td>
          <td class="journal-description"><?= ($a['description'] ?? '') !== '' ? e($a['description']) : '-' ?></td>
          <td class="journal-quantite"><?= e(ActiviteQuete::formatQuantite($a['quantite'])) ?></td>
          <td><?= e($a['unite_mesure'] ?? '-') ?></td>
          <td><?= e($a['nom_type']) ?></td>
          <td>
            <div class="journal-actions">
              <a class="journal-bouton journal-petit" href="updateActivite.php?id=<?= (int) $a['id_activite'] ?>">Modifier</a>
              <?php if ((int) $a['nb_realisations'] > 0): ?>
              <button type="button" class="journal-bouton journal-petit" disabled title="Déjà réalisée par <?= (int) $a['nb_realisations'] ?> membre(s) : l'historique est conservé.">Supprimer</button>
              <?php else: ?>
              <form action="deleteActivite.php" method="post" data-confirm="Supprimer définitivement l'activité « <?= e($a['nom']) ?> » ?">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <input type="hidden" name="id" value="<?= (int) $a['id_activite'] ?>">
                <button type="submit" class="journal-bouton journal-petit journal-supprimer">Supprimer</button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endforeach; ?>
      </table>
    </div>
    <?php endif; ?>
  </section>

  <!-- Formulaire : ajouter une activité -->
  <section class="journal-panneau" id="formulaire">
    <div class="journal-entete-panneau">
      <h2>Ajouter une activité</h2>
      <p class="journal-aide">L'unité dépend du type choisi.</p>
    </div>

    <?php if (!$quetes || !$types): ?>
    <p class="journal-vide">
      <?= !$quetes ? "Aucune quête n'existe encore : crée d'abord une quête dans la page Quêtes. " : '' ?>
      <?= !$types ? "Aucun type d'activité n'existe encore : <a class=\"journal-bouton journal-petit\" href=\"types-activite.php#formulaire\">créer un type</a>" : '' ?>
    </p>
    <?php else: ?>
    <form action="activites.php#formulaire" method="post">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
      <input type="hidden" name="action" value="ajouter">
      <?php require __DIR__ . '/activite-formulaire.php'; ?>
      <div class="journal-boutons-formulaire">
        <button type="submit" class="journal-bouton journal-principal">Enregistrer</button>
        <button type="reset" class="journal-bouton">Annuler</button>
      </div>
    </form>
    <?php endif; ?>
  </section>

  <!-- Avancement des membres dans leurs quêtes (consultation seulement) -->
  <section class="journal-panneau" id="avancement">
    <div class="journal-entete-panneau">
      <h2>Avancement des membres</h2>
      <p class="journal-aide">Progression = activités terminées / activités de la quête</p>
    </div>

    <form class="journal-filtres" action="activites.php#avancement" method="get">
      <?php if ($filtreQuete !== null): ?><input type="hidden" name="id_quete" value="<?= $filtreQuete ?>"><?php endif; ?>
      <?php if ($recherche !== ''): ?><input type="hidden" name="q" value="<?= e($recherche) ?>"><?php endif; ?>
      <div class="journal-champ">
        <label for="filtre-membre">Membre</label>
        <input type="search" id="filtre-membre" name="membre" maxlength="100" value="<?= e($rechercheMembre) ?>" placeholder="Nom, prénom ou pseudo">
      </div>
      <div class="journal-champ">
        <label for="filtre-etat">Statut</label>
        <select id="filtre-etat" name="etat">
          <option value="">Tous les statuts</option>
          <?php foreach (RealiserC::ETATS as $cle => $libelle): ?>
          <option value="<?= e($cle) ?>"<?= $filtreEtat === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="journal-bouton journal-principal">Filtrer</button>
      <a class="journal-bouton" href="activites.php#avancement">Réinitialiser</a>
    </form>

    <?php if (!$avancement): ?>
    <p class="journal-vide">Aucune quête programmée ne correspond.</p>
    <?php else: ?>
    <div class="journal-tableau">
      <table>
        <tr>
          <th>Membre</th>
          <th>Quête</th>
          <th>Début</th>
          <th>Fin</th>
          <th>Activités</th>
          <th>Terminées</th>
          <th>Progression</th>
          <th>Statut</th>
        </tr>
        <?php foreach ($avancement as $m): ?>
        <tr>
          <td><?= e($m['prenom'] . ' ' . $m['nom']) ?><?= ($m['pseudo'] ?? '') !== '' ? ' <span class="journal-aide">(' . e($m['pseudo']) . ')</span>' : '' ?></td>
          <td><?= e($m['titre']) ?></td>
          <td><?= journalDate($m['date_debut']) ?></td>
          <td><?= journalDate($m['date_fin']) ?></td>
          <td><span class="journal-nombre"><?= (int) $m['total'] ?></span></td>
          <td><span class="journal-nombre"><?= (int) $m['terminees'] ?></span></td>
          <td>
            <div class="journal-progression">
              <div class="journal-barre"><div class="journal-remplissage" style="width: <?= (int) $m['pourcentage'] ?>%"></div></div>
              <?= (int) $m['terminees'] ?>/<?= (int) $m['total'] ?> - <?= (int) $m['pourcentage'] ?> %
            </div>
          </td>
          <td><span class="journal-statut <?= $classesEtat[$m['etat']] ?? '' ?>"><?= e(RealiserC::ETATS[$m['etat']] ?? $m['etat']) ?></span></td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>
    <?= pagination('page_m', $pageAvancement, $pagesAvancement, '#avancement') ?>
    <?php endif; ?>
  </section>

  <!-- Eya : détection des abandons (consultation seulement) -->
  <section class="journal-panneau" id="abandons">
    <div class="journal-entete-panneau">
      <h2>Détection des abandons</h2>
      <p class="journal-aide"><?= count($abandons) ?> quête(s) sans activité validée depuis au moins <?= $joursAbandon ?> jours</p>
    </div>

    <form class="journal-filtres" action="activites.php#abandons" method="get">
      <?php foreach (['id_quete', 'q', 'membre', 'etat'] as $garde): ?>
      <?php if (isset($_GET[$garde]) && is_string($_GET[$garde]) && $_GET[$garde] !== ''): ?><input type="hidden" name="<?= $garde ?>" value="<?= e($_GET[$garde]) ?>"><?php endif; ?>
      <?php endforeach; ?>
      <div class="journal-champ">
        <label for="filtre-jours">Inactif depuis</label>
        <select id="filtre-jours" name="jours">
          <?php foreach (AbandonC::DUREES as $duree): ?>
          <option value="<?= $duree ?>"<?= $duree === $joursAbandon ? ' selected' : '' ?>><?= $duree ?> jours ou plus</option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="journal-bouton journal-principal">Filtrer</button>
    </form>

    <p class="journal-aide">Quête commencée et non validée, sans aucune activité validée depuis la durée choisie (ou depuis son début si aucune activité n'a été faite).</p>

    <?php if (!$abandons): ?>
    <p class="journal-vide">Aucun abandon détecté : tous les membres ont validé une activité au cours des <?= $joursAbandon ?> derniers jours.</p>
    <?php else: ?>
    <div class="journal-tableau">
      <table>
        <tr>
          <th>Membre</th>
          <th>Quête abandonnée</th>
          <th>Début</th>
          <th>Dernière activité</th>
          <th>Inactif depuis</th>
          <th>Progression</th>
          <th>Statut</th>
        </tr>
        <?php foreach ($abandons as $ab): ?>
        <tr>
          <td><strong><?= e($ab['prenom'] . ' ' . $ab['nom']) ?></strong><?= ($ab['pseudo'] ?? '') !== '' ? ' <span class="journal-aide">(' . e($ab['pseudo']) . ')</span>' : '' ?></td>
          <td><?= e($ab['titre']) ?></td>
          <td><?= journalDate($ab['date_debut']) ?></td>
          <td><?= $ab['derniere_activite'] ? journalDate($ab['derniere_activite']) : '<span class="journal-aide">Aucune</span>' ?></td>
          <td><span class="journal-nombre"><?= $ab['jours_inactivite'] ?></span> jours</td>
          <td><?= $ab['terminees'] ?>/<?= $ab['total'] ?> activités</td>
          <td><span class="journal-statut <?= $ab['expiree'] ? 'journal-expiree' : 'journal-en-cours' ?>"><?= $ab['expiree'] ? 'Expirée le ' . journalDate($ab['date_fin']) : 'En cours' ?></span></td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>
    <?php endif; ?>
  </section>

  <!-- Activités terminées par les membres (consultation seulement) -->
  <section class="journal-panneau" id="dernieres">
    <div class="journal-entete-panneau">
      <h2>Dernières activités terminées</h2>
      <p class="journal-aide"><?= $totalRealisations ?> réalisation(s), de la plus récente à la plus ancienne</p>
    </div>

    <?php if (!$dernieres): ?>
    <p class="journal-vide">Aucune activité n'a encore été terminée par les membres.</p>
    <?php else: ?>
    <div class="journal-tableau">
      <table>
        <tr>
          <th>Membre</th>
          <th>Quête</th>
          <th>Activité</th>
          <th>Type</th>
          <th>Date</th>
          <th>Ressenti</th>
          <th>Note ou preuve</th>
        </tr>
        <?php foreach ($dernieres as $d): ?>
        <tr>
          <td><?= e($d['prenom'] . ' ' . $d['nom']) ?></td>
          <td><?= e($d['titre_quete']) ?></td>
          <td><?= e($d['nom_activite']) ?> <span class="journal-aide">(<?= e(trim(ActiviteQuete::formatQuantite($d['quantite']) . ' ' . ($d['unite_mesure'] ?? ''))) ?>)</span></td>
          <td><?= e($d['nom_type']) ?></td>
          <td><?= journalDate($d['date_validation']) ?></td>
          <td><?= $d['ressenti'] !== null && $d['ressenti'] !== '' ? e($d['ressenti']) . '/5' : '-' ?></td>
          <td class="journal-description"><?= ($d['note_preuve'] ?? '') !== '' ? e($d['note_preuve']) : '-' ?></td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>
    <?= pagination('page_r', $pageRealisations, $pagesRealisations, '#dernieres') ?>
    <?php endif; ?>
  </section>

</div>

<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/regex.js"></script>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/journal.js"></script>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>

</body>
</html>
