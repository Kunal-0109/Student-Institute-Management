<?php
/**
 * 403.php — Rendered when Auth::requireRole() blocks an unauthorized
 * access attempt on an HTML (non-AJAX) request.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>403 Forbidden | <?= htmlspecialchars(APP_NAME, ENT_QUOTES) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
  <div class="auth-shell">
    <div class="auth-card text-center">
      <div class="logo-badge">⛔</div>
      <h2>403 — Access Denied</h2>
      <p class="subtitle">You don't have permission to view this page. If you believe this is a mistake, contact your administrator.</p>
      <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary btn-block">Go to Dashboard</a>
    </div>
  </div>
</body>
</html>
