<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';

$currentUser = null;
if (!empty($_SESSION['user_id'])) {
    $db = getDB();
    $stmt = $db->prepare("SELECT u.*, e.name, e.id as employee_id FROM users u LEFT JOIN employees e ON e.user_id = u.id WHERE u.id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $currentUser = $stmt->fetch();
}

/**
 * Require a specific role (or array of roles). Redirects to login if not authorized.
 */
function requireRole($roles) {
    if (!is_array($roles)) $roles = [$roles];
    if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', $roles)) {
        header('Location: /hrms/auth/login.php');
        exit;
    }
}

/**
 * Require any authenticated session.
 */
function requireAuth() {
    if (empty($_SESSION['user_id'])) {
        header('Location: /hrms/auth/login.php');
        exit;
    }
}

function currentRole(): string {
    return $_SESSION['role'] ?? '';
}

function currentUserId(): int {
    return (int)($_SESSION['user_id'] ?? 0);
}

function currentEmployeeId(): int {
    global $currentUser;
    return (int)($currentUser['employee_id'] ?? 0);
}

function isHR(): bool       { return currentRole() === 'hr'; }
function isManager(): bool  { return currentRole() === 'manager'; }
function isEmployee(): bool { return currentRole() === 'employee'; }

function flashSet(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flashGet(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function renderFlash(): void {
    $f = flashGet();
    if ($f) {
        $icon = match($f['type']) { 'success'=>'', 'error'=>'', 'warning'=>'⚠', default=>'ℹ' };
        echo "<div class='alert alert-{$f['type']} fade-in'><span>{$icon}</span> " . htmlspecialchars($f['msg']) . "</div>";
    }
}

function initials(string $name): string {
    $parts = explode(' ', trim($name));
    return strtoupper(($parts[0][0] ?? '') . ($parts[1][0] ?? ''));
}
