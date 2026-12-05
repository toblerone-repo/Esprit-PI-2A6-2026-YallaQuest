<?php
// Darine : formulaire commun à l'ajout et à la modification d'un rituel.
/* À inclure depuis addRituel.php / updateRituel.php, qui définissent :
     $v        : valeurs du formulaire (POST, ou rituel existant pré-rempli)
     $errors   : erreurs de RituelC::verifierRituel
     $totems   : RituelC::totemsDisponibles(...)
     $csrfToken, et $idRituel (modification uniquement)
   La partie « Webcam » ou « Photo » est affichée selon le type choisi (Views/js/rituel-admin.js). */
if (!isset($v, $csrfToken)) {   // ouvert directement dans le navigateur : ce n'est pas une page
    http_response_code(404);
    exit;
}
$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$erreur = fn(string $champ) => isset($errors[$champ]) ? '<p class="message-erreur">' . $e($errors[$champ]) . '</p>' : '';
$type = $v['type'] ?? '';
$requis = (array) ($v['requis'] ?? []);
$interdits = (array) ($v['interdits'] ?? []);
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

  <div class="competences-admin-champs">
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
      <span class="rituel-label">Type de rituel</span>
      <div class="rituel-choix-type">
        <?php foreach (RituelC::TYPES as $cle => $libelle) { ?>
          <label class="rituel-type">
            <input type="radio" name="type" value="<?= $e($cle) ?>" <?= $type === $cle ? 'checked' : '' ?>>
            <span><?= $cle === 'webcam' ? '🎥' : '📷' ?> <?= $e($libelle) ?></span>
          </label>
        <?php } ?>
      </div>
      <?= $erreur('type') ?>
    </div>
  </div>

  <div class="competences-admin-champ">
    <label for="consigne">Consigne affichée au membre</label>
    <textarea id="consigne" name="consigne" rows="2" maxlength="255" required placeholder="Ex : Fais 15 squats devant ta webcam pour éveiller le Bélier."><?= $e($v['consigne'] ?? '') ?></textarea>
    <?= $erreur('consigne') ?>
  </div>

  <!-- Partie webcam : exercice compté par MoveNet -->
  <fieldset class="rituel-partie" data-type="webcam">
    <legend>🎥 Épreuve webcam</legend>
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
  </fieldset>

  <!-- Partie photo : objets détectés par COCO-SSD -->
  <fieldset class="rituel-partie" data-type="photo">
    <legend>📷 Épreuve photo</legend>
    <p class="competences-admin-info">
      Coche les objets que la photo doit montrer (requis) et ceux qui font échouer l'épreuve (interdits).
    </p>

    <div class="rituel-objets-colonnes">
      <div>
        <h3 class="rituel-sous-titre">✅ Objets requis</h3>
        <?php foreach (RituelC::OBJETS as $groupe => $objets) { ?>
          <p class="rituel-groupe"><?= $e($groupe) ?></p>
          <div class="rituel-objets">
            <?php foreach ($objets as $cle => $libelle) { ?>
              <label class="rituel-objet"><input type="checkbox" name="requis[]" value="<?= $e($cle) ?>" <?= in_array($cle, $requis, true) ? 'checked' : '' ?>> <?= $e($libelle) ?></label>
            <?php } ?>
          </div>
        <?php } ?>
        <?= $erreur('requis') ?>
      </div>
      <div>
        <h3 class="rituel-sous-titre">❌ Objets interdits</h3>
        <?php foreach (RituelC::OBJETS as $groupe => $objets) { ?>
          <p class="rituel-groupe"><?= $e($groupe) ?></p>
          <div class="rituel-objets">
            <?php foreach ($objets as $cle => $libelle) { ?>
              <label class="rituel-objet"><input type="checkbox" name="interdits[]" value="<?= $e($cle) ?>" <?= in_array($cle, $interdits, true) ? 'checked' : '' ?>> <?= $e($libelle) ?></label>
            <?php } ?>
          </div>
        <?php } ?>
        <?= $erreur('interdits') ?>
      </div>
    </div>

    <div class="competences-admin-champ rituel-min">
      <label for="min_requis">Nombre minimum d'objets requis à détecter (1 si vide)</label>
      <input type="number" id="min_requis" name="min_requis" min="1" placeholder="1" value="<?= $e($v['min_requis'] ?? '') ?>">
      <?= $erreur('min_requis') ?>
    </div>
  </fieldset>

  <div class="competences-admin-boutons">
    <button type="submit" class="competences-admin-bouton competences-admin-bouton-principal">Enregistrer</button>
    <a class="competences-admin-bouton" href="rituels.php">Annuler</a>
  </div>
</form>
