<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: contact-us.php');
    exit;
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$subject = trim($_POST['subject'] ?? 'General Inquiry');
$message = trim($_POST['message'] ?? '');

if ($name === '' || $email === '' || $message === '') {
    redirectWith('contact-us.php', 'error', 'Please fill in all required fields.');
}

$fullMessage = '[Subject: ' . $subject . ']';
if ($phone !== '') {
    $fullMessage .= "\n[Phone: " . $phone . ']';
}
$fullMessage .= "\n\n" . $message;

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirectWith('contact-us.php', 'error', 'Please enter a valid email.');
}

try {
    $userId = isLoggedIn() ? (int) $_SESSION['user_id'] : null;
    $stmt = getDB()->prepare(
        'INSERT INTO contact_messages (user_id, name, email, message) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $name, $email, $fullMessage]);
    redirectWith('contact-us.php', 'success', 'Message sent! We will get back to you soon.');
} catch (PDOException) {
    redirectWith('contact-us.php', 'error', 'Could not send message. Please check database connection.');
}
