<?php
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'page-profil';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireAuth();

if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../../../session.php';
}


$id = $_SESSION['user_id'] ?? null;
if ($id === null) {
    exit('Connexion requise.');
}

include_once __DIR__ . '/../../../Controllers/utilisateurC.php';
$utilisateurC = new UtilisateurC();
$utilisateur = $utilisateurC->getProfilUtilisateur((int) $id);
if (!$utilisateur) {
    http_response_code(404);
    exit('Compte introuvable.');
}

// Mon totem : le même que sur la page Compétences (nom, description, modèle 3D, compétence).
require_once __DIR__ . '/../../../Controllers/totemC.php';
$totemC = new TotemC();
$totemC->actualiserTotemUtilisateur((int) $id);   // même mise à jour que la page Compétences
$monTotem = $totemC->getTotemUtilisateur((int) $id);
$echapper = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$cheminModele = fn($fichier) => '../../models/totems/' . rawurlencode((string) $fichier);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php $currentPage = 'page-profil'; $pageTitle = $pageTitle ?? 'Mon profil | YallaQuest'; require_once __DIR__ . '/../includes/head.php'; ?>
</head>

<body class="page-profil">
<?php include_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container conteneur-profil py-5">

        <section class="entete-profil">
            <p class="surtitre-profil">
                ESPACE PERSONNEL / YALLAQUEST
            </p>

            <h1 class="titre-profil">MON PROFIL</h1>

            <p class="sous-titre-profil">
                Votre identité. Votre progression. Votre aventure.
            </p>
        </section>

        <section class="carte-profil">

            <div class="ligne-identite">

                <div class="avatar-profil">
                    <?php if (!empty($utilisateur['chemin'])): ?>
                        <img src="<?= htmlspecialchars($utilisateur['chemin'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="">
                    <?php else: ?>
                        <?= htmlspecialchars($utilisateur['prenom'][0] . $utilisateur['nom'][0], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    <?php endif; ?>
                </div>

                <div class="infos-identite">
                    <h2 class="nom-profil">
                        <?= htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </h2>

                    <p class="email-profil">
                        <?= htmlspecialchars($utilisateur['mail'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </p>

                    <p class="niveau-profil">
                        <i class="bi bi-stars"></i>
                        AVENTURIER · NIVEAU <?= htmlspecialchars((string) Utilisateur::niveauPourXp((int) $utilisateur['total_xp']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </p>
                </div>

            </div>

            <form action="modifier-profil.php" method="get">
                <button class="bouton-modifier-profil" type="submit">
                    <i class="bi bi-pencil-square"></i>
                    Modifier mes informations
                </button>
            </form>

        </section>

        <section class="grille-statistiques">

            <div class="carte-profil carte-statistique">
                <p class="etiquette-carte">EXPÉRIENCE TOTALE</p>

                <p class="valeur-statistique">
                    <?= htmlspecialchars((string) (number_format($utilisateur['total_xp'], 0, ',', ' ')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </p>

                <p class="texte-accent">XP cumulés</p>
            </div>

            <div class="carte-profil carte-statistique">
                <p class="etiquette-carte">NIVEAU ACTUEL</p>

                <p class="valeur-statistique">
                    <?= htmlspecialchars((string) Utilisateur::niveauPourXp((int) $utilisateur['total_xp']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </p>

                <p class="texte-accent">Progression</p>
            </div>

        </section>

        <section class="carte-profil">

            <div class="ligne-titre">
                <h2 class="titre-carte">Mon totem</h2>

                <?php if ($monTotem): ?>
                <span class="statut-totem">
                    <i class="bi bi-stars"></i>
                    Totem obtenu
                </span>
                <?php endif; ?>
            </div>

            <div class="ligne-totem">

                <?php if ($monTotem): ?>
                <!-- Le totem porté, en 3D comme sur la page Compétences -->
                <model-viewer class="totem-3d-profil" src="<?= $echapper($cheminModele($monTotem['visuel'])) ?>"
                              alt="<?= $echapper($monTotem['nom']) ?>" auto-rotate camera-controls disable-zoom shadow-intensity="1"></model-viewer>

                <div class="infos-totem">
                    <h3 class="nom-totem"><?= $echapper($monTotem['nom']) ?></h3>
                    <p class="texte-secondaire"><?= $echapper($monTotem['description']) ?></p>
                    <p class="date-totem">
                        <i class="bi bi-calendar3"></i>
                        <?php if (!empty($monTotem['date_obtention_totem'])): ?>
                            Obtenu le <?= $echapper(date('d/m/Y', strtotime($monTotem['date_obtention_totem']))) ?> ·
                        <?php endif; ?>
                        compétence <?= $echapper($monTotem['nom_competence'] ?? '') ?>
                    </p>
                </div>
                <?php else: ?>
                <div class="illustration-totem">
                    <i class="bi bi-shield-shaded"></i>
                </div>

                <div class="infos-totem">
                    <h3 class="nom-totem">Aucun totem pour l'instant</h3>
                    <p class="texte-secondaire">Valide des quêtes pour gagner de l'XP et atteindre le seuil d'un totem.</p>
                </div>
                <?php endif; ?>

            </div>

        </section>

        <section class="carte-profil">

            <div class="ligne-titre">
                <h2 class="titre-carte">Prolongation de quête</h2>
                <i class="bi bi-clock-history icone-accent"></i>
            </div>

            <p class="etiquette-carte">
                DERNIÈRE PROLONGATION
            </p>

            <p class="date-prolongation">
                <?= $utilisateur['derniere_prolongation_at']? htmlspecialchars($utilisateur['derniere_prolongation_at']) : "Pas de prolongation" ?>
            </p>

            <div class="information-prolongation">
                <i class="bi bi-info-circle icone-accent"></i>

                <p class="texte-secondaire">
                    Une prolongation est autorisée toutes les 24 heures.
                    Votre prochaine disponibilité dépend de votre
                    dernière utilisation.
                </p>
            </div>

        </section>

        <section class="carte-profil">

            <h2 class="titre-carte titre-informations">
                Informations du compte
            </h2>

            <div class="grille-informations">

                <div class="champ-information">
                    <p class="etiquette-carte">PRÉNOM</p>

                    <p class="valeur-information">
                        <?= htmlspecialchars($utilisateur['prenom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </p>
                </div>

                <div class="champ-information">
                    <p class="etiquette-carte">NOM</p>

                    <p class="valeur-information">
                        <?= htmlspecialchars($utilisateur['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </p>
                </div>

            </div>

            <div class="separateur-informations">
                <p class="etiquette-carte">ADRESSE E-MAIL</p>

                <p class="valeur-information">
                    <?= htmlspecialchars($utilisateur['mail'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </p>
            </div>

            <div class="separateur-informations ligne-mot-de-passe">

                <div class="champ-information">
                    <p class="etiquette-carte">MOT DE PASSE</p>
                    <p class="valeur-information">••••••••••••</p>
                </div>

            </div>

        </section>

    </main>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
<?php if ($monTotem): ?>
<!-- Modèle 3D du totem : même bibliothèque que la page Compétences -->
<script type="module" nonce="<?= $echapper($cspNonce) ?>" src="../../lib/model-viewer/model-viewer.min.js"></script>
<?php endif; ?>
</body>
</html>
