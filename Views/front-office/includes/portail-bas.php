<?php
/* Portail : fin commune (voir includes/portail-haut.php).
   $portailScripts (facultatif) : scripts propres à la page, chemins relatifs à Views/front-office/pages. */
$h ??= static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
                <p class="yq-p-legal">En continuant, tu acceptes les conditions · confidentialité</p>
            </div>
        </div>
    </main>
<?php include_once __DIR__ . '/footer.php'; ?>
<script nonce="<?= $h($cspNonce ?? '') ?>" src="../../js/portail-auth.js?v=<?= (int) @filemtime(__DIR__ . '/../../js/portail-auth.js') ?>"></script>
<?php foreach ($portailScripts ?? [] as $portailScript): ?>
<script nonce="<?= $h($cspNonce ?? '') ?>" src="<?= $h($portailScript) ?>?v=<?= (int) @filemtime(__DIR__ . '/../pages/' . $portailScript) ?>"></script>
<?php endforeach; ?>
</body>
</html>
