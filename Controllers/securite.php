<?php
// En-têtes HTTP de sécurité (Houssem), déplacés d'index.php pour couvrir aussi les pages ouvertes directement.
// Inclus par AuthController.php : $cspNonce est globale, les pages la reprennent avec « $cspNonce ?? ... ».
declare(strict_types=1);

$cspNonce = $GLOBALS['cspNonce'] = bin2hex(random_bytes(16));
if (!headers_sent()) {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // Totems 3D (model-viewer) : blob: pour les textures du fichier .glb, 'wasm-unsafe-eval' pour son décodeur WebAssembly.
    // Rituels (Darine) : TensorFlow.js (MoveNet) a besoin de 'unsafe-eval' ; autorisé sur cette seule page.
    $cspEval = basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'rituel.php' ? " 'unsafe-eval'" : '';
    header("Content-Security-Policy: default-src 'self'; script-src 'self'$cspEval 'wasm-unsafe-eval' 'nonce-$cspNonce' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://code.jquery.com; script-src-attr 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; font-src 'self' data: https://fonts.gstatic.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; img-src 'self' data: blob: https:; connect-src 'self' blob:; object-src 'none'; base-uri 'self'; frame-ancestors 'none'");
}
