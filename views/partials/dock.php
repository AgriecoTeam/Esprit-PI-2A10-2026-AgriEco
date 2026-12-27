<?php
$dockEsc      = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$dockAction   = (string) ($_GET['action'] ?? 'home');
$dockUserId   = (int) ($_SESSION['user_id'] ?? 0);
$dockUser     = (string) ($_SESSION['username'] ?? '');
$dockRole     = (string) ($_SESSION['role'] ?? '');
$dockLoggedIn = $dockUserId > 0 && $dockUser !== '';
$dockInitials = $dockLoggedIn ? mb_strtoupper(mb_substr($dockUser, 0, 2, 'UTF-8'), 'UTF-8') : 'AE';

$dockRoleLabels = [
    'agriculteur' => 'Farmer',
    'client'      => 'Client',
    'association' => 'Association',
    'admin'       => 'Administrator',
];
$dockRoleLabel = $dockRoleLabels[$dockRole] ?? 'Member';

$dockProductActions = ['products', 'produit_list', 'product_show', 'produit_voir', 'product_create', 'produit_add', 'product_edit', 'produit_edit'];
$dockCategoryActions = ['categories', 'catalogue'];
?>
<aside class="ae-dock" id="ae-dock" data-events-url="<?= BASE_URL ?>/index.php?action=events" aria-label="AgriEco navigation dock">
  <div class="ae-dock-shell">
    <div class="ae-dock-main">
      <div class="ae-dock-head">
        <button type="button" class="ae-dock-item ae-dock-logo" id="ae-dock-toggle"
                data-label="Expand" data-kbd="Ctrl B" aria-expanded="false" aria-label="Toggle sidebar">
          <svg class="ae-morph-svg" viewBox="0 0 24 24" aria-hidden="true">
            <path class="m-leaf-a" pathLength="1" d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15"/>
            <path class="m-leaf-b" pathLength="1" d="M5 19c3-5 6-8 11-11"/>
            <rect class="m-panel-box" pathLength="1" x="3.5" y="4.5" width="17" height="15" rx="3"/>
            <path class="m-panel-div" pathLength="1" d="M9.5 4.5v15"/>
            <path class="m-panel-chev" pathLength="1" d="m13 9.5 3 2.5-3 2.5"/>
          </svg>
        </button>
        <div class="ae-dock-brand ae-fade">
          <b>AgriEco</b>
          <small>Front Office</small>
        </div>
        <button type="button" class="ae-dock-collapse ae-fade" id="ae-dock-collapse" aria-label="Collapse sidebar">
          <svg viewBox="0 0 24 24"><path d="m15 6-6 6 6 6"/></svg>
        </button>
      </div>

      <button type="button" class="ae-dock-item ae-dock-search" id="ae-dock-search"
              data-label="Search events" data-kbd="Ctrl K">
        <span class="ae-dock-ic"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></span>
        <span class="ae-dock-lbl ae-fade">Search…</span>
        <kbd class="ae-dock-kbd ae-fade">Ctrl K</kbd>
      </button>

      <nav class="ae-dock-nav" aria-label="Quick navigation">
        <a class="ae-dock-item<?= $dockAction === 'home' ? ' is-active' : '' ?>"
           href="<?= BASE_URL ?>/index.php?action=home" data-label="Home">
          <span class="ae-dock-ic"><svg viewBox="0 0 24 24"><path d="M3 10l9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg></span>
          <span class="ae-dock-lbl ae-fade">Home</span>
        </a>

        <a class="ae-dock-item<?= in_array($dockAction, $dockProductActions, true) ? ' is-active' : '' ?>"
           href="<?= BASE_URL ?>/index.php?action=products" data-label="Products">
          <span class="ae-dock-ic"><svg viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg></span>
          <span class="ae-dock-lbl ae-fade">Products</span>
        </a>

        <a class="ae-dock-item<?= in_array($dockAction, $dockCategoryActions, true) ? ' is-active' : '' ?>"
           href="<?= BASE_URL ?>/index.php?action=categories" data-label="Categories">
          <span class="ae-dock-ic"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg></span>
          <span class="ae-dock-lbl ae-fade">Categories</span>
        </a>

        <a class="ae-dock-item<?= in_array($dockAction, ['events', 'events_show'], true) ? ' is-active' : '' ?>"
           href="<?= BASE_URL ?>/index.php?action=events" data-label="Events">
          <span class="ae-dock-ic"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="3"/><path d="M8 2v4M16 2v4M3 10h18"/></svg></span>
          <span class="ae-dock-lbl ae-fade">Events</span>
        </a>

        <a class="ae-dock-item<?= $dockAction === 'events_archive' ? ' is-active' : '' ?>"
           href="<?= BASE_URL ?>/index.php?action=events_archive" data-label="Past Events">
          <span class="ae-dock-ic"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
          <span class="ae-dock-lbl ae-fade">Past Events</span>
        </a>

        <?php if ($dockLoggedIn): ?>
          <a class="ae-dock-item<?= $dockAction === 'my_registrations' ? ' is-active' : '' ?>"
             href="<?= BASE_URL ?>/index.php?action=my_registrations" data-label="My Registrations">
            <span class="ae-dock-ic"><svg viewBox="0 0 24 24"><path d="M9 11l3 3 8-8"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span>
            <span class="ae-dock-lbl ae-fade">My Registrations</span>
          </a>

          <?php if ($dockRole === 'agriculteur'): ?>
            <a class="ae-dock-item<?= str_starts_with($dockAction, 'exploitation_') || str_starts_with($dockAction, 'parcelle_') ? ' is-active' : '' ?>"
               href="<?= BASE_URL ?>/index.php?action=exploitation_list" data-label="My Farms">
              <span class="ae-dock-ic"><svg viewBox="0 0 24 24"><path d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15"/><path d="M5 19c3-5 6-8 11-11"/></svg></span>
              <span class="ae-dock-lbl ae-fade">My Farms</span>
            </a>
            <a class="ae-dock-item<?= $dockAction === 'my_events' ? ' is-active' : '' ?>"
               href="<?= BASE_URL ?>/index.php?action=my_events" data-label="My Events">
              <span class="ae-dock-ic"><svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h10"/></svg></span>
              <span class="ae-dock-lbl ae-fade">My Events</span>
            </a>
          <?php endif; ?>

          <?php if ($dockRole === 'agriculteur'): ?>
            <a class="ae-dock-item<?= $dockAction === 'don_suivi' ? ' is-active' : '' ?>"
               href="<?= BASE_URL ?>/index.php?action=don_suivi" data-label="Mes dons">
              <span class="ae-dock-ic"><svg viewBox="0 0 24 24"><path d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15"/><path d="M5 19c3-5 6-8 11-11"/></svg></span>
              <span class="ae-dock-lbl ae-fade">Mes dons</span>
            </a>
          <?php elseif ($dockRole === 'association'): ?>
            <a class="ae-dock-item<?= $dockAction === 'don_list' ? ' is-active' : '' ?>"
               href="<?= BASE_URL ?>/index.php?action=don_list" data-label="Dons disponibles">
              <span class="ae-dock-ic"><svg viewBox="0 0 24 24"><path d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15"/><path d="M5 19c3-5 6-8 11-11"/></svg></span>
              <span class="ae-dock-lbl ae-fade">Dons disponibles</span>
            </a>
            <a class="ae-dock-item<?= $dockAction === 'don_mes_demandes' ? ' is-active' : '' ?>"
               href="<?= BASE_URL ?>/index.php?action=don_mes_demandes" data-label="Mes demandes">
              <span class="ae-dock-ic"><svg viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11"/><path d="M4 6h.01M4 12h.01M4 18h.01"/></svg></span>
              <span class="ae-dock-lbl ae-fade">Mes demandes</span>
            </a>
          <?php endif; ?>

          <a class="ae-dock-item<?= $dockAction === 'dashboard' ? ' is-active' : '' ?>"
             href="<?= BASE_URL ?>/index.php?action=dashboard" data-label="Dashboard">
            <span class="ae-dock-ic"><svg viewBox="0 0 24 24"><path d="m3 17 6-6 4 4 8-8"/></svg></span>
            <span class="ae-dock-lbl ae-fade">Dashboard</span>
          </a>
        <?php endif; ?>
      </nav>

      <?php if ($dockRole === 'admin'): ?>
        <a class="ae-dock-item ae-dock-promo" href="<?= BASE_URL ?>/index.php?action=admin" data-label="Back Office">
          <span class="ae-dock-ic ae-dock-ring">
            <svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/></svg>
          </span>
          <span class="ae-dock-promo-txt ae-fade">
            <b>Back Office</b>
            <small>Admin panel</small>
          </span>
          <span class="ae-dock-promo-btn ae-fade">Open</span>
        </a>
      <?php elseif (!$dockLoggedIn): ?>
        <a class="ae-dock-item ae-dock-promo" href="<?= BASE_URL ?>/index.php?action=register" data-label="Create Account">
          <span class="ae-dock-ic ae-dock-ring">
            <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
          </span>
          <span class="ae-dock-promo-txt ae-fade">
            <b>Join AgriEco</b>
            <small>Create account</small>
          </span>
          <span class="ae-dock-promo-btn ae-fade">Start</span>
        </a>
      <?php endif; ?>

      <a class="ae-dock-item ae-dock-profile"
         href="<?= BASE_URL ?>/index.php?action=<?= $dockLoggedIn ? 'dashboard' : 'login' ?>"
         data-label="<?= $dockLoggedIn ? $dockEsc($dockUser) : 'Log in' ?>">
        <span class="ae-dock-ic ae-dock-avatar">
          <?php if ($dockLoggedIn): ?>
            <span><?= $dockEsc($dockInitials) ?></span>
            <i class="ae-dock-status"></i>
          <?php else: ?>
            <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.5-4 5-6 8-6s6.5 2 8 6"/></svg>
          <?php endif; ?>
        </span>
        <span class="ae-dock-user ae-fade">
          <b><?= $dockLoggedIn ? $dockEsc($dockUser) : 'Log in' ?></b>
          <small><?= $dockLoggedIn ? $dockEsc($dockRoleLabel) : 'Member access' ?></small>
        </span>
      </a>
    </div>

    <!-- Connected right-edge quick rail (visible when expanded) -->
    <div class="ae-dock-rail" aria-label="Context actions">
      <a class="ae-rail-btn is-primary" href="<?= BASE_URL ?>/index.php?action=<?= $dockRole === 'agriculteur' ? 'product_create' : 'products' ?>" title="Add Product / Browse">
        <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
      </a>
      <button type="button" class="ae-rail-btn" id="ae-rail-refresh" title="Refresh feed">
        <svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg>
      </button>
      <button type="button" class="ae-rail-btn" id="ae-rail-share" title="Copy page link">
        <svg viewBox="0 0 24 24"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/></svg>
      </button>
      <span class="ae-rail-tag"><?= strtoupper($dockEsc($dockAction)) ?></span>
    </div>
  </div>

  <span class="ae-dock-tip" id="ae-dock-tip" aria-hidden="true"></span>
</aside>
<script src="<?= BASE_URL ?>/assets/js/dock.js" defer></script>