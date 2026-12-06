<?php
require_once __DIR__ . '/../../../Controllers/AuthController.php';
require_once __DIR__ . '/../../../Controllers/CommunauteC.php';

AuthController::requireRole('admin');
$csrfToken = AuthController::getCsrfToken();
$currentPage = 'statistiques-communaute';
$pageTitle = 'Statistiques communauté · YallaQuest';
$periodes = [7, 30, 90];
$jours = filter_var($_GET['jours'] ?? null, FILTER_VALIDATE_INT);
$jours = in_array($jours, $periodes, true) ? $jours : 30;
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$nombre = static fn ($value): string => number_format((int) $value, 0, ',', ' ');
$avecLibelles = static function (array $libelles, array $compteurs): array {
    $repartition = [];
    foreach ($libelles as $cle => $libelle) {
        $repartition[$libelle] = (int) ($compteurs[$cle] ?? 0);
    }
    return $repartition + array_diff_key($compteurs, $libelles);
};

try {
    $stats = (new CommunauteC())->statistiquesCommunaute($jours);
} catch (PDOException $echec) {
    error_log($echec->getMessage());
    http_response_code(503);
    $stats = null;
}

require_once __DIR__ . '/../partials/head.php';
?>
<div class="app">
<main class="canvas yq-community-admin community-stats">
    <header class="title-row">
        <div>
            <p class="kicker">Administration · communauté</p>
            <h1>Statistiques</h1>
            <p class="about">Publications, interactions et modération de la communauté.</p>
        </div>
        <nav class="actions" aria-label="Gestion de la communauté">
            <a class="btn" href="publications.php">Publications</a>
            <a class="btn" href="signalements.php">Signalements</a>
        </nav>
    </header>
    <?php if ($stats === null): ?>
        <p class="alert" role="alert">Les statistiques de la communauté sont momentanément indisponibles.</p>
    <?php else:
        $conversations = $stats['conversations'];
        $signalements = $stats['signalements'];
        $bot = $stats['bot'];
        $totaux = [
            'Publications' => array_sum($stats['publications']),
            'Mentions J’aime' => $stats['likes'],
            'Commentaires et réponses' => $conversations['total'],
            'Signalements' => $signalements['total'],
        ];
        $repartitions = [
            'Publications' => [
                'Par statut' => $avecLibelles(CommunauteC::STATUTS_PUBLICATION, $stats['publications']),
                'Publications visibles par type' => array_replace(array_fill_keys(CommunauteC::TYPES, 0), $stats['types']),
            ],
            'Conversations' => [
                'Par type de message' => [
                    'Commentaires principaux' => $conversations['total'] - $conversations['reponses'],
                    'Réponses' => $conversations['reponses'],
                ],
                'Visibilité des messages' => [
                    'Visibles' => $conversations['visibles'],
                    'Masqués' => $conversations['masques'],
                    'Supprimés par leur auteur' => $conversations['supprimes'],
                ],
            ],
            'Signalements' => [
                'Par statut' => $avecLibelles(CommunauteC::STATUTS_SIGNALEMENT, $stats['statuts_signalement']),
                'Par motif' => $avecLibelles(CommunauteC::MOTIFS, $stats['motifs']),
                'Par contenu signalé' => [
                    'Publications' => $signalements['total'] - $signalements['commentaires'],
                    'Commentaires et réponses' => $signalements['commentaires'],
                ],
                'Par origine' => [
                    'Membres' => $signalements['total'] - $signalements['yallabot'],
                    'YallaBot' => $signalements['yallabot'],
                ],
            ],
        ];
        $activite = $stats['activite'];
        $totalParJour = array_map('array_sum', $activite);
        $maximum = max(1, ...array_values($totalParJour));
        $dateCourte = static fn (string $iso): string => (new DateTimeImmutable($iso))->format('d/m');
    ?>
        <section class="kpis" aria-label="Chiffres clés depuis le début">
            <?php foreach ($totaux as $libelle => $total): ?>
                <div class="kpi"><p class="kpi-label"><?= $e($libelle) ?></p><p class="kpi-value"><?= $nombre($total) ?></p></div>
            <?php endforeach; ?>
        </section>

        <section class="panel stats-activity" aria-labelledby="stats-activity-title">
            <div class="panel-heading">
                <h2 id="stats-activity-title" class="section">Activité quotidienne</h2>
                <nav class="actions stats-periods" aria-label="Période de l’activité">
                    <?php foreach ($periodes as $periode): ?>
                        <a href="?jours=<?= $periode ?>#stats-activity-title" class="btn sm<?= $jours === $periode ? ' primary' : '' ?>"<?= $jours === $periode ? ' aria-current="page"' : '' ?>>
                            <?= $periode ?> jours
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>
            <p class="muted"><?= $nombre(array_sum($totalParJour)) ?> actions enregistrées sur <?= $jours ?> jours.</p>
            <div class="stats-chart-scroll" aria-hidden="true">
                <div class="stats-chart">
                    <?php foreach ($totalParJour as $jour => $total): ?>
                        <div class="stats-chart-bar" title="<?= $dateCourte($jour) ?> · <?= $nombre($total) ?> actions">
                            <meter min="0" max="<?= $maximum ?>" value="<?= $total ?>"></meter>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="stats-chart-dates">
                    <span><?= $dateCourte(array_key_first($activite)) ?></span>
                    <span><?= $dateCourte(array_key_last($activite)) ?></span>
                </div>
            </div>
            <details class="stats-history">
                <summary>Voir les chiffres par jour</summary>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th scope="col">Date</th><th class="n" scope="col">Publications</th><th class="n" scope="col">J’aime</th><th class="n" scope="col">Commentaires</th><th class="n" scope="col">Réponses</th><th class="n" scope="col">Signalements</th></tr></thead>
                        <tbody>
                            <?php foreach (array_reverse($activite, true) as $jour => $valeurs): ?>
                                <tr>
                                    <th scope="row"><time datetime="<?= $jour ?>"><?= $dateCourte($jour) ?></time></th>
                                    <?php foreach ($valeurs as $valeur): ?><td class="n"><?= $nombre($valeur) ?></td><?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        </section>

        <section class="stats-overview" aria-labelledby="stats-overview-title">
            <h2 class="section" id="stats-overview-title">Répartition depuis le début</h2>
            <div class="dashboard-grid">
                <?php foreach ($repartitions as $titre => $groupes): ?>
                    <section class="panel stats-breakdown">
                        <h3><?= $e($titre) ?></h3>
                        <?php foreach ($groupes as $sousTitre => $donnees):
                            $echelle = max(1, array_sum($donnees));
                        ?>
                            <div class="stats-distribution">
                                <h4><?= $e($sousTitre) ?></h4>
                                <dl>
                                    <?php foreach ($donnees as $libelle => $valeur): ?>
                                        <div>
                                            <dt><?= $e($libelle) ?></dt>
                                            <dd><span><?= $nombre($valeur) ?></span><meter aria-hidden="true" min="0" max="<?= $echelle ?>" value="<?= (int) $valeur ?>"></meter></dd>
                                        </div>
                                    <?php endforeach; ?>
                                </dl>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
                <div class="side-panels">
                    <section class="panel stats-breakdown">
                        <h3>Publications les plus actives</h3>
                        <p class="muted">Classement des publications visibles par mentions J’aime et commentaires visibles.</p>
                        <?php if ($stats['publications_actives'] === []): ?>
                            <p class="muted">Aucune interaction enregistrée sur les publications visibles.</p>
                        <?php else: ?>
                            <ol class="stats-ranking">
                                <?php foreach ($stats['publications_actives'] as $publication): ?>
                                    <li>
                                        <a class="recent-item" href="publications.php?action=voir&amp;id=<?= (int) $publication['id'] ?>">
                                            <div><strong><?= $e($publication['title']) ?></strong><small><?= $e($publication['author']) ?></small></div>
                                            <span class="stats-interactions">
                                                <span><?= $nombre($publication['like_count']) ?> J’aime</span>
                                                <span><?= $nombre($publication['comment_count']) ?> commentaire<?= (int) $publication['comment_count'] > 1 ? 's' : '' ?></span>
                                            </span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        <?php endif; ?>
                    </section>
                    <section class="panel stats-breakdown">
                        <h3>Modération YallaBot</h3>
                        <?php if ($bot === null): ?>
                            <p class="muted">Aucune donnée YallaBot disponible.</p>
                        <?php else: ?>
                            <dl class="metadata">
                                <div><dt>Publications analysées</dt><dd><?= $nombre($bot['analysees']) ?></dd></div>
                                <div><dt>Signalées</dt><dd><?= $nombre($bot['signalements']) ?></dd></div>
                                <div><dt>Masquées automatiquement</dt><dd><?= $nombre($bot['masquages']) ?></dd></div>
                                <div><dt>Dernière analyse</dt><dd><?= $bot['derniere'] ? $e(CommunauteC::formaterDatePublication($bot['derniere'])) : '—' ?></dd></div>
                            </dl>
                        <?php endif; ?>
                    </section>
                </div>
            </div>
        </section>
    <?php endif; ?>
</main>
</div>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
