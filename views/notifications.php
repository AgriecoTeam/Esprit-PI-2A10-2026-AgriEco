<link rel="stylesheet" href="public/css/dons.css?v=3">

<section class="container section module-dons">

<div class="card">
    <div class="dons-entete">
        <div>
            <h2>Mes notifications</h2>
            <p class="intro"><?= htmlspecialchars((string) $nbNotifications) ?> non lue(s)</p>
        </div>
        <?php if ($nbNotifications > 0) { ?>
            <form method="post" action="index.php?action=notifications">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <button type="submit" class="btn btn-outline btn-sm">Tout marquer comme lu</button>
            </form>
        <?php } ?>
    </div>

    <?php if (empty($notifications)) { ?>
        <p>Vous n'avez aucune notification.</p>
    <?php } else { ?>
        <?php foreach ($notifications as $notification) { ?>
            <div class="notification <?= (int) $notification['lue'] === 0 ? 'notification-non-lue' : '' ?>">
                <div>
                    <div><?= htmlspecialchars($notification['message']) ?></div>
                    <div class="aide"><?= htmlspecialchars(date('d/m/Y à H:i', strtotime($notification['date_creation']))) ?></div>
                </div>
                <form method="post" action="index.php?action=notification_ouvrir">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="id_notification" value="<?= htmlspecialchars((string) $notification['id']) ?>">
                    <button type="submit" class="btn btn-primary btn-sm">Voir</button>
                </form>
            </div>
        <?php } ?>
    <?php } ?>
</div>

</section>
