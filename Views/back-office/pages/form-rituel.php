<?php
// Darine : formulaire commun à l'ajout et à la modification d'un rituel.
/* À inclure depuis addRituel.php / updateRituel.php, qui définissent :
     $v        : valeurs du formulaire (POST, ou rituel existant pré-rempli)
     $errors   : erreurs de RituelC::verifierRituel
     $totems   : RituelC::totemsDisponibles(...)
     $csrfToken, et $idRituel (modification uniquement)
   L'unité et le maximum de l'objectif suivent l'exercice choisi (Views/js/rituel-admin.js). */
if (!isset($v, $csrfToken)) {   // ouvert directement dans le navigateur : ce n'est pas une page
    http_response_code(404);
    exit;
}
$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$erreur = fn(string $champ) => isset($errors[$champ]) ? '<p class="message-erreur">' . $e($errors[$champ]) . '</p>' : '';
?>
<form action="" method="POST" novalidate class="rituel-formulaire">
  <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
  <?php if (isset($idRituel)): ?>
    <input type="hidden" name="id" value="<?= (int) $idRituel ?>">
  <?php endif; ?>

  <!-- Résumé des erreurs, en haut du formulaire : rempli par le serveur, ou par rituel-admin.js avant l'envoi. -->
  <div class="competences-admin-message competences-admin-message-erreur rituel-erreurs" id="erreurs-rituel" role="alert" tabindex="-1"<?= empty($errors) ? ' hidden' : '' ?>>
    <strong>Le rituel n'a pas été enregistré.</strong> À corriger :
    <ul>
      <?php foreach ($errors as $message) { ?>
        <li><?= $e($message) ?></li>
      <?php } ?>
    </ul>
  </div>

  <div class="competences-admin-champ">
    <label for="id_totem">Totem à éveiller</label>
    <select id="id_totem" name="id_totem" required>
      <option value="">Choisir…</option>
      <?php foreach ($totems as $totem) { ?>
        <option value="<?= (int) $totem['id_totem'] ?>" <?= (string) ($v['id_totem'] ?? '') === (string) $totem['id_totem'] ? 'selected' : '' ?>><?= $e($totem['nom']) ?> (<?= $e($totem['nom_competence'] ?? '') ?>)</option>
      <?php } ?>
    </select>
    <?= $erreur('id_totem') ?>
  </div>

  <div class="competences-admin-champ">
    <label for="consigne">Consigne affichée au membre</label>
    <textarea id="consigne" name="consigne" rows="2" maxlength="255" required placeholder="Ex : Fais 15 squats devant ta webcam pour éveiller le Bélier."><?= $e($v['consigne'] ?? '') ?></textarea>
    <?= $erreur('consigne') ?>
  </div>

  <!-- Épreuve webcam : exercice compté par MoveNet -->
  <div class="competences-admin-champs">
    <div class="competences-admin-champ">
      <label for="exercice">Exercice</label>
      <select id="exercice" name="exercice">
        <option value="">Choisir…</option>
        <?php foreach (RituelC::EXERCICES as $cle => $ex) { ?>
          <option value="<?= $e($cle) ?>" data-unite="<?= $e($ex['unite']) ?>" data-max="<?= (int) $ex['max'] ?>" <?= ($v['exercice'] ?? '') === $cle ? 'selected' : '' ?>><?= $e($ex['libelle']) ?></option>
        <?php } ?>
      </select>
      <?= $erreur('exercice') ?>
    </div>
    <div class="competences-admin-champ">
      <label for="objectif">Objectif (<span id="objectif-unite">répétitions ou secondes</span>)</label>
      <input type="number" id="objectif" name="objectif" min="1" max="300" placeholder="Ex : 15" value="<?= $e($v['objectif'] ?? '') ?>">
      <?= $erreur('objectif') ?>
    </div>
  </div>

  <div class="competences-admin-boutons">
    <button type="submit" class="competences-admin-bouton competences-admin-bouton-principal">Enregistrer</button>
    <a class="competences-admin-bouton" href="rituels.php">Annuler</a>
  </div>
</form>
