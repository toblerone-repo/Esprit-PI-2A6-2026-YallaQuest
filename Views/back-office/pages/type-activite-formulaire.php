<?php
// Eya : champs du formulaire d'un type d'activité, partagés par types-activite.php et updateTypeActivite.php.
// Variables attendues : $valeurs, $erreurs (et la fonction e()).
if (!isset($valeurs, $erreurs) || !function_exists('e')) {
    http_response_code(404);
    exit;
}
?>
      <div class="journal-grille-formulaire">
        <div class="journal-champ">
          <label for="nom">Nom</label>
          <input type="text" id="nom" name="nom" maxlength="50" required data-regex="libelle" value="<?= e($valeurs['nom']) ?>" placeholder="Ex : Préparation alimentaire">
          <?php if (isset($erreurs['nom'])): ?><p class="journal-erreur-champ"><?= e($erreurs['nom']) ?></p><?php endif; ?>
        </div>
        <div class="journal-champ">
          <label for="unite">Unité de mesure</label>
          <input type="text" id="unite" name="unite_mesure" data-regex="unite" maxlength="20" required value="<?= e($valeurs['unite_mesure']) ?>" placeholder="Ex : grammes">
          <?php if (isset($erreurs['unite_mesure'])): ?><p class="journal-erreur-champ"><?= e($erreurs['unite_mesure']) ?></p><?php endif; ?>
        </div>
      </div>
