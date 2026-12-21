<?php
// Mohamed : objectifs front. Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'front-objectifs';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireAuth();
if (!in_array($_SESSION['role'] ?? '', ['user', 'admin', 'super_admin'], true)) {
    http_response_code(403);
    exit('Accès refusé : permissions insuffisantes.');
}

if (isset($_GET['supprimer']) || isset($_GET['toggle']) || isset($_GET['toggle_etape'])) {
    http_response_code(405);
    header('Allow: POST');
    exit('Cette action doit être envoyée par POST.');
}

require_once __DIR__ . '/../../../Controllers/objectifC.php';
$objectifC = new ObjectifC();
$idUser = (int) ($_SESSION['user_id'] ?? 0);
$erreurAction = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['ajouter_objectif'])) {
        $etapesPost = is_array($_POST['etapes'] ?? null) ? $_POST['etapes'] : [];
        $idCree = $objectifC->ajouterObjectif(
            $idUser,
            (string) ($_POST['titre'] ?? ''),
            (string) ($_POST['note'] ?? ''),
            (int) ($_POST['id_categorie'] ?? 0),
            (int) ($_POST['id_competence'] ?? 0),
            (string) ($_POST['date_debut'] ?? ''),
            (string) ($_POST['date_fin'] ?? ''),
            $etapesPost
        );
        if ($idCree !== false) {
            header('Location: front-objectifs.php?succes=1');
            exit;
        }
        http_response_code(400);
        $erreurAction = $objectifC->getLastError() ?: "Impossible d'enregistrer l'objectif.";
    } elseif (isset($_POST['toggle_etape'])) {
        $resToggle = $objectifC->basculerEtape((int) ($_POST['toggle_etape'] ?? 0), $idUser);
        header('Content-Type: application/json; charset=utf-8');
        if ($resToggle === false) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => $objectifC->getLastError() ?: 'Action refusée.']);
            exit;
        }
        echo json_encode(['ok' => true, 'data' => $resToggle]);
        exit;
    } elseif (isset($_POST['supprimer'])) {
        $okSuppr = $objectifC->supprimerObjectif((int) ($_POST['supprimer'] ?? 0), $idUser);
        if ($okSuppr) {
            header('Location: front-objectifs.php');
            exit;
        }
        http_response_code(403);
        $erreurAction = $objectifC->getLastError() ?: 'Suppression refusée.';
    }
}

$categories = $objectifC->listerCategories();
$competences = $objectifC->listerCompetences();
$listeObjectifs = $objectifC->listerObjectifs($idUser);

$totalObjectifs = count($listeObjectifs);
$nbAVenir = 0;
$nbEnCours = 0;
$nbAtteints = 0;
foreach ($listeObjectifs as $objItem) {
    if (($objItem['statut'] ?? '') === 'atteint') {
        $nbAtteints++;
    } elseif (($objItem['statut'] ?? '') === 'a_venir') {
        $nbAVenir++;
    } else {
        $nbEnCours++;
    }
}

$imagesPiliers = [
    'Activité physique' => 'endurance',
    'Nutrition & Santé' => 'nutrition',
    'Santé mentale' => 'focus',
    'Sommeil & Récupération' => 'mobilite',
    'Habitudes de vie' => 'force',
];

