<?php
// Darine : barre de recherche commune aux listes Compétences, Totems et Rituels (back-office)
/* La page définit, avant l'include :
     $recherche = [
       'q'           => texte cherché (déjà lu dans $_GET),
       'placeholder' => texte d'aide du champ,
       'filtre'      => ['nom' => 'filtre', 'libelle' => 'Compétence', 'tous' => 'Toutes',
                         'options' => [valeur => libellé], 'actif' => valeur choisie],   (facultatif)
       'nb'          => nombre de résultats affichés,
     ];
   Le formulaire est en GET : l'adresse garde la recherche (on peut la recharger ou la partager).
   Les valeurs reçues sont vérifiées par le contrôleur (filtre parmi les choix autorisés). */
if (!isset($recherche)) {   // ouvert directement dans le navigateur : ce n'est pas une page
    http_response_code(404);
    exit;
}
$rq = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$rechercheActive = $recherche['q'] !== '' || (($recherche['filtre']['actif'] ?? '') !== '');
?>
<form method="GET" class="recherche-admin" role="search">
  <div class="recherche-admin-champ recherche-admin-texte">
    <label for="recherche-q">Rechercher</label>
    <input type="search" id="recherche-q" name="q" maxlength="100" value="<?= $rq($recherche['q']) ?>" placeholder="<?= $rq($recherche['placeholder']) ?>">
  </div>

  <?php if (!empty($recherche['filtre'])): $f = $recherche['filtre']; ?>
  <div class="recherche-admin-champ">
    <label for="recherche-filtre"><?= $rq($f['libelle']) ?></label>
    <select id="recherche-filtre" name="<?= $rq($f['nom']) ?>">
      <option value=""><?= $rq($f['tous']) ?></option>
      <?php foreach ($f['options'] as $valeur => $libelle) { ?>
        <option value="<?= $rq($valeur) ?>" <?= (string) $f['actif'] === (string) $valeur ? 'selected' : '' ?>><?= $rq($libelle) ?></option>
      <?php } ?>
    </select>
  </div>
  <?php endif; ?>

  <div class="recherche-admin-boutons">
    <button type="submit" class="competences-admin-bouton competences-admin-bouton-principal">Rechercher</button>
    <?php if ($rechercheActive): ?>
      <a class="competences-admin-bouton" href="?">Réinitialiser</a>
    <?php endif; ?>
  </div>
</form>

<?php if ($rechercheActive): ?>
  <p class="recherche-admin-resultat" role="status">
    <?= (int) $recherche['nb'] ?> résultat<?= $recherche['nb'] > 1 ? 's' : '' ?>
    <?php if ($recherche['q'] !== ''): ?> pour « <?= $rq($recherche['q']) ?> »<?php endif; ?>
  </p>
<?php endif; ?>
