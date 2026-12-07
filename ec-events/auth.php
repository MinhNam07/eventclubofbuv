<?php
// Include at the top of every page that needs a logged-in member.
require_once __DIR__ . '/helpers.php';

if (empty($_SESSION['user_id'])) {
    redirect('login.php');
}

$uid = (int) $_SESSION['user_id'];
