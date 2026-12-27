<?php
$validationPath = dirname(__DIR__, 2) . '/assets/js/validation.js';
$validationVersion = is_file($validationPath) ? (string) filemtime($validationPath) : '1';
$appJsPath = dirname(__DIR__, 2) . '/assets/js/app.js';
$appJsVersion = is_file($appJsPath) ? (string) filemtime($appJsPath) : '1';
?>
<script src="<?= htmlspecialchars(BASE_URL . '/assets/js/app.js?v=' . $appJsVersion, ENT_QUOTES, 'UTF-8') ?>" defer></script>
<script src="<?= htmlspecialchars(BASE_URL . '/assets/js/validation.js?v=' . $validationVersion, ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php if (isset($extraScripts)): ?>
    <?php foreach ((array) $extraScripts as $extraScript): ?>
        <?php
        $relScript = ltrim((string) $extraScript, '/');
        $absScript = dirname(__DIR__, 2) . '/' . $relScript;
        $scriptVer = is_file($absScript) ? (string) filemtime($absScript) : '1';
        ?>
        <script src="<?= htmlspecialchars(BASE_URL . '/' . $relScript . '?v=' . $scriptVer, ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>