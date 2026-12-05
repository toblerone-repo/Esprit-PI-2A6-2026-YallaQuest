<?php
// Eya : champs du formulaire d'une activité, partagés par activites.php (ajout) et updateActivite.php (modification).
// Variables attendues : $valeurs, $erreurs, $quetes, $types (et la fonction e()).
if (!isset($valeurs, $erreurs, $quetes, $types) || !function_exists('e')) {
    http_response_code(404);
    exit;
}
?>
      <div class="journal-grille-formulaire">
        <div class="journal-champ">
          <label for="quete">Quête</label>
          <select id="quete" name="id_quete" required>
            <option value="">Choisir une quête</option>
            <?php foreach ($quetes as $q): ?>
            <option value="<?= (int) $q['id_quete'] ?>"<?= (string) $valeurs['id_quete'] === (string) $q['id_quete'] ? ' selected' : '' ?>><?= e($q['titre']) ?><?= ($q['difficulte'] ?? '') !== '' ? ' - ' . e($q['difficulte']) : '' ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['id_quete'])): ?><p class="journal-erreur-champ"><?= e($erreurs['id_quete']) ?></p><?php endif; ?>
        </div>
        <div class="journal-champ">
          <label for="type">Type d'activité</label>
          <select id="type" name="id_type_act" required>
            <option value="">Choisir un type</option>
            <?php foreach ($types as $t): ?>
            <option value="<?= (int) $t['id_type_act'] ?>"<?= (string) $valeurs['id_type_act'] === (string) $t['id_type_act'] ? ' selected' : '' ?>><?= e($t['nom']) ?><?= ($t['unite_mesure'] ?? '') !== '' ? ' (' . e($t['unite_mesure']) . ')' : '' ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['id_type_act'])): ?><p class="journal-erreur-champ"><?= e($erreurs['id_type_act']) ?></p><?php endif; ?>
        </div>
        <div class="journal-champ">
          <label for="nom">Nom</label>
          <input type="text" id="nom" name="nom" minlength="2" maxlength="150" required value="<?= e($valeurs['nom']) ?>" placeholder="Ex : Râper les carottes">
          <?php if (isset($erreurs['nom'])): ?><p class="journal-erreur-champ"><?= e($erreurs['nom']) ?></p><?php endif; ?>
        </div>
        <div class="journal-champ">
          <label for="quantite">Quantité à atteindre</label>
          <input type="text" inputmode="decimal" id="quantite" name="quantite" data-regex="quantite" required value="<?= e($valeurs['quantite']) ?>" placeholder="Ex : 100">
          <?php if (isset($erreurs['quantite'])): ?><p class="journal-erreur-champ"><?= e($erreurs['quantite']) ?></p><?php endif; ?>
        </div>
      </div>

      <div class="journal-champ">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" maxlength="255" placeholder="Ex : avec une râpe fine"><?= e($valeurs['description']) ?></textarea>
        <?php if (isset($erreurs['description'])): ?><p class="journal-erreur-champ"><?= e($erreurs['description']) ?></p><?php endif; ?>
      </div>
