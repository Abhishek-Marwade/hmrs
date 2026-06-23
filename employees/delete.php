<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM employees WHERE id=?");
$stmt->execute([$id]);
$emp = $stmt->fetch();

if ($emp) {
    // Delete user account too
    if ($emp['user_id']) {
        $db->prepare("DELETE FROM users WHERE id=?")->execute([$emp['user_id']]);
    }
    $db->prepare("DELETE FROM employees WHERE id=?")->execute([$id]);
    flashSet('success', "Employee deleted.");
} else {
    flashSet('error', "Employee not found.");
}
header('Location: /hrms/employees/index.php');
exit;
