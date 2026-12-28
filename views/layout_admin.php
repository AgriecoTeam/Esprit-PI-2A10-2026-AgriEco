<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/AdminSchema.php';
require_once __DIR__ . '/../models/AdminDashboard.php';

$esc ??= static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$boAction = (string) ($_GET['action'] ?? '');
$boName   = (string) ($_SESSION['username'] ?? 'Admin');
$boInit   = mb_strtoupper(mb_substr($boName, 0, 2, 'UTF-8'), 'UTF-8');

if (!isset($boBadges)) {
    try {
        $boBadges = AdminDashboard::shellBadges();
    } catch (Throwable $e) {
        $boBadges = ['moderation' => 0, 'today' => 0, 'payments' => 0, 'seats_total' => 0, 'seats_filled' => 0, 'fill_pct' => 0];
    }
}

$boContentModPending = 0;
$boReportsPending = 0;
try {
    $boDb = Database::getConnexion();
    $boContentModPending = (int) $boDb->query("SELECT COUNT(*) FROM pending_moderation WHERE status = 'pending'")->fetchColumn();
    $boReportsPending = (int) $boDb->query("SELECT COUNT(*) FROM reports WHERE is_spam = 0 AND status IN ('pending','under_review')")->fetchColumn();
} catch (Throwable $e) {
    $boContentModPending = 0;
    $boReportsPending = 0;
}

$boItems = [
    ['icon' => 'home',    'label' => 'Overview',    'route' => 'admin',               'match' => ['admin'],               'exact' => true,  'badge' => 0],
    ['icon' => 'cal',     'label' => 'Calendar',    'route' => 'admin_calendar',      'match' => ['admin_calendar'],      'exact' => false, 'badge' => (int) $boBadges['today']],
    ['icon' => 'dollar',  'label' => 'Money',       'route' => 'admin_money',         'match' => ['admin_money'],         'exact' => false, 'badge' => (int) $boBadges['payments']],
    ['icon' => 'users',   'label' => 'Users',       'route' => 'users',               'match' => ['users'],               'exact' => false, 'badge' => 0],
    ['icon' => 'shield',  'label' => 'Events Mod',  'route' => 'admin_events',        'match' => ['admin_event'],         'exact' => false, 'badge' => (int) $boBadges['moderation']],
    ['icon' => 'msg',     'label' => 'Social Mod',  'route' => 'admin_moderation',    'match' => ['admin_moderation', 'moderation_'], 'exact' => false, 'badge' => $boContentModPending],
    ['icon' => 'flag',    'label' => 'Reports',     'route' => 'admin_reports',       'match' => ['admin_reports', 'report_'],          'exact' => false, 'badge' => $boReportsPending],
    ['icon' => 'leaf',    'label' => 'Farms',       'route' => 'admin_exploitations', 'match' => ['admin_exploitation'],  'exact' => false, 'badge' => 0],
    ['icon' => 'check',   'label' => 'Parcels',     'route' => 'admin_parcelles',     'match' => ['admin_parcelle'],      'exact' => false, 'badge' => 0],
    ['icon' => 'leaf',   'label' => 'Anti-gaspillage', 'route' => 'admin_dons', 'match' => ['admin_don'],   'exact' => false, 'badge' => 0],
];
$boSearchRoute = 'users';

$boCrumb = 'Back office';
foreach ($boItems as $i => $n) {
    $on = false;
    foreach ($n['match'] as $m) {
        if ($n['exact'] ? $boAction === $m : str_starts_with($boAction, $m)) {
            $on = true;
            break;
        }
    }
    $boItems[$i]['on']   = $on;
    $boItems[$i]['href'] = 'index.php?action=' . $n['route'];
    if ($on) {
        $boCrumb = $n['label'];
    }
}

$boFlash = $flash ?? ($_SESSION['flash'] ?? null);
unset($_SESSION['flash']);

$tokensPath = dirname(__DIR__) . '/assets/css/tokens.css';
$stylePath  = dirname(__DIR__) . '/assets/css/style.css';
$tokensVer  = is_file($tokensPath) ? (string) filemtime($tokensPath) : '1';
$styleVer   = is_file($stylePath) ? (string) filemtime($stylePath) : '1';
$totalAlerts = (int) $boBadges['moderation'] + $boContentModPending + $boReportsPending;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $esc($pageTitle ?? $boCrumb) ?> · AgriEco</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%233E8E5A' d='M20 4C10 4 4 9 4 15c0 2 1 4 3 5 0-5 3-9 9-11-4 3-6 6-6.5 11C15 20 20 15 20 4z'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Serif&amp;family=Inter+Tight:wght@400;500;600&amp;display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $esc(BASE_URL . '/assets/css/tokens.css?v=' . $tokensVer) ?>">
<link rel="stylesheet" href="<?= $esc(BASE_URL . '/assets/css/style.css?v=' . $styleVer) ?>">
</head>
<body id="top" class="bo back-office">

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="home" viewBox="0 0 24 24"><path d="M3 10l9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></symbol>
  <symbol id="cal" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="3"/><path d="M8 2v4M16 2v4M3 10h18"/></symbol>
  <symbol id="users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.5 3.3-5.5 6.5-5.5s5.9 2 6.5 5.5M16 4.5a3.5 3.5 0 0 1 0 7M18.5 14.8c1.7.7 2.7 2.4 3 5.2"/></symbol>
  <symbol id="shield" viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/></symbol>
  <symbol id="msg" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></symbol>
  <symbol id="flag" viewBox="0 0 24 24"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><path d="M4 22v-7"/></symbol>
  <symbol id="dollar" viewBox="0 0 24 24"><path d="M12 2v20M17 6.5C16 5 14.2 4.5 12 4.5c-2.8 0-4.5 1.3-4.5 3.2 0 4.5 9 2.3 9 6.8 0 2-1.9 3.5-4.5 3.5-2.2 0-4.2-.7-5.2-2.3"/></symbol>
  <symbol id="check" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="4"/><path d="m8 12 3 3 5-6"/></symbol>
  <symbol id="search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></symbol>
  <symbol id="bell" viewBox="0 0 24 24"><path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/></symbol>
  <symbol id="left" viewBox="0 0 24 24"><path d="m15 6-6 6 6 6"/></symbol>
  <symbol id="right" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></symbol>
  <symbol id="trend" viewBox="0 0 24 24"><path d="m3 17 6-6 4 4 8-8"/></symbol>
  <symbol id="leaf" viewBox="0 0 24 24"><path d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15"/><path d="M5 19c3-5 6-8 11-11"/></symbol>
  <symbol id="front" viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6"/><path d="M10 14 21 3"/></symbol>
  <symbol id="logout" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></symbol>
