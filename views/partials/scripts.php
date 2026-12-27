<?php
$scriptRoot = dirname(__DIR__, 2);
$validationPath = $scriptRoot . '/assets/js/validation.js';
$validationVer = is_file($validationPath) ? (string) filemtime($validationPath) : '1';
?>
<script src="<?= htmlspecialchars(BASE_URL . '/assets/js/validation.js?v=' . $validationVer, ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php if (isset($extraScripts)): ?>
    <?php foreach ((array) $extraScripts as $extraScript): ?>
        <?php
        $relScript = ltrim((string) $extraScript, '/');
        $fullScript = $scriptRoot . '/' . $relScript;
        $scriptVer = is_file($fullScript) ? (string) filemtime($fullScript) : '1';
        ?>
        <script src="<?= htmlspecialchars(BASE_URL . '/' . $relScript . '?v=' . $scriptVer, ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>