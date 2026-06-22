<?php
require_once 'config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id   = (int)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'user';
$format    = $_GET['format'] ?? 'csv';

// Всички записи на потребителя
$stmt = $pdo->prepare("
    SELECT entry_date, mood, note, sentiment_score, sentiment_label, sentiment_confidence
    FROM mood_entries
    WHERE user_id = :uid
    ORDER BY entry_date DESC, id DESC
");
$stmt->execute([':uid' => $user_id]);
$entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

$moodBg = [
    'happy'    => 'Щастлив',
    'neutral'  => 'Неутрален',
    'sad'      => 'Тъжен',
    'stressed' => 'Стресиран',
];

if ($format === 'csv') {
    // ── CSV Export ────────────────────────────────
    $filename = 'mindtrack_' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    // BOM за UTF-8 (за Excel)
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    // Заглавен ред
    fputcsv($output, [
        'Дата',
        'Настроение',
        'Бележка',
        'Sentiment Score',
        'Sentiment Label',
        'Увереност (%)',
    ]);

    foreach ($entries as $e) {
        fputcsv($output, [
            $e['entry_date'],
            $moodBg[$e['mood']] ?? $e['mood'],
            $e['note'],
            $e['sentiment_score'] ?? '',
            $moodBg[$e['sentiment_label']] ?? $e['sentiment_label'] ?? '',
            $e['sentiment_confidence'] ?? '',
        ]);
    }

    fclose($output);
    exit;
}

// Невалиден формат
header('Location: view_entries.php');
exit;
