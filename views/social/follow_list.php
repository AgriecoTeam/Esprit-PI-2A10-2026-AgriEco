<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$listTitle = $listTitle ?? 'Users';
$targetUser = $targetUser ?? null;
$users = $users ?? [];
?>
<section class="container section" style="max-width:680px;">
    <?php if ($targetUser): ?>
        <p class="mb-2"><a href="<?= BASE_URL ?>/index.php?action=profile&amp;id=<?= (int) $targetUser->getId() ?>">&larr; Back to <?= $esc($targetUser->getDisplayName()) ?></a></p>
    <?php endif; ?>
    <div class="card">
        <h1><?= $esc($listTitle) ?></h1>
        <?php if (empty($users)): ?>
            <p class="text-muted mb-0">No users to display yet.</p>
        <?php else: ?>
            <ul class="discover-list">
                <?php foreach ($users as $u): ?>
                    <?php
                    $uid = (int) $u['id'];
                    $uname = ($u['full_name'] ?? '') !== '' ? $u['full_name'] : $u['username'];
                    $uAvatar = ($u['avatar'] ?? '') !== '' ? BASE_URL . '/' . ltrim((string) $u['avatar'], '/') : '';
                    $uInit = strtoupper(mb_substr((string) $uname, 0, 1, 'UTF-8'));
                    ?>
                    <li class="discover-item">
                        <a class="discover-user" href="<?= BASE_URL ?>/index.php?action=profile&amp;id=<?= $uid ?>">
                            <?php if ($uAvatar !== ''): ?>
                                <img class="avatar" src="<?= $esc($uAvatar) ?>" alt="<?= $esc($uname) ?>">
                            <?php else: ?>
                                <span class="avatar avatar-fallback"><?= $esc($uInit) ?></span>
                            <?php endif; ?>
                            <div>
                                <strong><?= $esc($uname) ?></strong>
                                <span class="badge badge-role-<?= $esc($u['role']) ?>"><?= $esc($u['role']) ?></span>
                                <div class="text-muted" style="font-size:0.85rem;">@<?= $esc($u['username']) ?><?= !empty($u['location']) ? ' · ' . $esc($u['location']) : '' ?></div>
                            </div>
                        </a>
                        <a class="btn btn-sm btn-secondary" href="<?= BASE_URL ?>/index.php?action=profile&amp;id=<?= $uid ?>">View Profile</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
