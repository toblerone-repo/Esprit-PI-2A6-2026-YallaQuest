<?php if (($currentPage ?? '') === 'guildes-decouvrir'): // Introduction des guildes : seulement le mouvement (apparitions, profondeur). ?>
<?php foreach (['lib/gsap/gsap.min.js', 'lib/gsap/ScrollTrigger.min.js', 'lib/lenis/lenis.min.js', 'js/guildes-decouvrir.js'] as $script): ?>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../<?= $script ?>?v=<?= (int) @filemtime(__DIR__ . '/../../' . $script) ?>"></script>
<?php endforeach; ?>
<?php return; endif; ?>
<?php if (($currentPage ?? '') === 'accueil'): // L'accueil n'utilise aucun script des modules : seulement le mouvement et les onglets. ?>
<?php foreach (['lib/gsap/gsap.min.js', 'lib/gsap/ScrollTrigger.min.js', 'lib/lenis/lenis.min.js', 'js/accueil.js'] as $script): ?>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../<?= $script ?>?v=<?= (int) @filemtime(__DIR__ . '/../../' . $script) ?>"></script>
<?php endforeach; ?>
<?php return; endif; ?>
<!-- Template & Custom Javascript -->
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/spinner.js"></script>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/quetes.js"></script>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/profil.js"></script>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/communaute-validation.js"></script>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/front-objectifs.js?v=<?= (int) filemtime(__DIR__ . '/../../js/front-objectifs.js') ?>"></script>
