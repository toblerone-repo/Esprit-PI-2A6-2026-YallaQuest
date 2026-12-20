<?php
// Houssem : gestion des administrateurs, page réservée au super_admin (liste, recherche, promotion, rétrogradation, blocage).
// Intégration : classes du back-office actuel (utilisateurs-admin.css, yq-admin.css) et images de profil des listes.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
// Rôle relu dans la base à chaque requête : un admin (même avec l'URL directe) reçoit une erreur 403.
AuthController::requireRole('super_admin');

require_once __DIR__ . '/../../../Controllers/utilisateurC.php';
$utilisateurC = new UtilisateurC();

// Actions (POST + jeton vérifié plus haut) : le contrôleur revérifie les droits, puis retour en GET.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $_SESSION['flash_administrateurs'] = $utilisateurC->traiterActionAdministrateur($_POST);
    $retour = is_string($_POST['retour'] ?? null) && str_starts_with($_POST['retour'], '?') ? $_POST['retour'] : '';
    header('Location: gestion-administrateurs.php' . $retour, true, 303);
    exit;
}
$flash = $_SESSION['flash_administrateurs'] ?? null;
unset($_SESSION['flash_administrateurs']);

// Filtres (GET) : texte (nom, prénom, e-mail, pseudo), ID, rôle, statut.
$error = '';
$recherche = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$roleFiltre = is_string($_GET['role'] ?? null) ? $_GET['role'] : '';
$statutFiltre = is_string($_GET['statut'] ?? null) ? $_GET['statut'] : '';
$idSaisi = is_string($_GET['id'] ?? null) ? trim($_GET['id']) : '';
$idRecherche = null;
if (!in_array($roleFiltre, ['', 'admin', 'super_admin'], true)) {
    $roleFiltre = '';
    $error = 'Choisissez un rôle valide.';
}
if (!in_array($statutFiltre, ['', 'actif', 'bloque'], true)) {
    $statutFiltre = '';
    $error = 'Choisissez un statut valide.';
}
if ($idSaisi !== '') {
    $idRecherche = filter_var($idSaisi, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idRecherche === false) {
        $idRecherche = null;
        $error = 'Saisissez un ID valide (nombre supérieur à 0).';
    }
}
$liste = $utilisateurC->rechercherUtilisateurs($recherche, $roleFiltre, $idRecherche, $statutFiltre, Utilisateur::ROLES_ADMINISTRATION);
$filtresActifs = $recherche !== '' || $roleFiltre !== '' || $statutFiltre !== '' || $idRecherche !== null;
$requeteFiltres = http_build_query(array_filter(['q' => $recherche, 'role' => $roleFiltre, 'statut' => $statutFiltre, 'id' => $idRecherche]));
$retourFiltres = $requeteFiltres !== '' ? '?' . $requeteFiltres : '';

