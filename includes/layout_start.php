<?php
/**
 * layout_start.php
 * ------------------------------------------------------------
 * Include this AFTER setting $pageTitle and $activePage, and AFTER any
 * Auth::requireRole() guard + data-fetching code in the page controller.
 * It renders <head>, opens the app shell, and renders sidebar + topbar.
 *
 * Pair with layout_end.php to close the shell and include JS.
 */
require __DIR__ . '/head.php';
?>
<body>
<div class="app-shell">
  <?php require __DIR__ . '/sidebar.php'; ?>
  <div class="main-content">
    <?php require __DIR__ . '/topbar.php'; ?>
    <main class="page-content">
      <?= Flash::render() ?>
