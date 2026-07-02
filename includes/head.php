<?php
/**
 * head.php — <head> partial shared by all pages.
 * Expects $pageTitle to be set by the including page.
 */
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= Validator::escape($pageTitle) ?> | <?= Validator::escape(APP_NAME) ?></title>
<meta name="csrf-token" content="<?= Validator::escape(Csrf::token()) ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🎓</text></svg>">
</head>
