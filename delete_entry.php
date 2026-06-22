<?php
require_once 'config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: /mindtrack/login.php');
    exit;
}

// CSRF проверка
if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
    header('Location: /mindtrack/view_entries.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id      = (int)($_POST['id'] ?? 0);
    $user_id = (int)$_SESSION['user_id'];

    if ($id > 0 && $user_id > 0) {
        $stmt = $pdo->prepare(
            "DELETE FROM mood_entries WHERE id = :id AND user_id = :uid"
        );
        $stmt->execute([':id' => $id, ':uid' => $user_id]);
    }
}

header('Location: /mindtrack/view_entries.php');
exit;
