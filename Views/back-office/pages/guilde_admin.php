<?php
// Amine : guildes admin. Houssem : protection CSRF/XSS. Guildes : données lues dans la base.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'guildes';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

require_once __DIR__ . '/../../../Controllers/guildePageC.php';

/* Yalla Quest · Back-Office : administration des guildes.
   Les guildes sont créées et les quêtes proposées depuis le front-office (guildes.php) ;
   cette page les liste, et l'administrateur peut modifier ou supprimer une guilde ou une proposition
   (formulaires traités par GuildePageC::afficherAdmin). Même gabarit que les autres pages du back-office : Views/css/guilde.css, aucun effet. */
$pageTitle = 'Guildes · Administration · Yalla Quest';
$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

extract(GuildePageC::afficherAdmin(), EXTR_SKIP);
$statuts = [
    'en_vote' => ['En vote', 'pill lilac'],
    'adoptee' => ['Adoptée', 'pill gold'],
    'rejetee' => ['Rejetée', 'pill'],
];
?>
<?php
require_once __DIR__ . '/../partials/head.php';
?>
<div class="app">
<main class="canvas" id="canvas" tabindex="-1">
    <div class="title-row">
        <div>
            <p class="kicker">Administration · guildes</p>
            <h1>Guildes</h1>
            <p class="about">Une seule guilde par membre, <?= GuildeC::MEMBRES_MAX ?> membres au départ, plus selon le niveau.</p>
            <p class="sub"><strong><?= count($guildes) ?> guilde<?= count($guildes) > 1 ? 's' : '' ?>, <?= $nbMembres ?> membre<?= $nbMembres > 1 ? 's' : '' ?>.</strong> <?= $nbEnVote ?> proposition<?= $nbEnVote > 1 ? 's' : '' ?> de quêtes <?= $nbEnVote > 1 ? 'sont' : 'est' ?> en vote.</p>
        </div>
    </div>

    <?php if (!empty($flashAdmin)): ?>
        <p class="gadmin-flash<?= $flashAdmin['ok'] ? '' : ' err' ?>" role="<?= $flashAdmin['ok'] ? 'status' : 'alert' ?>"><?= $e($flashAdmin['message']) ?></p>
    <?php endif; ?>

    <section class="kpis" aria-label="Chiffres clés">
        <div class="kpi"><p class="kpi-label">Guildes</p><p class="kpi-value"><?= count($guildes) ?></p></div>
        <div class="kpi"><p class="kpi-label">Membres</p><p class="kpi-value"><?= $nbMembres ?> <small>/ <?= $places ?> places</small></p></div>
        <div class="kpi"><p class="kpi-label">Propositions en vote</p><p class="kpi-value"><?= $nbEnVote ?></p></div>
        <div class="kpi"><p class="kpi-label">Quêtes adoptées</p><p class="kpi-value"><?= $nbAdoptees ?></p></div>
    </section>

    <h2 class="section">Toutes les guildes</h2>
    <div class="sheet"><div class="table-wrap">
        <table class="respond admin-table">
            <thead><tr>
                <th>Guilde</th><th>Fondée par</th><th>Création</th><th class="n">Membres</th><th class="n">En vote</th><th class="n">Propositions</th><th>Actions</th>
            </tr></thead>
            <tbody>
            <?php if (empty($guildes)): ?>
                <tr><td colspan="7" class="second">Aucune guilde pour l’instant. Les membres les créent depuis la page Guildes du site.</td></tr>
            <?php endif; ?>
            <?php foreach ($guildes as $g): $id = (int) $g['id_guilde']; ?>
                <tr>
                    <td class="id"><span class="gcell"><img src="../../img/competences/<?= $e(GuildeC::image(null, $id)) ?>?v=<?= (int) @filemtime(__DIR__ . '/../../img/competences/' . GuildeC::image(null, $id)) ?>" alt=""><span><strong><?= $e($g['nom']) ?></strong><?php if ((string) $g['description'] !== ''): ?><span class="desc"><?= $e($g['description']) ?></span><?php endif; ?></span></span></td>
                    <td class="hide-sm"><?= $e($g['createur']) ?></td>
                    <td class="hide-sm"><?= $e(GuildeC::dateFr($g['date_creation'])) ?></td>
                    <td class="n hide-sm"><?= (int) $g['nb_membres'] ?> / <?= $g['capacite'] ?></td>
                    <td class="n second"><span class="pill<?= (int) $g['nb_en_vote'] > 0 ? ' lilac' : '' ?>"><?= (int) $g['nb_en_vote'] ?> en vote</span></td>
                    <td class="n hide-sm"><?= (int) $g['nb_propositions'] ?></td>
                    <td class="gadmin-actions">
                        <details>
                            <summary class="btn sm">Modifier</summary>
                            <form class="gadmin-form" method="post" action="guilde_admin.php">
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                <input type="hidden" name="form" value="modifier_guilde">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <div class="field"><label for="g-nom-<?= $id ?>">Nom</label>
                                    <input class="input" id="g-nom-<?= $id ?>" name="nom" value="<?= $e($g['nom']) ?>" required minlength="3" maxlength="100"></div>
                                <div class="field"><label for="g-desc-<?= $id ?>">Description</label>
                                    <textarea class="input" id="g-desc-<?= $id ?>" name="description" maxlength="300"><?= $e($g['description']) ?></textarea></div>
                                <button class="btn primary sm" type="submit">Enregistrer</button>
                            </form>
                        </details>
                        <details>
                            <summary class="btn danger sm">Supprimer</summary>
                            <form class="gadmin-form" method="post" action="guilde_admin.php">
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                <input type="hidden" name="form" value="supprimer_guilde">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <p>Supprimer « <?= $e($g['nom']) ?> » ? Ses <?= (int) $g['nb_membres'] ?> membres seront sans guilde ; ses propositions, votes, événements et candidatures seront supprimés.</p>
                                <button class="btn danger sm" type="submit">Confirmer la suppression</button>
                            </form>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>

    <h2 class="section">Propositions de quêtes</h2>
    <div class="sheet"><div class="table-wrap">
        <table class="respond admin-table">
            <thead><tr>
                <th>Quête proposée</th><th>Guilde</th><th>Proposée le</th><th>Fin du vote</th><th class="n">Pour</th><th class="n">Contre</th><th>Statut</th><th>Actions</th>
            </tr></thead>
            <tbody>
            <?php if (empty($propositions)): ?>
                <tr><td colspan="8" class="second">Aucune quête proposée pour l’instant.</td></tr>
            <?php endif; ?>
            <?php foreach ($propositions as $p): [$libelle, $classe] = $statuts[$p['statut']]; ?>
                <tr>
                    <td class="id"><strong><?= $e($p['titre']) ?></strong><span class="desc"><?= $e($p['competence'] ?? '') ?> · <?= $e($p['difficulte']) ?> · <?= (int) $p['xp'] ?> XP</span></td>
                    <td class="second"><?= $e($p['guilde']) ?></td>
                    <td class="hide-sm"><?= $e(GuildeC::dateFr($p['date_proposition'])) ?></td>
                    <td class="hide-sm"><?= $e(GuildeC::dateFr($p['date_limite_vote'])) ?></td>
                    <td class="n hide-sm"><?= (int) $p['pour'] ?></td>
                    <td class="n hide-sm"><?= (int) $p['contre'] ?></td>
                    <td class="end"><span class="<?= $classe ?>"><?= $libelle ?></span></td>
                    <td class="gadmin-actions"><?php $pid = (int) $p['id_proposition']; ?>
                        <details>
                            <summary class="btn sm">Modifier</summary>
                            <form class="gadmin-form" method="post" action="guilde_admin.php">
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                <input type="hidden" name="form" value="modifier_proposition">
                                <input type="hidden" name="id" value="<?= $pid ?>">
                                <div class="field"><label for="p-titre-<?= $pid ?>">Titre de la quête</label>
                                    <input class="input" id="p-titre-<?= $pid ?>" name="titre" value="<?= $e($p['titre']) ?>" required minlength="3" maxlength="150"></div>
                                <div class="field"><label for="p-diff-<?= $pid ?>">Difficulté</label>
                                    <select class="input" id="p-diff-<?= $pid ?>" name="difficulte" required>
                                    <?php foreach (GuildeC::DIFFICULTES as $d): ?><option value="<?= $e($d) ?>"<?= $d === $p['difficulte'] ? ' selected' : '' ?>><?= $e($d) ?></option><?php endforeach; ?>
                                    </select></div>
                                <div class="field"><label for="p-xp-<?= $pid ?>">XP</label>
                                    <input class="input" type="number" id="p-xp-<?= $pid ?>" name="xp" value="<?= (int) $p['xp'] ?>" required min="<?= GuildeC::XP_MIN ?>" max="<?= GuildeC::XP_MAX ?>"></div>
                                <div class="field"><label for="p-date-<?= $pid ?>">Fin du vote (une date passée clôt le vote)</label>
                                    <input class="input" type="date" id="p-date-<?= $pid ?>" name="date_limite_vote" value="<?= $e($p['date_limite_vote']) ?>" required min="<?= $e($p['date_proposition']) ?>"></div>
                                <button class="btn primary sm" type="submit">Enregistrer</button>
                            </form>
                        </details>
                        <details>
                            <summary class="btn danger sm">Supprimer</summary>
                            <form class="gadmin-form" method="post" action="guilde_admin.php">
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                <input type="hidden" name="form" value="supprimer_proposition">
                                <input type="hidden" name="id" value="<?= $pid ?>">
                                <p>Supprimer la proposition « <?= $e($p['titre']) ?> » et ses <?= (int) $p['pour'] + (int) $p['contre'] ?> votes ? La quête reste au catalogue.</p>
                                <button class="btn danger sm" type="submit">Confirmer la suppression</button>
                            </form>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</main>
</div>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