// Fiche détaillée (?voir=ID), seulement pour un compte administrateur.
$idVoir = filter_var($_GET['voir'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$fiche = $idVoir !== false && $idVoir !== null ? $utilisateurC->getAdministrateur($idVoir) : null;
$journal = $fiche !== null ? $utilisateurC->journalAdmin($fiche->getId()) : [];   // dernières actions de cet admin

$totalAdmins = $utilisateurC->countByRole('admin');
$totalSuperAdmins = $utilisateurC->countByRole('super_admin');
$totalBloques = $utilisateurC->countByRole('admin', 'bloque') + $utilisateurC->countByRole('super_admin', 'bloque');

$e = fn($valeur): string => htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pillRole = fn(string $role): string => $role === 'super_admin' ? 'role-super' : ($role === 'admin' ? 'role-admin' : 'role-user');
// Image de profil choisie, sinon les initiales (comme liste_utilisateurs.php).
$cheminsAvatars = array_column($utilisateurC->listerImagesProfil(), 'chemin', 'id');
$avatar = function (Utilisateur $u) use ($cheminsAvatars, $e): string {
    if (isset($cheminsAvatars[$u->getImgProfil()])) {
        return '<span class="avatar avatar-image" aria-hidden="true"><img src="' . $e($cheminsAvatars[$u->getImgProfil()]) . '" alt="" width="40" height="40" loading="lazy"></span>';
    }
    return '<span class="avatar" aria-hidden="true">' . $e(mb_strtoupper(mb_substr($u->getPrenom(), 0, 1) . mb_substr($u->getNom(), 0, 1))) . '</span>';
};

$pageTitle = 'Gestion des administrateurs · Administration · Yalla Quest';
$currentPage = 'administrateurs';
require_once __DIR__ . '/../partials/head.php';
?>

<main class="canvas admins-page">

    <header class="title-row">
        <div>
            <h1>Administrateurs</h1>
            <p class="about">Promouvoir, rétrograder, bloquer ou supprimer les comptes administrateurs. Réservé au super-administrateur.</p>
        </div>
    </header>

    <?php if ($flash): ?>
    <p class="notice notice-<?= $flash['type'] === 'succes' ? 'succes' : 'erreur' ?>" role="<?= $flash['type'] === 'succes' ? 'status' : 'alert' ?>"><?= $e($flash['texte']) ?></p>
    <?php endif; ?>

    <section class="kpis" aria-label="Chiffres clés">
        <div class="kpi">
            <p class="kpi-label"><span class="dot dot-or" aria-hidden="true"></span>Administrateurs</p>
            <p class="kpi-value"><?= $e($totalAdmins) ?></p>
        </div>
        <div class="kpi">
            <p class="kpi-label"><span class="dot dot-lilas" aria-hidden="true"></span>Super-administrateurs</p>
            <p class="kpi-value"><?= $e($totalSuperAdmins) ?></p>
        </div>
        <div class="kpi">
            <p class="kpi-label"><span class="dot" aria-hidden="true"></span>Comptes administrateurs bloqués</p>
            <p class="kpi-value"><?= $e($totalBloques) ?></p>
        </div>
    </section>

    <?php if ($fiche !== null): ?>
    <!-- Fiche d'un administrateur (?voir=ID) -->
    <section class="form-sheet admin-fiche" aria-labelledby="fiche-titre">
        <div class="admin-fiche-entete">
            <span class="gcell">
                <?= $avatar($fiche) ?>
                <span>
                    <strong id="fiche-titre"><?= $e($fiche->getPrenom() . ' ' . $fiche->getNom()) ?></strong>
                    <span class="desc"><?= $e($fiche->getEmail()) ?></span>
                </span>
            </span>
            <a class="btn sm" href="gestion-administrateurs.php<?= $e($retourFiltres) ?>">Fermer</a>
        </div>
        <dl class="admin-fiche-infos">
            <div><dt>ID</dt><dd><?= $e($fiche->getId()) ?></dd></div>
            <div><dt>Pseudo</dt><dd><?= $e($fiche->getPseudo() !== '' ? $fiche->getPseudo() : '—') ?></dd></div>
            <div><dt>Rôle</dt><dd><span class="pill <?= $pillRole($fiche->getRole()) ?>"><?= $e(Utilisateur::libelleRole($fiche->getRole())) ?></span></dd></div>
            <div><dt>Statut</dt><dd><span class="pill <?= $fiche->getStatut() === 'bloque' ? 'st-bloque' : 'st-actif' ?>"><?= $fiche->getStatut() === 'bloque' ? 'Bloqué' : 'Actif' ?></span></dd></div>
            <div><dt>Progression</dt><dd>Niveau <?= $e($fiche->getNiveauSelonXp()) ?> · <?= $e($fiche->getXp()) ?> XP</dd></div>
        </dl>
        <h2 class="admin-journal-titre">Dernières actions</h2>
        <?php if ($journal === []): ?>
        <p class="admin-journal-vide">Aucune action enregistrée pour ce compte.</p>
        <?php else: ?>
        <ol class="admin-journal">
            <?php foreach ($journal as $ligne): /** @var JournalAdmin $ligne */ ?>
            <li<?= $ligne->estNegative() ? ' class="negatif"' : '' ?>>
                <time datetime="<?= $e(date('c', strtotime($ligne->getDateAction()))) ?>"><?= $e(date('d/m/Y H:i', strtotime($ligne->getDateAction()))) ?></time>
                <span><?= $e($ligne->getLibelle()) ?> <strong><?= $e($ligne->getNomCible()) ?></strong></span>
            </li>
            <?php endforeach; ?>
        </ol>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <!-- Par e-mail : promouvoir un utilisateur (comme changeRole.php) ou supprimer un compte, user ou admin -->
    <form class="search-id user-filters" method="post" action="gestion-administrateurs.php">
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="retour" value="<?= $e($retourFiltres) ?>">
        <div class="filter-field search-field">
            <label for="email-promotion">Promouvoir ou supprimer un compte (par e-mail)</label>
            <input class="input" type="email" id="email-promotion" name="email" placeholder="E-mail du compte" required autocomplete="off">
        </div>
        <div class="filter-actions">
            <button class="btn primary" type="submit" name="action" value="promouvoir">Promouvoir Admin</button>
            <button class="btn danger" type="submit" name="action" value="supprimer_email"
                    onclick="return confirm('Supprimer définitivement ce compte ? Cette action est irréversible.');">Supprimer</button>
        </div>
    </form>

    <!-- Recherche et filtres -->
    <form class="search-id user-filters" action="gestion-administrateurs.php" method="GET">
        <div class="filter-field search-field">
            <label for="q">Nom, e-mail ou pseudo</label>
            <input class="input" type="search" id="q" name="q" placeholder="Nom, prénom, e-mail ou pseudo" value="<?= $e($recherche) ?>">
        </div>
        <div class="filter-field">
            <label for="role">Rôle</label>
            <select class="input" id="role" name="role">
                <option value=""<?= $roleFiltre === '' ? ' selected' : '' ?>>Tous</option>
                <option value="admin"<?= $roleFiltre === 'admin' ? ' selected' : '' ?>>Administrateur</option>
                <option value="super_admin"<?= $roleFiltre === 'super_admin' ? ' selected' : '' ?>>Super-administrateur</option>
            </select>
        </div>
        <div class="filter-field">
            <label for="statut">Statut</label>
            <select class="input" id="statut" name="statut">
                <option value=""<?= $statutFiltre === '' ? ' selected' : '' ?>>Tous</option>
                <option value="actif"<?= $statutFiltre === 'actif' ? ' selected' : '' ?>>Actif</option>
                <option value="bloque"<?= $statutFiltre === 'bloque' ? ' selected' : '' ?>>Bloqué</option>
            </select>
        </div>
        <div class="filter-field id-field">
            <label for="id">ID</label>
            <input class="input" type="number" id="id" name="id" min="1" placeholder="Ex. : 3" value="<?= $idRecherche !== null ? $e($idRecherche) : '' ?>">
        </div>
        <div class="filter-actions">
            <button class="btn primary" type="submit">Rechercher</button>
            <?php if ($filtresActifs || $error !== ''): ?>
            <a class="btn" href="gestion-administrateurs.php">Réinitialiser</a>
            <?php endif; ?>
        </div>
    </form>
    <?php if ($error !== ''): ?>
    <p class="search-error"><?= $e($error) ?></p>
    <?php endif; ?>
    <p class="search-results" role="status"><?= $e(count($liste)) ?> compte<?= count($liste) > 1 ? 's' : '' ?> administrateur<?= count($liste) > 1 ? 's' : '' ?></p>

    <section class="sheet">
        <div class="table-wrap">
            <table class="admin-table">
                <caption class="sr">Comptes administrateurs et super-administrateurs</caption>
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Administrateur</th>
                        <th scope="col">Rôle</th>
                        <th scope="col">Statut</th>
                        <th scope="col" class="n">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($liste)): ?>
                    <tr><td colspan="5" class="empty"><?= $filtresActifs ? 'Aucun administrateur ne correspond aux filtres.' : 'Aucun administrateur enregistré.' ?></td></tr>
                <?php endif; ?>
                <?php foreach ($liste as $u): /** @var Utilisateur $u */ ?>
                    <?php
                    $soiMeme = UtilisateurC::estSoiMeme($u->getId());
                    $nomComplet = $u->getPrenom() . ' ' . $u->getNom();
                    $estBloque = $u->getStatut() === 'bloque';
                    ?>
                    <tr<?= $soiMeme ? ' class="is-me"' : '' ?>>
                        <td><?= $e($u->getId()) ?></td>
                        <td>
                            <span class="gcell">
                                <?= $avatar($u) ?>
                                <span>
                                    <strong><?= $e($nomComplet) ?></strong>
                                    <?php if ($soiMeme): ?><span class="you">(vous)</span><?php endif; ?>
                                    <span class="contact"><?= $e($u->getEmail()) ?></span>
                                    <?php if ($u->getPseudo() !== ''): ?><span class="contact">@<?= $e($u->getPseudo()) ?></span><?php endif; ?>
                                </span>
                            </span>
                        </td>
                        <td><span class="pill <?= $pillRole($u->getRole()) ?>"><?= $e(Utilisateur::libelleRole($u->getRole())) ?></span></td>
                        <td><span class="pill <?= $estBloque ? 'st-bloque' : 'st-actif' ?>"><?= $estBloque ? 'Bloqué' : 'Actif' ?></span></td>
                        <td class="n">
                            <span class="row-actions">
                                <a class="btn sm btn-icone" href="gestion-administrateurs.php?<?= $e(http_build_query(array_filter(['q' => $recherche, 'role' => $roleFiltre, 'statut' => $statutFiltre, 'id' => $idRecherche, 'voir' => $u->getId()]))) ?>" title="Voir la fiche" aria-label="Voir la fiche de <?= $e($nomComplet) ?>"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></a>
                            <?php if ($soiMeme || $u->getRole() === 'super_admin'): ?>
                                <!-- Visuel seulement : UtilisateurC refuse aussi ces actions côté serveur. -->
                                <span class="pill is-locked" title="<?= $soiMeme ? 'Vous ne pouvez pas modifier votre propre compte' : 'Un super-administrateur ne peut être ni rétrogradé ni bloqué depuis l\'interface' ?>">
                                    <svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4 6V4a4 4 0 1 1 8 0v2h1a1 1 0 0 1 1 1v7a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h2zm2-2a2 2 0 1 1 4 0v2H6V4z"/></svg>
                                    <?= $soiMeme ? 'Votre compte' : 'Lecture seule' ?>
                                </span>
                            <?php else: ?>
                                <?php if (!$estBloque): ?>
                                <form method="post" action="gestion-administrateurs.php" class="form-supprimer"
                                      onsubmit="return confirm('Promouvoir ce compte super-administrateur ? Il pourra gérer les administrateurs, et cette promotion ne pourra pas être annulée depuis l\'interface.');">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="retour" value="<?= $e($retourFiltres) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $u->getId() ?>">
                                    <button type="submit" class="btn sm btn-role-admin" name="action" value="promouvoir_super" title="Promouvoir super-administrateur" aria-label="Promouvoir <?= $e($nomComplet) ?> super-administrateur">Super-admin</button>
                                </form>
                                <?php endif; ?>
                                <form method="post" action="gestion-administrateurs.php" class="form-supprimer"
                                      onsubmit="return confirm('Rétrograder ce compte en utilisateur ? Il perdra l\'accès au back-office.');">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="retour" value="<?= $e($retourFiltres) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $u->getId() ?>">
                                    <button type="submit" class="btn danger sm" name="action" value="retrograder" aria-label="Rétrograder <?= $e($nomComplet) ?> en utilisateur">Rétrograder</button>
                                </form>
                                <form method="post" action="gestion-administrateurs.php" class="form-supprimer">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="retour" value="<?= $e($retourFiltres) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $u->getId() ?>">
                                    <button type="submit" class="btn sm<?= $estBloque ? '' : ' danger' ?>" name="action" value="<?= $estBloque ? 'debloquer' : 'bloquer' ?>"><?= $estBloque ? 'Débloquer' : 'Bloquer' ?></button>
                                </form>
                                <form method="post" action="gestion-administrateurs.php" class="form-supprimer"
                                      onsubmit="return confirm('Supprimer définitivement ce compte ? Cette action est irréversible.');">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="retour" value="<?= $e($retourFiltres) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $u->getId() ?>">
                                    <button type="submit" class="btn sm danger btn-icone" name="action" value="supprimer" title="Supprimer le compte" aria-label="Supprimer le compte de <?= $e($nomComplet) ?>"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg></button>
                                </form>
                            <?php endif; ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
