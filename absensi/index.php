<?php
require __DIR__ . '/inc/bootstrap.php';
$u = auth_user();
redirect($u ? home_for($u['role']) : 'login.php');
