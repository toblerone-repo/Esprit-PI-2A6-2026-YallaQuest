<?php
// Choix de l'avatar parmi les avatars proposés (table images, fichiers dans Views/img/avatars).
// Utilisé par l'inscription (join_now.php) et par le back-office (addUser.php).
/* La page définit, avant l'include :
     $avatarsProposes = UtilisateurC::listerImagesProfil()  : [['id' => 'renard', 'chemin' => '../../img/avatars/renard.png'], …]
     $avatarChoisi    = id de l'avatar coché (Renard par défaut)
     $legendeAvatar, $aideAvatar : textes facultatifs (le back-office parle de « l'aventurier »)
   Le formulaire envoie le champ img_profil. */
if (!isset($avatarsProposes)) {   // ouvert directement dans le navigateur : ce n'est pas une page
    http_response_code(404);
    exit;
}
$avatarChoisi = (string) ($avatarChoisi ?? UtilisateurC::AVATAR_PAR_DEFAUT);
$legendeAvatar ??= 'Choisissez votre avatar';
$aideAvatar ??= 'Vous pourrez le changer plus tard dans « Modifier le profil ».';
$echapperAvatar = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<fieldset class="choix-avatars full">
    <legend><?= $echapperAvatar($legendeAvatar) ?></legend>
    <div class="grille-avatars">
        <?php foreach ($avatarsProposes as $avatar):
            $idAvatar = (string) $avatar['id'];
            $nomAvatar = UtilisateurC::NOMS_AVATARS[$idAvatar] ?? ucfirst($idAvatar); ?>
            <label class="option-avatar">
                <input type="radio" name="img_profil" value="<?= $echapperAvatar($idAvatar) ?>"<?= $idAvatar === $avatarChoisi ? ' checked' : '' ?>>
                <img src="<?= $echapperAvatar($avatar['chemin']) ?>" alt="" width="64" height="64" loading="lazy">
                <span><?= $echapperAvatar($nomAvatar) ?></span>
            </label>
        <?php endforeach; ?>
    </div>
    <span class="hint"><?= $echapperAvatar($aideAvatar) ?></span>
</fieldset>
