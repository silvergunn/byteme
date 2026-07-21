<?php
require_once __DIR__ . '/../includes/auth.php';
dg_start_session();
unset($_SESSION['user_id']);
unset($_SESSION['user']);
unset($_SESSION['user_email']);
unset($_SESSION['is_admin']);
unset($_SESSION['cart']);
session_regenerate_id(true);
header('Location: ../index.php');
exit;
