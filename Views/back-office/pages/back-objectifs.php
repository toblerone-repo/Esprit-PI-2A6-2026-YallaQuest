<?php
// Mohamed : objectifs back. Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'back-objectifs';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

if (isset($_GET['supprimer']) || isset($_GET['toggle']) || isset($_GET['toggle_etape'])) {
    http_response_code(405);
    header('Allow: POST');
    exit('Cette action doit être envoyée par POST.');
}

require_once __DIR__ . '/../../../Controllers/objectifC.php';
$objectifC = new ObjectifC();
$erreurAction = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['ajouter_objectif_admin'])) {
        $etapesPost = is_array($_POST['etapes'] ?? null) ? $_POST['etapes'] : [];
        $idCree = $objectifC->ajouterObjectifAdminParEmail(
            (string) ($_POST['email_utilisateur'] ?? ''),
            (string) ($_POST['titre'] ?? ''),
            (string) ($_POST['note'] ?? ''),
            (int) ($_POST['id_categorie'] ?? 0),
            (int) ($_POST['id_competence'] ?? 0),
            (string) ($_POST['date_debut'] ?? ''),
            (string) ($_POST['date_fin'] ?? ''),
            $etapesPost
        );
        if ($idCree !== false) {
            header('Location: back-objectifs.php?succes=1');
            exit;
        }
        http_response_code(400);
        $erreurAction = $objectifC->getLastError() ?: "Impossible d'enregistrer l'objectif.";
    } elseif (isset($_POST['supprimer'])) {
        $okSuppr = $objectifC->supprimerObjectifAdmin((int) ($_POST['supprimer'] ?? 0));
        if ($okSuppr) {
            header('Location: back-objectifs.php');
            exit;
        }
        http_response_code(404);
        $erreurAction = $objectifC->getLastError() ?: 'Objectif introuvable.';
    }
}

$filtreStatutParam = is_string($_GET['statut'] ?? null) ? $_GET['statut'] : 'all';
$filtreStatutSql = in_array($filtreStatutParam, ['a_venir', 'en_cours', 'atteint'], true) ? $filtreStatutParam : null;
$categories = $objectifC->listerCategories();
$competences = $objectifC->listerCompetences();
$listeObjectifs = $objectifC->listerTousLesObjectifs($filtreStatutSql);
$totalQuests = count($listeObjectifs);

