<?php if (!empty($extraScripts)): ?>
    <?php foreach ((array) $extraScripts as $extraScript): ?>
        <script src="<?= e(ltrim((string) $extraScript, '/')) ?>" defer></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