</svg>

<div class="app" id="app">
  <script src="<?= $esc(BASE_URL . '/assets/js/admin-init.js') ?>"></script>

  <aside class="side"><div class="side-in">
    <div class="brand">
      <div class="logo"><svg class="i"><use href="#leaf"/></svg></div>
      <div class="brand-text"><b>AgriEco</b><small>Control centre</small></div>
      <button class="collapse" id="collapse" type="button" aria-label="Collapse sidebar"><svg class="i"><use href="#left"/></svg></button>
    </div>
    <button class="sb-search" id="bo-focus-search" type="button"><svg class="i"><use href="#search"/></svg>Search<kbd>Ctrl K</kbd></button>
    <nav aria-label="Back office">
      <?php foreach ($boItems as $n): ?>
        <a class="nav<?= $n['on'] ? ' on' : '' ?>" href="<?= $esc($n['href']) ?>"<?= $n['on'] ? ' aria-current="page"' : '' ?>>
          <svg class="i"><use href="#<?= $esc($n['icon']) ?>"/></svg><span class="lbl"><?= $esc($n['label']) ?></span>
          <?php if ($n['badge'] > 0): ?><span class="badge"><?= (int) $n['badge'] ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="plan">
      <div class="ring" style="--p:<?= (int) $boBadges['fill_pct'] ?>"></div>
      <div><b>Seats filled</b><small><?= (int) $boBadges['seats_filled'] ?> of <?= (int) $boBadges['seats_total'] ?> · upcoming events</small></div>
    </div>
  </div></aside>

  <main>
    <header class="top">
      <div class="crumb">AgriEco &nbsp;›&nbsp; <b id="crumb"><?= $esc($boCrumb) ?></b></div>
      <form class="search" method="get" action="index.php" role="search" novalidate>
        <input type="hidden" name="action" value="<?= $esc($boSearchRoute) ?>">
        <svg class="i"><use href="#search"/></svg>
        <input type="search" name="search" id="bo-q" placeholder="Search users…" autocomplete="off" aria-label="Search users">
        <kbd>Ctrl K</kbd>
      </form>
      <div class="pill"><span class="live"></span><span id="clock"></span></div>
      <a class="icon-btn" href="index.php?action=feed" title="Social Feed" aria-label="Social Feed">
        <svg class="i"><use href="#msg"/></svg>
      </a>
      <a class="icon-btn" href="index.php?action=home" title="Front Office" aria-label="Front Office">
        <svg class="i"><use href="#front"/></svg>
      </a>
      <a class="icon-btn" href="index.php?action=<?= $boContentModPending > 0 ? 'admin_moderation' : ($boReportsPending > 0 ? 'admin_reports' : 'admin_events') ?>" title="Moderation queues" aria-label="Moderation queues">
        <svg class="i"><use href="#bell"/></svg><?php if ($totalAlerts > 0): ?><span class="dot-gold"></span><?php endif; ?>
      </a>
      <form method="post" action="<?= $esc(BASE_URL . '/index.php?action=logout') ?>" style="margin:0" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
        <button type="submit" class="icon-btn" title="Log out" aria-label="Log out">
          <svg class="i"><use href="#logout"/></svg>
        </button>
      </form>
      <div class="avatar" title="<?= $esc($boName) ?>"><?= $esc($boInit) ?></div>
    </header>

    <?php if (!empty($boFlash['message'])): ?>
      <div class="flash <?= $esc($boFlash['type'] ?? 'info') ?>" role="status"><?= $esc($boFlash['message']) ?></div>
    <?php endif; ?>

    <div class="view enter" id="bo-view"><?= $content ?? '' ?></div>
  </main>
</div>

<script src="<?= $esc(BASE_URL . '/assets/js/admin-shell.js') ?>" defer></script>
<?php
require __DIR__ . '/partials/delete_modal.php';
require __DIR__ . '/partials/scripts.php';
