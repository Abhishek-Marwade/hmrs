<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$db->prepare("DELETE FROM candidates WHERE id=?")->execute([$id]);
flashSet('success','Candidate removed.');
header('Location: /hrms/candidates/index.php'); exit;
