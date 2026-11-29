<?php
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
AuthController::requireRole('admin');

require_once __DIR__ . '/../../../Controllers/historiqueModificationProfilC.php';
$historiqueC = new HistoriqueModificationProfilC();
$erreurHistorique = false;
try {
    $modifications = $historiqueC->listerModifications();
} catch (PDOException $e) {
    error_log('Historique du profil, liste : ' . $e->getCode());
    http_response_code(500);
    $erreurHistorique = true;
}

$libellesChamps = [
    'nom' => 'Nom',
    'prenom' => 'Prénom',
    'mail' => 'E-mail',
    'mot_de_passe' => 'Mot de passe',
    'img_profil' => 'Image de profil',
];

$pageTitle = 'Historique des modifications · Administration · Yalla Quest';
$currentPage = 'utilisateurs';
require_once __DIR__ . '/../partials/head.php';
?>

<main class="canvas">

    <header class="title-row">
        <div>
            <h1>Historique des modifications des profils</h1>
        </div>
    </header>

    <section class="sheet">
        <div class="table-wrap">
            <table class="admin-table">
                <caption class="sr">Historique des modifications des profils</caption>
                <thead>
                    <tr>
                        <th scope="col">Prénom</th>
                        <th scope="col">Nom</th>
                        <th scope="col">E-mail</th>
                        <th scope="col">Champ modifié</th>
                        <th scope="col">Date et heure</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($erreurHistorique): ?>
                    <tr><td colspan="5" class="empty">Impossible de charger l'historique.</td></tr>
                <?php elseif (empty($modifications)): ?>
                    <tr><td colspan="5" class="empty">Aucune modification enregistrée.</td></tr>
                <?php else: ?>
                    <?php foreach ($modifications as $modification): ?>
                    <tr>
                        <td><?= htmlspecialchars($modification['prenom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($modification['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($modification['mail'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($libellesChamps[$modification['champ_modifie']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($modification['date_modification'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
