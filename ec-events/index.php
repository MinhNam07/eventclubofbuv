<?php
require_once __DIR__ . '/helpers.php';
redirect(empty($_SESSION['user_id']) ? 'login.php' : 'events.php');
