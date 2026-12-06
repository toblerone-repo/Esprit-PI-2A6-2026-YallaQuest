<?php
// Guildes · aides d'affichage des vues : échappement, champs de formulaire, dates. Aucune donnée n'est lue ici.
if (!isset($page)) { http_response_code(404); exit; }
$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

// Valeur d'un champ : saisie précédente si ce formulaire a échoué, sinon la valeur par défaut.
$val = static function (string $form, string $champ, $defaut = '') use ($ancien, $e): string {
    $v = ($ancien['form'] ?? '') === $form && is_string($ancien[$champ] ?? null) ? $ancien[$champ] : $defaut;
    return $e($v);
};
$champsForm = static function (string $form, string $action) use ($e, $csrfToken): void {
    echo '<input type="hidden" name="csrf_token" value="' . $e($csrfToken) . '"><input type="hidden" name="form" value="' . $e($form) . '"><input type="hidden" name="action" value="' . $e($action) . '">';
};
$dateHeureFr = static fn (?string $d): string => $d ? GuildeC::dateFr($d) . ' à ' . substr($d, 11, 5) : '';
$jsonMetier = static fn ($v): string => json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
