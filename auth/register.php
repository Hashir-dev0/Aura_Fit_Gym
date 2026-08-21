<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
requireGuest();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register.php');
    exit;
}

$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

requireCsrf('../register.php');

if ($fullName === '' || $email === '' || $password === '') {
    redirectWith('../register.php', 'error', 'Please fill in all required fields.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirectWith('../register.php', 'error', 'Please enter a valid email address.');
}

if (strlen($password) < 8) {
    redirectWith('../register.php', 'error', 'Password must be at least 8 characters.');
}

if ($password !== $confirm) {
    redirectWith('../register.php', 'error', 'Passwords do not match.');
}

if (empty($_POST['terms'])) {
    redirectWith('../register.php', 'error', 'You must accept the terms to register.');
}

try {
    $check = getDB()->prepare('SELECT id FROM users WHERE email = ?');
    $check->execute([$email]);
    if ($check->fetch()) {
        redirectWith('../register.php', 'error', 'This email is already registered. Please login.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = getDB()->prepare(
        'INSERT INTO users (full_name, email, phone, password_hash, membership_plan) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$fullName, $email, $phone ?: null, $hash, 'none']);

    $userId = (int) getDB()->lastInsertId();
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $fullName;
    ensureUserProfile($userId);
    require_once __DIR__ . '/../includes/leaderboard.php';
    ensureLeaderboardRow($userId);

    redirectWith('../onboarding.php', 'success', 'Account created! Let\'s personalize your fitness journey.');
} catch (PDOException $e) {
    redirectWith('../register.php', 'error', 'Registration failed. Import database/schema.sql and check config/database.php.');
}
