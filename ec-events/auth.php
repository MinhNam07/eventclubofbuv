<?php
require_once __DIR__ . '/helpers.php';

if (empty($_SESSION['user_id'])) {
    redirect('login.php');
}

$uid = (int) $_SESSION['user_id'];
