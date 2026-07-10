<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/fitness.php';

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function currentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    static $user = null;
    if ($user !== null) {
        return $user;
    }

    $stmt = getDB()->prepare('SELECT id, full_name, email, phone, membership_plan FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;

    return $user;
}

function currentUserWithProfile(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    $user = currentUser();
    if (!$user) {
        return null;
    }

    $profile = getUserProfile((int) $user['id']);
    if (!$profile) {
        return $user;
    }

    unset($profile['user_id'], $profile['created_at'], $profile['updated_at']);
    return array_merge($user, $profile);
}

function requireOnboardingIncomplete(): void
{
    requireLogin();
    $profile = getUserProfile((int)$_SESSION['user_id']);
    if (hasCompletedOnboarding($profile)) {
        header('Location: dashboard.php');
        exit;
    }
}

function requireOnboardingComplete(): void
{
    requireLogin();
    $profile = getUserProfile((int)$_SESSION['user_id']);
    if (!hasCompletedOnboarding($profile)) {
        header('Location: onboarding.php');
        exit;
    }
}

function requireGuest(): void
{
    if (isLoggedIn()) {
        header('Location: index.php');
        exit;
    }
}

function redirectWith(string $url, string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    header('Location: ' . $url);
    exit;
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function escape(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
