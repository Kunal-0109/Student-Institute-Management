<?php
/**
 * logout.php — Destroys the session and redirects to login.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';

Auth::logout();
Response::redirect('/modules/auth/login.php');
