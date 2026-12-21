<?php
// Darine : barre de recherche commune aux listes Compétences, Totems et Rituels (back-office)
/* La page définit, avant l'include :
     $recherche = [
       'q'           => texte cherché (déjà lu dans $_GET),
       'placeholder' => texte d'aide du champ,
       'nb'          => nombre de résultats affichés,
       'total'       => nombre total d'éléments, sans recherche ni filtre,
       'noms'        => ['compétence', 'compétences'] : singulier et pluriel pour « 3 résultats sur 5 compétences »,
       'filtres'     => listes déroulantes, comme sur les pages Aventuriers et Quêtes :
                        [['nom' => 'totem', 'libelle' => 'Totem', 'tous' => 'Tous', 'options' => [valeur => texte], 'valeur' => valeur choisie], …],
     ];
   Le formulaire est en GET : l'adresse garde la recherche et les filtres (on peut la recharger ou la partager). */
if (!isset($recherche)) {   // ouvert directement dans le navigateur : ce n'est pas une page
    http_response_code(404);
    exit;
}
$rq = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$rechercheFiltres = $recherche['filtres'] ?? [];
$rechercheActive = $recherche['q'] !== ''
    || array_filter($rechercheFiltres, fn($f) => (string) $f['valeur'] !== '') !== [];
$rechercheTotal = (int) ($recherche['total'] ?? $recherche['nb']);
[$rechercheNom, $rechercheNoms] = $recherche['noms'] ?? ['élément', 'éléments'];
?>
<form method="GET" class="recherche-admin" role="search">
  <div class="recherche-admin-champ recherche-admin-texte">
    <label for="recherche-q">Rechercher</label>
    <input type="search" id="recherche-q" name="q" maxlength="100" value="<?= $rq($recherche['q']) ?>" placeholder="<?= $rq($recherche['placeholder']) ?>">
  </div>

  <?php foreach ($rechercheFiltres as $filtre): ?>
    <div class="recherche-admin-champ">
      <label for="recherche-<?= $rq($filtre['nom']) ?>"><?= $rq($filtre['libelle']) ?></label>
      <select id="recherche-<?= $rq($filtre['nom']) ?>" name="<?= $rq($filtre['nom']) ?>">
        <option value=""><?= $rq($filtre['tous']) ?></option>
        <?php foreach ($filtre['options'] as $valeur => $texte): ?>
          <option value="<?= $rq($valeur) ?>"<?= (string) $valeur === (string) $filtre['valeur'] ? ' selected' : '' ?>><?= $rq($texte) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  <?php endforeach; ?>

  <div class="recherche-admin-boutons">
    <button type="submit" class="competences-admin-bouton competences-admin-bouton-principal">Rechercher</button>
    <?php if ($rechercheActive): ?>
      <a class="competences-admin-bouton" href="?">Réinitialiser</a>
    <?php endif; ?>
  </div>
</form>

<!-- Toujours affiché, comme sur la page Aventuriers : « 2 résultats sur 5 totems » -->
<p class="recherche-admin-resultat" role="status">
  <?= (int) $recherche['nb'] ?> résultat<?= $recherche['nb'] > 1 ? 's' : '' ?>
  sur <?= $rechercheTotal ?> <?= $rq($rechercheTotal > 1 ? $rechercheNoms : $rechercheNom) ?>
  <?php if ($recherche['q'] !== ''): ?> pour « <?= $rq($recherche['q']) ?> »<?php endif; ?>
</p>
