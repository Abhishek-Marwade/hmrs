<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$check = $db->prepare("SELECT COUNT(*) FROM employees WHERE department_id=?"); $check->execute([$id]);
if($check->fetchColumn() > 0){ flashSet('error','Cannot delete: department has employees.'); }
else { $db->prepare("DELETE FROM departments WHERE id=?")->execute([$id]); flashSet('success','Department deleted.'); }
header('Location: /hrms/departments/index.php'); exit;
