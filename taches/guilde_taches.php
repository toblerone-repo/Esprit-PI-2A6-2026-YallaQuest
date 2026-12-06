<?php
// Guildes : tâche planifiée. À lancer toutes les 10 minutes, en ligne de commande uniquement :
//   php taches/guilde_taches.php
// cron (macOS, Linux) : */10 * * * * php /chemin/du/projet/taches/guilde_taches.php
// Windows : Planificateur de tâches, programme C:\xampp\php\php.exe, argument = chemin de ce fichier.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
foreach (['NiveauXp', 'Evenement', 'Inactivite', 'Classement'] as $metier) {
    require_once __DIR__ . "/../Controllers/guildeMetiers/guilde{$metier}C.php";
}
require_once __DIR__ . '/../Controllers/guildeMetiers/guildeEmailC.php';

if (!GuildeMetierC::installe()) {
    fwrite(STDERR, "Importez d'abord guilde_metiers.sql.\n");
    exit(1);
}
$db = config::getConnexion();
if ((int) $db->query("SELECT GET_LOCK('yq_guilde_taches', 0)")->fetchColumn() !== 1) {
    echo "Une exécution est déjà en cours.\n";
    exit;
}
// L'ordre compte : XP, puis événements (ils l'utilisent), inactivité, classement, et enfin les e-mails produits.
$echec = 0;
foreach (['XP des quêtes' => GuildeNiveauXpC::class, 'Événements' => GuildeEvenementC::class, 'Inactivité' => GuildeInactiviteC::class,
          'Classement' => GuildeClassementC::class, 'E-mails' => GuildeEmailC::class] as $nom => $classe) {
    try {
        echo date('Y-m-d H:i:s') . " $nom : " . (new $classe())->executerTache() . "\n";
    } catch (Throwable $e) {
        $echec = 1;
        fwrite(STDERR, "$nom : " . $e->getMessage() . "\n");
    }
}
exit($echec);
