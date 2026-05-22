<?php
require_once __DIR__ . '/../lib/layout.php';
start_session('v1');
$_SESSION = [];
session_destroy();
header('Location: /v1/login.php');
