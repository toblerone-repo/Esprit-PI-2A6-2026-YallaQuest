<?php
// Amine : espace utilisateur. Houssem : sécurité.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'user_space';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}

/* PARTIE 5.3 : espace utilisateur (index.php?action=dashboard).
   Vue seulement : reçoit $user (Utilisateur) du routeur et n'affiche que du HTML.
   Style propre à la page : Views/css/user-space.css. */

// Accès direct au fichier : on repasse par le routeur, qui vérifie la session.
if (!defined('YQ_ROUTEUR')) {
    header('Location: ../../../index.php?action=dashboard');
    exit();
}

$e = fn($valeur): string => htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$roleLibelle = $user->getRole() === 'super_admin' ? 'Super-administrateur' : ($user->getRole() === 'admin' ? 'Administrateur' : 'Utilisateur');

ob_start();
?>
<main class="container conteneur-profil py-5">

    <section class="entete-profil">
        <p class="surtitre-profil">ESPACE PERSONNEL / YALLAQUEST</p>
        <h1 class="titre-profil">Bienvenue, <?= $e($user->getPrenom()) ?></h1>
        <p class="user-space-badge">Rôle : <?= $e($roleLibelle) ?></p>
    </section>

    <section class="carte-profil">
        <table class="user-space-table">
            <caption class="etiquette-carte">INFORMATIONS DU COMPTE</caption>
            <tbody>
                <tr>
                    <th scope="row">ID</th>
                    <td><?= $e($user->getId()) ?></td>
                </tr>
                <tr>
                    <th scope="row">Nom d'utilisateur</th>
                    <td><?= $e($user->getPrenom() . ' ' . $user->getNom()) ?></td>
                </tr>
                <tr>
                    <th scope="row">E-mail</th>
                    <td><?= $e($user->getEmail()) ?></td>
                </tr>
                <tr>
                    <th scope="row">Membre depuis</th>
                    <td>Non renseigné</td>
                </tr>
            </tbody>
        </table>

        <form method="post" action="../../../index.php?action=logout">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
<button type="submit" class="bouton-modifier-profil user-space-logout">
            <i class="bi bi-box-arrow-right"></i>
            Se déconnecter
        </button>
</form>
    </section>

</main>
<?php
$content = ob_get_clean();
$title = 'Mon espace · YallaQuest';
$styles = ['../../css/user-space.css'];
require __DIR__ . '/../includes/layout.php';
