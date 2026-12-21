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

// Dorra : retour des actions de sécurité (Authenticator, reconnaissance faciale).
$messageSecurite = $_SESSION['face_security_message'] ?? $_SESSION['totp_security_message'] ?? '';
unset($_SESSION['face_security_message'], $_SESSION['totp_security_message']);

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

        <?php
        // Dorra : méthodes de connexion et de vérification du compte.
        $authSecurite = new AuthController();
        $authenticatorConfigure = $authSecurite->isAuthenticatorEnabled((int) $_SESSION['user_id']);
        $reconnaissanceFacialeConfiguree = $authSecurite->isFaceEnabled((int) $_SESSION['user_id']);
        $faceAutorisee = in_array($_SESSION['role'] ?? '', Utilisateur::ROLES, true);
        ?>
        <section id="securite-compte" class="carte-profil securite-compte">

            <div class="ligne-titre">
                <h2 class="titre-carte">Sécurité du compte</h2>
                <i class="bi bi-shield-lock icone-accent"></i>
            </div>
            <p class="texte-secondaire securite-intro">
                À chaque connexion, un code est demandé après le mot de passe : par e-mail, ou par Microsoft Authenticator s'il est activé.
            </p>

            <div class="securite-methode">
                <i class="bi bi-phone icone-accent" aria-hidden="true"></i>
                <div class="securite-infos">
                    <h3>Microsoft Authenticator</h3>
                    <p class="texte-secondaire">Vérifie ta connexion avec un code à 6 chiffres.</p>
                </div>
                <span class="securite-statut<?= $authenticatorConfigure ? ' active' : '' ?>"><?= $authenticatorConfigure ? 'Activé' : 'Non configuré' ?></span>
                <div class="securite-actions">
                    <form action="configuration-authenticator.php" method="get">
                        <button type="submit" class="bouton-modifier-profil securite-configurer"<?= $authenticatorConfigure ? ' disabled' : '' ?>>Configurer</button>
                    </form>
                    <button type="button" class="securite-desactiver" data-methode="authenticator"<?= !$authenticatorConfigure ? ' disabled' : '' ?>>Désactiver</button>
                </div>
            </div>

            <div class="securite-methode">
                <i class="bi bi-person-bounding-box icone-accent" aria-hidden="true"></i>
                <div class="securite-infos">
                    <h3>Reconnaissance faciale</h3>
                    <p class="texte-secondaire">Connecte-toi à ton compte avec ton visage.</p>
                </div>
                <span class="securite-statut<?= $reconnaissanceFacialeConfiguree ? ' active' : '' ?>"><?= $reconnaissanceFacialeConfiguree ? 'Activée' : 'Non configurée' ?></span>
                <div class="securite-actions">
                    <form action="configuration-faciale.php" method="get">
                        <button type="submit" class="bouton-modifier-profil securite-configurer"<?= ($reconnaissanceFacialeConfiguree || !$faceAutorisee) ? ' disabled' : '' ?>>Configurer</button>
                    </form>
                    <button type="button" class="securite-desactiver" data-methode="faciale"<?= !$reconnaissanceFacialeConfiguree ? ' disabled' : '' ?>>Désactiver</button>
                </div>
            </div>

            <?php
            // Comptes liés : Google, GitHub, Microsoft (Controllers/OAuthController.php).
            require_once __DIR__ . '/../../../Controllers/OAuthController.php';
            $oauthProfil = new OAuthController();
            $comptesLies = $oauthProfil->listerComptesLies((int) $_SESSION['user_id']);
            $fournisseursConfigures = $oauthProfil->getConfiguredProviders();
            $fournisseursAffiches = [
                'google' => ['Google', 'bi-google'],
                'github' => ['GitHub', 'bi-github'],
                'microsoft' => ['Microsoft', 'bi-microsoft'],
            ];
            $messageLien = $_SESSION['oauth_link_message'] ?? null;
            unset($_SESSION['oauth_link_message']);
            ?>
            <div class="securite-comptes" id="comptes-lies">
                <h3 class="securite-comptes-titre">Comptes liés</h3>
                <p class="texte-secondaire">Connecte-toi aussi avec ton compte Google, GitHub ou Microsoft.</p>

                <?php foreach ($fournisseursAffiches as $cle => [$nomFournisseur, $icone]): ?>
                    <?php
                    $estLie = array_key_exists($cle, $comptesLies);
                    $estConfigure = in_array($cle, $fournisseursConfigures, true);
                    $emailFournisseur = $comptesLies[$cle] ?? null;
                    ?>
                    <div class="securite-methode">
                        <i class="bi <?= $echapper($icone) ?> icone-accent" aria-hidden="true"></i>
                        <div class="securite-infos">
                            <h3><?= $echapper($nomFournisseur) ?></h3>
                            <p class="texte-secondaire"><?= $estLie && $emailFournisseur !== null && $emailFournisseur !== ''
                                ? $echapper($emailFournisseur)
                                : 'Pas encore relié à ton profil.' ?></p>
                        </div>
                        <span class="securite-statut<?= $estLie ? ' active' : '' ?>"><?= $estLie ? 'Relié' : 'Non relié' ?></span>
                        <div class="securite-actions">
                            <?php if ($estLie): ?>
                                <form method="post" action="../../../index.php?action=oauth-unlink">
                                    <input type="hidden" name="csrf_token" value="<?= $echapper($csrfToken) ?>">
                                    <input type="hidden" name="provider" value="<?= $echapper($cle) ?>">
                                    <button type="submit" class="securite-desactiver">Délier</button>
                                </form>
                            <?php else: ?>
                                <a class="bouton-modifier-profil securite-configurer" href="../../../index.php?action=oauth-start&amp;provider=<?= $echapper($cle) ?>&amp;mode=link">Relier</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (is_array($messageLien)): ?>
                    <p class="securite-message" role="status"><?= $echapper($messageLien['message'] ?? '') ?></p>
                <?php endif; ?>
            </div>

            <!-- Fenêtre de confirmation de la désactivation (profil.js) -->
            <dialog class="securite-dialogue" aria-labelledby="titre-confirmation-securite">
                <i class="bi bi-exclamation-triangle icone-accent" aria-hidden="true"></i>
                <h3 id="titre-confirmation-securite"></h3>
                <p data-confirmation-texte></p>
                <form method="dialog" action="../../../index.php?action=disable-authenticator" class="securite-actions" id="securite-desactivation-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <div data-totp-confirmation hidden>
                        <label for="totp-desactivation-code">Code Microsoft Authenticator</label>
                        <input type="text" id="totp-desactivation-code" name="totp_code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" disabled>
                    </div>
                    <button type="submit" value="annuler" formmethod="dialog" formnovalidate class="bouton-modifier-profil securite-configurer" autofocus>Annuler</button>
                    <button type="submit" value="confirmer" class="securite-desactiver">Désactiver</button>
                </form>
            </dialog>
            <p class="securite-message" data-securite-message role="status"<?= $messageSecurite === '' ? ' hidden' : '' ?>><?= htmlspecialchars($messageSecurite, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        </section>

        <?php $langueSite = function_exists('yqLangue') ? yqLangue() : 'fr'; ?>
        <!-- Langue du site : tout le site (front-office et back-office) en français ou en anglais (Controllers/langue.php). -->
        <section id="langue-site" class="carte-profil langue-site">
            <div class="ligne-titre">
                <h2 class="titre-carte">Langue du site</h2>
                <i class="bi bi-translate icone-accent" aria-hidden="true"></i>
            </div>
            <p class="texte-secondaire">Choisis la langue dans laquelle YallaQuest s'affiche. Le choix est gardé sur cet appareil.</p>
            <form method="post" action="../../../index.php?action=changer-langue" class="langue-site-choix">
                <input type="hidden" name="csrf_token" value="<?= $echapper($csrfToken) ?>">
                <input type="hidden" name="retour" value="Views/front-office/pages/page-profil.php#langue-site">
                <?php foreach (['fr' => ['Français', 'FR'], 'en' => ['English', 'EN']] as $codeLangue => [$nomLangue, $abrege]): ?>
                    <button type="submit" name="langue" value="<?= $codeLangue ?>" translate="no"
                            class="langue-site-option<?= $langueSite === $codeLangue ? ' active' : '' ?>"
                            aria-pressed="<?= $langueSite === $codeLangue ? 'true' : 'false' ?>">
                        <span class="langue-site-code"><?= $abrege ?></span>
                        <span><?= $nomLangue ?></span>
                        <?php if ($langueSite === $codeLangue): ?><i class="bi bi-check2" aria-hidden="true"></i><?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </form>
        </section>

    </main>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/profil.js?v=<?= (int) @filemtime(__DIR__ . '/../../js/profil.js') ?>"></script>
<?php if ($monTotem): ?>
<!-- Modèle 3D du totem : même bibliothèque que la page Compétences -->
<script type="module" nonce="<?= $echapper($cspNonce) ?>" src="../../lib/model-viewer/model-viewer.min.js"></script>
<?php endif; ?>
</body>
</html>
