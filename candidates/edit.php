<?php
require_once __DIR__ . '/../auth/auth_check.php';
// Redirect candidates/edit.php?id=x to candidates/add.php?id=x
$id = (int)($_GET['id'] ?? 0);
header("Location: /hrms/candidates/add.php?id=$id"); exit;
