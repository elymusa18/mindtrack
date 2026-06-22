<?php
/**
 * MindTrack – CSRF защита
 * Включи този файл в config.php или го require в страниците
 */

// Генерира CSRF токен ако няма
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Генерира скрито input поле
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

// Проверява токена
function csrf_verify(): bool {
    return !empty($_POST['csrf_token']) &&
           hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token']);
}
