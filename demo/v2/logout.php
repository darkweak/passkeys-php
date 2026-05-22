<?php
require_once __DIR__ . '/../lib/layout.php';
start_session('v2');
$_SESSION = [];
session_destroy();
header('Location: /v2/login.php');