$currentPage = 'front-objectifs';
$pageTitle = 'Mes objectifs · Yalla Quest';
$nomAventurier = trim((string) ($_SESSION['utilisateur']['prenom'] ?? ''));
if ($nomAventurier === '') {
    $nomAventurier = trim((string) ($_SESSION['username'] ?? ''));
}
$salutationAssistant = $nomAventurier !== '' ? "Salut, $nomAventurier !" : 'Salut !';
// Carte du profil : vraies données du compte, mêmes règles que la page Profil (lecture seule,
// le module Objectifs ne donne pas d'XP). Totem : même mise à jour que les pages Profil et Compétences.
require_once __DIR__ . '/../../../Controllers/utilisateurC.php';
require_once __DIR__ . '/../../../Controllers/totemC.php';
$profilCarte = (new UtilisateurC())->getProfilUtilisateur($idUser) ?? [];
$totemC = new TotemC();
$totemC->actualiserTotemUtilisateur($idUser);
$totemCarte = $totemC->getTotemUtilisateur($idUser);
$nomCarte = trim((string) ($profilCarte['prenom'] ?? '') . ' ' . (string) ($profilCarte['nom'] ?? ''));
if ($nomCarte === '') {
    $nomCarte = trim((string) ($profilCarte['pseudo'] ?? '')) ?: 'Aventurier';
}
$avatarCarte = (string) ($profilCarte['chemin'] ?? '') ?: '../../img/logo.jpeg';
$xpTotal = max(0, (int) ($profilCarte['total_xp'] ?? 0));
$progression = Utilisateur::progressionPourXp($xpTotal);
$niveau = $progression['niveau'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
  <?php
    require_once __DIR__ . '/../includes/head.php';
  ?>
</head>
<body>
<?php include_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="app">
<main class="canvas" id="canvas">
    <!-- En-tête -->
    <div class="title-row">
        <div>
            <p class="kicker">Objectifs</p>
            <h1>Mes objectifs</h1>
            <p class="about">« Chaque habitude est une quête. »</p>
            <p class="sub">Planifie un but comme une note pour le futur, avec une heure de début et une heure de fin.</p>
        </div>
        <div class="actions">
            <button class="btn primary" type="button" onclick="ouvrirModal()">
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true" style="width:16px;height:16px;display:inline-block;vertical-align:middle;margin-right:6px;"><path d="M8 3v10M3 8h10"/></svg>
                Nouveau but
            </button>
        </div>
    </div>

    <!-- Carte Profil Aventurier & Progression XP -->
    <section class="profile" aria-label="Profil aventurier">
        <div class="panel profile-card">
            <img src="<?= htmlspecialchars($avatarCarte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="" style="width:56px;height:56px;border-radius:14px;object-fit:cover;">
            <div class="who">
                <h2><?= htmlspecialchars($nomCarte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                <div class="pills">
                    <span class="pill lilac">Niveau <?= (int) $niveau ?></span>
                    <span class="pill"><?= htmlspecialchars($totemCarte ? (string) $totemCarte['nom'] : 'Aucun totem', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                </div>
                <div class="xp">
                    <div class="xp-line">
                        <div class="capbar" role="progressbar" aria-label="Progression vers le niveau suivant" aria-valuenow="<?= (int) $progression['pourcentage'] ?>" aria-valuemin="0" aria-valuemax="100">
                            <i style="width: <?= (int) $progression['pourcentage'] ?>%;"></i>
                        </div>
                        <strong><?= htmlspecialchars(number_format($xpTotal, 0, ',', ' '), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> XP</strong>
                    </div>
                    <small><?php if ($progression['max']): ?>Niveau maximal atteint<?php else: ?>Plus que <?= htmlspecialchars(number_format($progression['restant'], 0, ',', ' '), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> XP pour atteindre le niveau <?= (int) $niveau + 1 ?><?php endif; ?></small>
                </div>
            </div>
        </div>
        <!-- Compteurs KPI -->
        <div class="kpis" aria-label="Compteurs">
            <div class="kpi"><div class="kpi-label">Total</div><div class="kpi-value"><?= (int) ($totalObjectifs ?? 0) ?></div></div>
            <div class="kpi"><div class="kpi-label"><span class="dot lilac"></span>À venir</div><div class="kpi-value"><?= (int) ($nbAVenir ?? 0) ?></div></div>
            <div class="kpi"><div class="kpi-label"><span class="dot gold"></span>En cours</div><div class="kpi-value"><?= (int) ($nbEnCours ?? 0) ?></div></div>
            <div class="kpi"><div class="kpi-label"><span class="dot sage"></span>Atteints</div><div class="kpi-value"><?= (int) ($nbAtteints ?? 0) ?></div></div>
        </div>
    </section>

    <!-- Onglets de filtrage -->
    <div class="tabs" role="tablist">
        <button type="button" role="tab" aria-selected="true" onclick="filtrerObjectifs('all', this)">Tous <span class="n"><?= (int) ($totalObjectifs ?? 0) ?></span></button>
        <button type="button" role="tab" aria-selected="false" onclick="filtrerObjectifs('a_venir', this)">À venir <span class="n"><?= (int) ($nbAVenir ?? 0) ?></span></button>
        <button type="button" role="tab" aria-selected="false" onclick="filtrerObjectifs('en_cours', this)">En cours <span class="n"><?= (int) ($nbEnCours ?? 0) ?></span></button>
        <button type="button" role="tab" aria-selected="false" onclick="filtrerObjectifs('atteint', this)">Atteints <span class="n"><?= (int) ($nbAtteints ?? 0) ?></span></button>
    </div>

    <!-- Grille des cartes d'objectifs -->
    <?php if ($erreurAction !== ''): ?>
        <div class="alert" role="alert" style="margin-bottom:16px;"><?= htmlspecialchars($erreurAction, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
    <?php endif; ?>
    <div class="obj-list" id="questsGrid">
        <?php if (empty($listeObjectifs)): ?>
            <div class="panel empty" style="grid-column: 1 / -1; text-align: center; padding: 48px 24px;">
                <h3>Aucun objectif pour le moment</h3>
                <p>Clique sur « Nouveau but » ci-dessus pour planifier ton premier objectif avec ses étapes !</p>
            </div>
        <?php else: ?>
            <div class="panel empty" id="filtreVide" style="grid-column: 1 / -1; text-align: center; padding: 48px 24px;" hidden>
                <h3>Aucun objectif dans cette catégorie</h3>
                <p>Choisis un autre filtre ou clique sur « Nouveau but » pour en planifier un.</p>
            </div>
            <?php foreach ($listeObjectifs as $obj):
                $id = (int) $obj['id_objectif'];
                $cat = $obj['categorie_nom'] ?? 'Activité physique';
                $comp = $obj['competence_nom'] ?? '';
                $img = $imagesPiliers[$cat] ?? 'focus';
                $isAtteint = ($obj['statut'] === 'atteint');
                $etapes = $obj['etapes'] ?? $objectifC->recupererEtapes($id);
                $totalE = count($etapes);
                $valideesE = 0;
                foreach ($etapes as $e) { if ($e['est_validee']) $valideesE++; }
                $pourcentage = ($totalE > 0) ? round(($valideesE / $totalE) * 100) : ($isAtteint ? 100 : 0);

                $dateDebStr = !empty($obj['date_debut']) ? date('d M', strtotime($obj['date_debut'])) : '';
                $dateFinStr = !empty($obj['date_fin']) ? date('d M', strtotime($obj['date_fin'])) : '';
            ?>
            <article class="obj-card ivory on-ivory" data-statut="<?= htmlspecialchars($obj['statut'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <img class="art" src="../../img/piliers/<?= htmlspecialchars((string) ($img), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>.jpg?v=<?= (int) @filemtime(__DIR__ . '/../../img/piliers/' . basename((string) $img) . '.jpg') ?>" alt="" loading="lazy">
                <div class="body">
                    <!-- En-tête de la carte -->
                    <p class="meta">
                        <span class="pilier"><?= htmlspecialchars($cat, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><?php if ($comp !== ''): ?> · <span class="pilier"><?= htmlspecialchars($comp, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><?php endif; ?> ·
                        du <strong><?= htmlspecialchars((string) ($dateDebStr), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong> au <strong><?= htmlspecialchars((string) ($dateFinStr), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                    </p>
                    <h3 class="<?= htmlspecialchars((string) ($isAtteint ? 'done' : ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($obj['titre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h3>

                    <!-- Note / Description -->
                    <div class="desc">
                        <p><?= htmlspecialchars($obj['note'] ?? $obj['description'] ?? 'Aucune note.', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    </div>

                    <!-- Liste des Étapes Obligatoires & Progression -->
                    <?php if (!empty($etapes)): ?>
                    <div class="etapes-container">
                        <div class="etapes-header">
                            <span class="etapes-label">Étapes de progression</span>
                            <span class="etapes-ratio"><?= htmlspecialchars((string) ((int) ($valideesE)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> / <?= htmlspecialchars((string) ((int) ($totalE)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> complétée<?= $totalE > 1 ? 's' : '' ?> (<?= htmlspecialchars((string) (max(0, min(100, (float) ($pourcentage)))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>%)</span>
                        </div>
                        <div class="etapes-progress-bar" role="progressbar" aria-valuenow="<?= htmlspecialchars((string) (max(0, min(100, (float) ($pourcentage)))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" aria-valuemin="0" aria-valuemax="100">
                            <div class="etapes-progress-fill" style="width: <?= htmlspecialchars((string) (max(0, min(100, (float) ($pourcentage)))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>%;"></div>
                        </div>
                        <ul class="etapes-list">
                            <?php foreach ($etapes as $etape):
                                $isEtapeValidee = (bool)$etape['est_validee'];
                                $etapeId = (int) $etape['id_etape_objectif'];
                                $checkId = 'etape_' . $etapeId;
                            ?>
                            <li class="etape-row <?= htmlspecialchars((string) ($isEtapeValidee ? 'validee' : ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                <input class="etape-check" type="checkbox" id="<?= htmlspecialchars((string) ($checkId), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                       <?= htmlspecialchars((string) ($isEtapeValidee ? 'checked' : ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                       onchange="toggleEtape(<?= htmlspecialchars((string) ($etapeId), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>, this)">
                                <label for="<?= htmlspecialchars((string) ($checkId), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="etape-title"><?= htmlspecialchars($etape['titre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></label>
                                <?php if ($isEtapeValidee && !empty($etape['date_validation'])): ?>
                                    <span class="etape-date">✓ <?= htmlspecialchars((string) (date('d M', strtotime($etape['date_validation']))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <!-- Pied de carte : Statut & Actions -->
                    <div class="pfoot">
                        <p class="times">
                            <span>Début : <strong><?= htmlspecialchars((string) (date('d M à H:i', strtotime($obj['date_debut']))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></span>
                            <span>Fin : <strong><?= htmlspecialchars((string) (date('d M à H:i', strtotime($obj['date_fin']))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></span>
                        </p>
                        <span class="pill st-<?= htmlspecialchars((string) ($obj['statut']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <?= htmlspecialchars((string) ($isAtteint ? 'Accompli' : ($obj['statut'] === 'a_venir' ? 'À venir' : 'En cours')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </span>
                        <div class="actions">
                            <form method="post" action="front-objectifs.php" style="display:contents" onsubmit="return confirm('Voulez-vous vraiment supprimer cet objectif ?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><input type="hidden" name="supprimer" value="<?= htmlspecialchars((string) ((int) $id), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><button class="btn danger sm icon" type="submit" title="Supprimer">
                                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" style="width:14px;height:14px;"><path d="M3 4.5h10M6.5 4.5V3h3v1.5M4.5 4.5l.6 8.5h5.8l.6-8.5"/></svg>
                            </button></form>
                        </div>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>
</div>

<button class="btn primary objectif-assistant-launch" id="objectifAssistantLaunch" type="button"
        aria-haspopup="dialog" aria-controls="objectifAssistant" aria-expanded="false" hidden>Assistant</button>

<!-- Boîte de dialogue : Formulaire d'ajout d'objectif -->
<dialog class="dlg" id="dlgBut" aria-labelledby="dlgButTitle">
    <form method="POST" action="front-objectifs.php" onsubmit="return validerFormulaireObjectif()">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <input type="hidden" name="ajouter_objectif" value="1">

        <div class="head">
            <h2 id="dlgButTitle">Nouveau but pour le futur</h2>
            <button class="btn icon" type="button" onclick="fermerModal()" aria-label="Fermer">✕</button>
        </div>

        <div class="body">
            <!-- Champ Titre -->
            <div class="field">
                <label for="butTitre">Intitulé du but <span style="color:#d9534f">*</span></label>
                <input class="input" type="text" id="butTitre" name="titre" placeholder="Ex. Méditer 10 minutes chaque matin" required>
                <p class="field-error" id="butTitreErr" style="color:#d9534f;font-size:13px;"></p>
                <button class="btn sm objectif-assistant-link" id="objectifAssistantFromForm" type="button"
                        aria-haspopup="dialog" aria-controls="objectifAssistant" aria-expanded="false" hidden>Assistant</button>
            </div>

            <!-- Champ Note -->
            <div class="field">
                <label for="butNote">Note ou motivation</label>
                <textarea class="input" id="butNote" name="note" rows="2" placeholder="Pourquoi ce but compte pour toi ?"></textarea>
            </div>

            <!-- Catégorie & Compétence -->
            <div class="field">
                <label for="butCat">Catégorie <span style="color:#d9534f">*</span></label>
                <select class="input" id="butCat" name="id_categorie" required>
                    <option value="">Choisir…</option>
                    <?php foreach ($categories as $catItem): ?>
                        <option value="<?= (int) $catItem['id_categorie'] ?>"><?= htmlspecialchars($catItem['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="field-error" id="butCatErr" style="color:#d9534f;font-size:13px;"></p>
            </div>

            <div class="field">
                <label for="butComp">Compétence <span style="color:#d9534f">*</span></label>
                <?php if (empty($competences)): ?>
                    <p class="field-error" style="color:#d9534f;font-size:13px;">Aucune compétence disponible pour le moment.</p>
                <?php else: ?>
                    <select class="input" id="butComp" name="id_competence" required>
                        <option value="">Choisir…</option>
                        <?php foreach ($competences as $compItem): ?>
                            <option value="<?= (int) $compItem['id_competence'] ?>"><?= htmlspecialchars($compItem['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <p class="field-error" id="butCompErr" style="color:#d9534f;font-size:13px;"></p>
            </div>

            <!-- Période : Début & Fin obligatoires -->
            <div class="field-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="field">
                    <label for="butDateDebut">Date & heure de début <span style="color:#d9534f">*</span></label>
                    <input class="input" type="datetime-local" id="butDateDebut" name="date_debut" value="<?= htmlspecialchars((string) (date('Y-m-d\TH:i')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                </div>
                <div class="field">
                    <label for="butDateFin">Date & heure de fin <span style="color:#d9534f">*</span></label>
                    <input class="input" type="datetime-local" id="butDateFin" name="date_fin" value="<?= htmlspecialchars((string) (date('Y-m-d\TH:i', strtotime('+7 days'))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                </div>
            </div>
            <p class="field-error" id="butDateErr" style="color:#d9534f;font-size:13px;"></p>

            <!-- Section des Étapes Obligatoires (Composition) -->
            <div class="field etapes-form-section" style="margin-top:16px;">
                <label>Étapes obligatoires pour accomplir ce but <span style="color:#d9534f">*</span></label>
                <p class="field-help" style="font-size:13px;color:#aaa;margin-bottom:8px;">Chaque but doit être découpé en au moins une étape concrète.</p>

                <div class="add-etape-row" style="display:flex;gap:8px;margin-bottom:8px;">
                    <input class="input" type="text" id="nouvelleEtapeInput" placeholder="Ex. Acheter un carnet de méditation..." style="flex:1;">
                    <button type="button" class="btn primary sm" onclick="ajouterChampEtape()">+ Ajouter</button>
                </div>
                <p class="field-error" id="etapeErr" style="color:#d9534f;font-size:13px;"></p>

                <!-- Liste des étapes ajoutées -->
                <div id="listeChampsEtapes" style="display:flex;flex-direction:column;gap:6px;max-height:160px;overflow-y:auto;">
                </div>
            </div>
        </div>

        <div class="foot">
            <button class="btn" type="button" onclick="fermerModal()">Annuler</button>
            <button class="btn primary" type="submit"<?= empty($competences) ? ' disabled' : '' ?>>Enregistrer l'objectif</button>
        </div>
    </form>
</dialog>

<dialog class="objectif-assistant" id="objectifAssistant" aria-labelledby="objectifAssistantTitle">
    <div class="objectif-assistant-head">
        <h2 id="objectifAssistantTitle">Assistant</h2>
        <button class="btn icon" id="objectifAssistantClose" type="button" aria-label="Fermer l’assistant">✕</button>
    </div>
    <div class="objectif-assistant-scroll" id="objectifAssistantScroll">
        <div class="objectif-assistant-log" id="objectifAssistantLog" role="log" aria-live="polite" aria-label="Messages de l’assistant">
            <p class="objectif-assistant-message"><?= htmlspecialchars($salutationAssistant, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> Décris le but que tu veux atteindre.</p>
        </div>
        <section class="objectif-assistant-preview" id="objectifAssistantPreview" aria-labelledby="objectifAssistantPreviewTitle" hidden>
            <h3 id="objectifAssistantPreviewTitle">Suggestions pour ton objectif</h3>
            <div id="objectifAssistantFields"></div>
            <button class="btn primary" id="objectifAssistantApplyAll" type="button">Tout appliquer</button>
        </section>
    </div>
    <form class="objectif-assistant-form" id="objectifAssistantForm">
        <label for="objectifAssistantInput" id="objectifAssistantLabel">Ton idée</label>
        <div class="objectif-assistant-compose">
            <input class="input" id="objectifAssistantInput" type="text" maxlength="150" autocomplete="off" required>
            <button class="btn primary" id="objectifAssistantSend" type="submit">Envoyer</button>
        </div>
        <div class="objectif-assistant-actions">
            <button class="btn sm" id="objectifAssistantSkip" type="button" hidden>Passer la question</button>
            <button class="btn sm" id="objectifAssistantReset" type="button" hidden>Nouvelle idée</button>
        </div>
        <p class="objectif-assistant-status" id="objectifAssistantStatus" role="status"></p>
    </form>
</dialog>

<?php require_once __DIR__ . '/../includes/scripts.php'; ?>
<?php include_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
