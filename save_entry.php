<?php
require_once 'config.php';
require_once 'sentiment.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// CSRF проверка
if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entry_date = $_POST['entry_date'] ?? date('Y-m-d');
    $mood       = $_POST['mood'] ?? '';
    $note       = $_POST['note'] ?? '';

    // Валидация
    $allowed_moods = ['happy', 'neutral', 'sad', 'stressed'];
    if (!in_array($mood, $allowed_moods)) {
        header('Location: index.php');
        exit;
    }

    if (!empty($mood) && !empty($note)) {
        // 1. Запазваме записа
        $stmt = $pdo->prepare(
            "INSERT INTO mood_entries (entry_date, mood, note, user_id)
             VALUES (:entry_date, :mood, :note, :user_id)"
        );
        $stmt->execute([
            ':entry_date' => $entry_date,
            ':mood'       => $mood,
            ':note'       => $note,
            ':user_id'    => $user_id,
        ]);

        $entryId = (int)$pdo->lastInsertId();

        // 2. Семантичен анализ
        $analyzer = new SentimentAnalyzer($pdo);
        $result   = $analyzer->analyze($note);
        $analyzer->saveResult($entryId, $result);

        // 3. Записваме резултата в сесията
        $_SESSION['sentiment_result'] = $result;
    }

    header('Location: view_entries.php');
    exit;
} else {
    header('Location: index.php');
    exit;
}
