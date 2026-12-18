<?php
$appJsPath = dirname(__DIR__, 2) . '/assets/js/app.js';
$appJsVersion = is_file($appJsPath) ? (string) filemtime($appJsPath) : '1';
?>
<script src="<?= htmlspecialchars(BASE_URL . '/assets/js/app.js?v=' . $appJsVersion, ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php if (isset($extraScripts)): ?>
    <?php foreach ((array) $extraScripts as $extraScript): ?>
        <?php
        $rel = ltrim((string) $extraScript, '/');
        $full = dirname(__DIR__, 2) . '/' . $rel;
        $ver = is_file($full) ? (string) filemtime($full) : '1';
        ?>
        <script src="<?= htmlspecialchars(BASE_URL . '/' . $rel . '?v=' . $ver, ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>