<?php
// Intégration : emplacement des fichiers de configuration privés (jamais dans Git ni dans le dossier web).
declare(strict_types=1);

/* Fichiers transmis en privé par Dorra (dossier « Setup ») :
     yallaquest-mail.php  identifiants Gmail (code de vérification, mot de passe oublié, e-mails des guildes)
     yallaquest-totp.php  clé de chiffrement des secrets Microsoft Authenticator
     yallaquest-face.php  jeton Luxand.cloud (reconnaissance faciale)
   Et, pour la connexion Google / GitHub / Microsoft (modèle : oauth.config.example.php) :
     yallaquest-oauth.php identifiants OAuth et adresse du site (OAUTH_BASE_URL)
   Ils sont cherchés, dans cet ordre :
     1. le dossier de la variable d'environnement YQ_CONFIG_DIR, si elle est définie ;
     2. C:/xampp (guide de Dorra, Windows + XAMPP) ;
     3. le dossier .yallaquest du dossier personnel (Mac / Linux : ~/.yallaquest, droits 700 / 600) ;
     4. le dossier qui contient le dossier du projet (sous XAMPP : C:/xampp/htdocs/projet -> C:/xampp). */
final class ConfigPrivee
{
    public const FICHIERS = ['yallaquest-mail.php', 'yallaquest-totp.php', 'yallaquest-face.php', 'yallaquest-oauth.php'];

    // Chemin lisible du fichier, ou null s'il n'est trouvé nulle part.
    public static function chemin(string $nom): ?string
    {
        if (!in_array($nom, self::FICHIERS, true)) {
            return null;
        }
        $dossiers = array_filter([
            (string) getenv('YQ_CONFIG_DIR'),
            'C:/xampp',
            self::dossierPersonnel() === '' ? '' : self::dossierPersonnel() . '/.yallaquest',
            dirname(__DIR__, 3),
        ], static fn (string $d): bool => $d !== '');
        foreach ($dossiers as $dossier) {
            $fichier = rtrim($dossier, '/\\') . '/' . $nom;
            if (is_file($fichier) && is_readable($fichier)) {
                return $fichier;
            }
        }
        return null;
    }

    // Dossier personnel de l'utilisateur qui exécute PHP (HOME n'est pas toujours défini sous Apache / php-fpm).
    private static function dossierPersonnel(): string
    {
        $dossier = (string) (getenv('HOME') ?: getenv('USERPROFILE') ?: '');
        if ($dossier === '' && function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
            $dossier = (string) (posix_getpwuid(posix_geteuid())['dir'] ?? '');
        }
        return rtrim($dossier, '/\\');
    }

    // Contenu renvoyé par le fichier (return [...] ou return '...'), ou null s'il est absent.
    public static function lire(string $nom): mixed
    {
        $fichier = self::chemin($nom);
        return $fichier === null ? null : require $fichier;
    }
}
