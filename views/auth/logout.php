<?php
require_once __DIR__ . '/../../config.php';
$auth->logout();
redirect('/auth/login');
