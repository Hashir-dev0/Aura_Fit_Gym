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

/* ────────────────────────── CSRF Protection ────────────────────────── */

/**
 * Generate or retrieve a CSRF token for the current session.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF input field for HTML forms.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . escape(csrfToken()) . '">';
}

/**
 * Validate a CSRF token from POST data or JSON input.
 * Throws RuntimeException on failure for API endpoints.
 */
function validateCsrf(?string $token = null): bool
{
    $token = $token ?? $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if ($sessionToken === '' || !hash_equals($sessionToken, $token)) {
        return false;
    }
    return true;
}

/**
 * Require a valid CSRF token or redirect with an error (for form handlers).
 */
function requireCsrf(string $redirectUrl): void
{
    if (!validateCsrf()) {
        redirectWith($redirectUrl, 'error', 'Invalid security token. Please try again.');
    }
}

/**
 * Require a valid CSRF token or send a JSON error (for API endpoints).
 * Reads token from JSON body input array.
 */
function requireCsrfApi(array $input): void
{
    $token = $input['csrf_token'] ?? '';
    if (!validateCsrf($token)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid security token.']);
        exit;
    }
}
