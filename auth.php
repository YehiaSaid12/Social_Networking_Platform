<?php
// Session helpers shared by protected pages.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
/** Escape text before printing it into HTML (prevents XSS). */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}
/** Send visitors who are not logged in back to the login page. */
function require_login(): int
{
    $userId = current_user_id();
    if ($userId === null) {
        header('Location: login.php');
        exit;
    }
    return $userId;
}