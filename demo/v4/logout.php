<?php
require_once __DIR__ . '/../lib/layout.php';
start_session('v4');
$_SESSION = [];
session_destroy();
header('Location: /v4/login.php');
