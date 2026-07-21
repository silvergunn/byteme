<?php
require_once __DIR__ . '/includes/auth.php';

dg_start_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && dg_csrf_is_valid($_POST['csrf_token'] ?? null)) {
    dg_logout_customer();
    header('Location: index.php');
    exit;
}

if (!dg_customer_is_logged_in()) {
    header('Location: login.php');
    exit;
}

header('Location: account.php');
exit;

