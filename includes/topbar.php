<?php
/**
 * topbar.php — Top navigation bar partial.
 * Expects $pageTitle to be set by including page (used as the heading context).
 */
$initials = '';
foreach (explode(' ', (string) Auth::name()) as $part) {
    $initials .= mb_strtoupper(mb_substr($part, 0, 1));
}
$initials = mb_substr($initials, 0, 2);
?>

<header class="topbar">
  <div class="topbar-left">
    <button class="sidebar-toggle" aria-label="Toggle menu">☰</button>
    <div class="topbar-search">
      <span>🔍</span>
      <input type="text" id="globalSearchInput" placeholder="Quick search...">
      <div id="globalSearchResults" class="dropdown-menu-custom" style="position:absolute;top:120%;left:0;right:0;width:auto;min-width:280px;"></div>
    </div>
  </div>

  <div class="topbar-right">
    <button class="topbar-icon-btn" data-dropdown-toggle="notifMenu" title="Notifications">
      🔔
      <span class="badge-dot" id="notifDot" style="display:none;"></span>
    </button>
    <div class="dropdown-menu-custom" id="notifMenu" style="width:300px;">
      <div style="padding:.5rem .7rem;font-weight:600;font-size:.82rem;">Notifications</div>
      <hr>
      <div id="notifList" style="max-height:260px;overflow-y:auto;font-size:.8rem;color:var(--text-secondary);padding:.5rem .7rem;">
        Loading...
      </div>
    </div>

    <div class="user-chip" data-dropdown-toggle="userMenu">
      <div class="avatar"><?= Validator::escape($initials) ?></div>
      <div class="meta">
        <span class="name"><?= Validator::escape((string) Auth::name()) ?></span>
        <span class="role"><?= Validator::escape((string) Auth::role()) ?></span>
      </div>
      <div class="dropdown-menu-custom" id="userMenu">
        <a href="<?= BASE_URL ?>/modules/shared/profile.php">👤 My Profile</a>
        <a href="<?= BASE_URL ?>/modules/shared/change_password.php">🔒 Change Password</a>
        <hr>
        <a href="<?= BASE_URL ?>/modules/auth/logout.php" style="color:var(--danger);">🚪 Logout</a>
      </div>
    </div>
  </div>
</header>