$currentPage = 'back-objectifs';
$pageTitle = 'Objectifs · Administration · Yalla Quest';
?>
<?php
require_once __DIR__ . '/../partials/head.php';
?>
<div class="app">
<main class="canvas" id="canvas">
    <!-- En-tête Back-Office -->
    <div class="title-row">
        <div>
            <p class="kicker">Administration · objectifs</p>
            <h1>Objectifs</h1>
            <p class="about">Les buts planifiés pour le futur, leurs notes et leurs périodes, pour chaque aventurier.</p>
            <p class="sub"><?= (int) ($totalQuests ?? 0) ?> objectif<?= htmlspecialchars((string) (($totalQuests ?? 0) > 1 ? 's' : ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> enregistré<?= htmlspecialchars((string) (($totalQuests ?? 0) > 1 ? 's' : ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        </div>
        <div class="actions">
            <button class="btn primary" type="button" onclick="document.getElementById('dlgQuest').showModal();">
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true" style="width:16px;height:16px;display:inline-block;vertical-align:middle;margin-right:6px;"><path d="M8 3v10M3 8h10"/></svg>
                Assigner un but
            </button>
        </div>
    </div>

    <!-- Barre de recherche et filtre -->
    <?php if ($erreurAction !== ''): ?>
        <div class="alert" role="alert" style="margin-bottom:16px;"><?= htmlspecialchars($erreurAction, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
    <?php endif; ?>
    <div class="filters" role="search">
        <div class="search">
            <input class="input" type="search" id="questSearch" placeholder="Rechercher par but ou note..." oninput="filtrerTableau()">
        </div>
        <select class="input" id="questStatutFilter" onchange="filtrerTableau()">
            <option value="all"<?= $filtreStatutParam === 'all' ? ' selected' : '' ?>>Tous les états</option>
            <option value="en_cours"<?= $filtreStatutParam === 'en_cours' ? ' selected' : '' ?>>En cours</option>
            <option value="a_venir"<?= $filtreStatutParam === 'a_venir' ? ' selected' : '' ?>>À venir</option>
            <option value="atteint"<?= $filtreStatutParam === 'atteint' ? ' selected' : '' ?>>Atteints</option>
        </select>
    </div>

    <!-- Tableau de supervision -->
    <div class="sheet">
        <div class="table-wrap">
            <table class="respond admin-table" id="adminTable">
                <thead>
                    <tr>
                        <th>But & Note</th>
                        <th>Catégorie</th>
                        <th>Compétence</th>
                        <th>Période</th>
                        <th>Étapes</th>
                        <th>État</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($listeObjectifs)): ?>
                        <tr><td colspan="7" style="text-align:center;padding:24px;">Aucun objectif trouvé.</td></tr>
                    <?php else: ?>
                        <?php foreach ($listeObjectifs as $obj):
                            $id = (int) $obj['id_objectif'];
                            $etapes = $obj['etapes'] ?? $objectifC->recupererEtapes($id);
                            $totalE = count($etapes);
                            $valideesE = 0;
                            foreach ($etapes as $e) { if ($e['est_validee']) $valideesE++; }
                            $pct = ($totalE > 0) ? round(($valideesE / $totalE) * 100) : (($obj['statut'] === 'atteint') ? 100 : 0);
                            $statut = $obj['statut'];
                            $statutLibelle = ($statut === 'atteint') ? 'Accompli' : (($statut === 'a_venir') ? 'À venir' : 'En cours');
                            if (!empty($obj['id_utilisateur'])) {
                                $identite = trim((string) (($obj['utilisateur_prenom'] ?? '') . ' ' . ($obj['utilisateur_nom'] ?? '')));
                                $emailAventurier = trim((string) ($obj['utilisateur_mail'] ?? ''));
                                $nomAventurier = $emailAventurier !== '' ? $identite . ' (' . $emailAventurier . ')' : $identite;
                            } else {
                                $nomAventurier = 'Non attribué';
                            }
                        ?>
                        <tr data-statut="<?= htmlspecialchars($statut, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <td>
                                <strong><?= htmlspecialchars($obj['titre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                                <div style="font-size:12px;color:#aaa;margin-top:2px;">
                                    Aventurier : <?= htmlspecialchars($nomAventurier, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </div>
                                <?php if (!empty($obj['note']) || !empty($obj['description'])): ?>
                                    <div style="font-size:12px;color:#aaa;margin-top:2px;">
                                        📝 <?= htmlspecialchars($obj['note'] ?? $obj['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><span class="pill" style="font-size:11px;"><?= htmlspecialchars($obj['categorie_nom'] ?? 'Activité physique', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></td>
                            <td><span class="pill" style="font-size:11px;"><?= htmlspecialchars($obj['competence_nom'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></td>
                            <td>
                                <span style="font-size:12px;">
                                    <?= htmlspecialchars((string) (date('d M', strtotime($obj['date_debut']))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> → <?= htmlspecialchars((string) (date('d M', strtotime($obj['date_fin']))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </span>
                            </td>
                            <td>
                                <span class="pill" style="font-size:11px;"><?= htmlspecialchars((string) ((int) ($valideesE)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> / <?= htmlspecialchars((string) ((int) ($totalE)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> (<?= htmlspecialchars((string) (max(0, min(100, (float) ($pct)))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>%)</span>
                            </td>
                            <td>
                                <span class="pill st-<?= htmlspecialchars((string) ($statut), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars((string) ($statutLibelle), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                            </td>
                            <td style="text-align:right;">
                                <form method="post" action="back-objectifs.php" style="display:contents" onsubmit="return confirm('Confirmer la suppression de cet objectif ?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><input type="hidden" name="supprimer" value="<?= htmlspecialchars((string) ((int) $id), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><button class="btn danger sm" type="submit">
                                    Supprimer
                                </button></form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
</div>

<!-- Modal d'assignation d'objectif par l'Admin -->
<dialog id="dlgQuest" class="dlg">
    <form method="POST" action="back-objectifs.php" onsubmit="return validerAdminObjectif()">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <input type="hidden" name="ajouter_objectif_admin" value="1">
        <div class="head">
            <h2>Assigner un objectif</h2>
            <button class="btn icon" type="button" onclick="document.getElementById('dlgQuest').close()">✕</button>
        </div>
        <div class="body">
            <div class="field">
                <label for="adminEmailUtilisateur">E-mail de l'aventurier *</label>
                <input class="input" type="email" id="adminEmailUtilisateur" name="email_utilisateur" placeholder="Ex. yassine@yallaquest.tn" required>
            </div>
            <div class="field">
                <label for="adminTitre">Intitulé du but *</label>
                <input class="input" type="text" id="adminTitre" name="titre" placeholder="Ex. Atelier nutrition" required>
            </div>
            <div class="field">
                <label for="adminCat">Catégorie *</label>
                <select class="input" id="adminCat" name="id_categorie" required>
                    <option value="">Choisir…</option>
                    <?php foreach ($categories as $catItem): ?>
                        <option value="<?= (int) $catItem['id_categorie'] ?>"><?= htmlspecialchars($catItem['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="adminComp">Compétence *</label>
                <?php if (empty($competences)): ?>
                    <p class="field-error" style="color:#d9534f;font-size:13px;">Aucune compétence disponible. Veuillez d'abord créer une compétence.</p>
                <?php else: ?>
                    <select class="input" id="adminComp" name="id_competence" required>
                        <option value="">Choisir…</option>
                        <?php foreach ($competences as $compItem): ?>
                            <option value="<?= (int) $compItem['id_competence'] ?>"><?= htmlspecialchars($compItem['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
            <div class="field">
                <label for="adminNote">Note ou consigne pour l'aventurier</label>
                <textarea class="input" id="adminNote" name="note" rows="2" placeholder="Note facultative..."></textarea>
            </div>
            <div class="field-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="field">
                    <label for="adminDebut">Date & heure début *</label>
                    <input class="input" type="datetime-local" id="adminDebut" name="date_debut" value="<?= htmlspecialchars((string) (date('Y-m-d\TH:i')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                </div>
                <div class="field">
                    <label for="adminFin">Date & heure fin *</label>
                    <input class="input" type="datetime-local" id="adminFin" name="date_fin" value="<?= htmlspecialchars((string) (date('Y-m-d\TH:i', strtotime('+7 days'))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                </div>
            </div>
            <div class="field" style="margin-top:12px;">
                <label>Étapes obligatoires</label>
                <div style="display:flex;gap:8px;">
                    <input class="input" type="text" id="adminEtapeTxt" placeholder="Libellé de l'étape...">
                    <button class="btn primary sm" type="button" onclick="ajouterEtapeAdmin()">+ Ajouter</button>
                </div>
                <div id="adminListeEtapes" style="margin-top:8px;display:flex;flex-direction:column;gap:6px;"></div>
            </div>
        </div>
        <div class="foot">
            <button class="btn" type="button" onclick="document.getElementById('dlgQuest').close()">Annuler</button>
            <button class="btn primary" type="submit"<?= empty($competences) ? ' disabled' : '' ?>>Enregistrer l'objectif</button>
        </div>
    </form>
</dialog>

<?php require_once __DIR__ . '/../partials/scripts.php'; ?>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
