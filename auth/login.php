<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
requireGuest();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

requireCsrf('../login.php');

if ($email === '' || $password === '') {
    redirectWith('../login.php?error=invalid', 'error', 'Please fill in all fields.');
}

try {
    $stmt = getDB()->prepare('SELECT id, password_hash, full_name FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        header('Location: ../login.php?error=invalid');
        exit;
    }

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_name'] = $user['full_name'];

    ensureUserProfile((int) $user['id']);
    $profile = getUserProfile((int) $user['id']);
    $dest = hasCompletedOnboarding($profile) ? '../dashboard.php' : '../onboarding.php';

    redirectWith($dest, 'success', 'Welcome back, ' . explode(' ', $user['full_name'])[0] . '!');
} catch (PDOException) {
    redirectWith('../login.php', 'error', 'Database error. Please ensure MySQL is running and schema is imported.');
}
