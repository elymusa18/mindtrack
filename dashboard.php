<?php
require_once 'config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? '';

// общ брой записи
$stmtTotal = $pdo->prepare("SELECT COUNT(*) AS total FROM mood_entries WHERE user_id = :uid");
$stmtTotal->execute([':uid' => $userId]);
$totalRows = $stmtTotal->fetch(PDO::FETCH_ASSOC);
$totalEntries = $totalRows['total'] ?? 0;

// брой по настроение
$stmtMood = $pdo->prepare("
    SELECT mood, COUNT(*) AS cnt 
    FROM mood_entries 
    WHERE user_id = :uid 
    GROUP BY mood
");
$stmtMood->execute([':uid' => $userId]);
$moodCounts = ['happy' => 0, 'neutral' => 0, 'sad' => 0, 'stressed' => 0];
while ($row = $stmtMood->fetch(PDO::FETCH_ASSOC)) {
    $m = $row['mood'];
    if (isset($moodCounts[$m])) {
        $moodCounts[$m] = (int)$row['cnt'];
    }
}

// последен запис
$stmtLast = $pdo->prepare("
    SELECT entry_date, mood, note 
    FROM mood_entries 
    WHERE user_id = :uid 
    ORDER BY entry_date DESC, id DESC 
    LIMIT 1
");
$stmtLast->execute([':uid' => $userId]);
$lastEntry = $stmtLast->fetch(PDO::FETCH_ASSOC);

// последни 5 записа
$stmtRecent = $pdo->prepare("
    SELECT entry_date, mood, note 
    FROM mood_entries 
    WHERE user_id = :uid 
    ORDER BY entry_date DESC, id DESC 
    LIMIT 5
");
$stmtRecent->execute([':uid' => $userId]);
$recentEntries = $stmtRecent->fetchAll(PDO::FETCH_ASSOC);

// === НОВО: данни за линейната графика (последните 30 дни) ===
// Настроенията се конвертират до числа: happy=4, neutral=3, sad=2, stressed=1
$stmtLine = $pdo->prepare("
    SELECT 
        entry_date,
        mood,
        CASE mood
            WHEN 'happy'    THEN 4
            WHEN 'neutral'  THEN 3
            WHEN 'sad'      THEN 2
            WHEN 'stressed' THEN 1
            ELSE 0
        END AS mood_score
    FROM mood_entries
    WHERE user_id = :uid
      AND entry_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    ORDER BY entry_date ASC
");
$stmtLine->execute([':uid' => $userId]);
$lineRows = $stmtLine->fetchAll(PDO::FETCH_ASSOC);

// Подготвяме масиви за Chart.js
$lineLabels = [];
$lineScores = [];
$lineMoods  = [];
foreach ($lineRows as $r) {
    // Форматираме датата по-кратко: "12 май"
    $lineLabels[] = date('d M', strtotime($r['entry_date']));
    $lineScores[] = (int)$r['mood_score'];
    $lineMoods[]  = $r['mood'];
}

// JSON за JavaScript
$lineLabelsJson = json_encode($lineLabels, JSON_UNESCAPED_UNICODE);
$lineScoresJson = json_encode($lineScores);
$doughnutJson   = json_encode([
    $moodCounts['happy'],
    $moodCounts['neutral'],
    $moodCounts['sad'],
    $moodCounts['stressed'],
]);

// ── STREAK ────────────────────────────────────────
$streakStmt = $pdo->prepare(
    "SELECT DISTINCT entry_date FROM mood_entries 
     WHERE user_id = :uid ORDER BY entry_date DESC"
);
$streakStmt->execute([':uid' => $userId]);
$streakDates = $streakStmt->fetchAll(PDO::FETCH_COLUMN);
$streak = 0;
$today  = new DateTime();
foreach ($streakDates as $i => $d) {
    $expected = (clone $today)->modify("-{$i} days")->format('Y-m-d');
    if ($d === $expected) $streak++;
    else break;
}

// ── СЕДМИЧНО ОБОБЩЕНИЕ ────────────────────────────
$weekStmt = $pdo->prepare("
    SELECT mood, COUNT(*) as cnt,
           AVG(sentiment_score) as avg_score
    FROM mood_entries
    WHERE user_id = :uid
      AND entry_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY mood
    ORDER BY cnt DESC
");
$weekStmt->execute([':uid' => $userId]);
$weekData    = $weekStmt->fetchAll(PDO::FETCH_ASSOC);
$weekTotal   = array_sum(array_column($weekData, 'cnt'));
$weekTopMood = $weekData[0]['mood'] ?? null;
$weekAvgScore = 0;
if ($weekTotal > 0) {
    $scoreStmt = $pdo->prepare("
        SELECT AVG(sentiment_score) as avg
        FROM mood_entries
        WHERE user_id = :uid
          AND entry_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
          AND sentiment_score IS NOT NULL
    ");
    $scoreStmt->execute([':uid' => $userId]);
    $weekAvgScore = round($scoreStmt->fetchColumn() ?? 0);
}

$moodLabels = [
    'happy'    => 'щастлив',
    'neutral'  => 'неутрален',
    'sad'      => 'тъжен',
    'stressed' => 'стресиран',
];
$moodEmojis = [
    'happy' => '😊', 'neutral' => '😐',
    'sad'   => '😢', 'stressed' => '😤',
];

// Генерираме текстово обобщение
function weekSummaryText($weekData, $weekTotal, $weekTopMood, $weekAvgScore, $moodLabels, $moodEmojis) {
    if ($weekTotal === 0) return null;
    $topLabel = $moodLabels[$weekTopMood] ?? $weekTopMood;
    $topEmoji = $moodEmojis[$weekTopMood] ?? '';
    $topCount = $weekData[0]['cnt'] ?? 0;
    $topPct   = round($topCount / $weekTotal * 100);

    $scoreText = '';
    if ($weekAvgScore > 20)       $scoreText = 'Емоционалният ти тон е позитивен тази седмица. 🌟';
    elseif ($weekAvgScore > -20)  $scoreText = 'Седмицата е балансирана емоционално.';
    else                           $scoreText = 'Седмицата беше по-натоварена емоционално. Грижи се за себе си. 💙';

    return "Тази седмица си записал <strong>{$weekTotal}</strong> " .
           ($weekTotal === 1 ? "ден" : "дни") .
           ". Преобладаващото ти настроение е <strong>{$topEmoji} {$topLabel}</strong> " .
           "({$topPct}% от дните). {$scoreText}";
}
$weekSummary = weekSummaryText($weekData, $weekTotal, $weekTopMood, $weekAvgScore, $moodLabels, $moodEmojis);

// ── SENTIMENT TREND (за втора линейна графика) ───
$sentimentStmt = $pdo->prepare("
    SELECT entry_date, sentiment_score
    FROM mood_entries
    WHERE user_id = :uid
      AND entry_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
      AND sentiment_score IS NOT NULL
    ORDER BY entry_date ASC
");
$sentimentStmt->execute([':uid' => $userId]);
$sentRows = $sentimentStmt->fetchAll(PDO::FETCH_ASSOC);

$sentLabels = [];
$sentScores = [];
foreach ($sentRows as $r) {
    $sentLabels[] = date('d M', strtotime($r['entry_date']));
    $sentScores[] = (float)$r['sentiment_score'];
}
$sentLabelsJson = json_encode($sentLabels, JSON_UNESCAPED_UNICODE);
$sentScoresJson = json_encode($sentScores);

// ════════════════════════════════════════════════
// AI МОДУЛ — 4 функции
// ════════════════════════════════════════════════

// ── 1. Емоционален портрет (по ден от седмицата) ─
$dayStmt = $pdo->prepare("
    SELECT 
        DAYOFWEEK(entry_date) as dow,
        DAYNAME(entry_date) as day_name,
        AVG(sentiment_score) as avg_score,
        COUNT(*) as cnt
    FROM mood_entries
    WHERE user_id = :uid AND sentiment_score IS NOT NULL
    GROUP BY DAYOFWEEK(entry_date), DAYNAME(entry_date)
    ORDER BY DAYOFWEEK(entry_date)
");
$dayStmt->execute([':uid' => $userId]);
$dayStats = $dayStmt->fetchAll(PDO::FETCH_ASSOC);

// Намираме най-добрия и най-лошия ден
$bestDay  = null;
$worstDay = null;
foreach ($dayStats as $d) {
    if ($d['cnt'] < 2) continue; // минимум 2 записа за достоверност
    if ($bestDay === null  || $d['avg_score'] > $bestDay['avg_score'])  $bestDay  = $d;
    if ($worstDay === null || $d['avg_score'] < $worstDay['avg_score']) $worstDay = $d;
}

$dayNamesBg = [
    'Monday'    => 'Понеделник',
    'Tuesday'   => 'Вторник',
    'Wednesday' => 'Сряда',
    'Thursday'  => 'Четвъртък',
    'Friday'    => 'Петък',
    'Saturday'  => 'Събота',
    'Sunday'    => 'Неделя',
];

// ── 2. Trigger думи ───────────────────────────────
// Намираме най-честите думи в негативни записи
$triggerStmt = $pdo->prepare("
    SELECT note FROM mood_entries
    WHERE user_id = :uid 
      AND (mood = 'stressed' OR mood = 'sad')
      AND note != ''
    ORDER BY entry_date DESC
    LIMIT 50
");
$triggerStmt->execute([':uid' => $userId]);
$negativeNotes = $triggerStmt->fetchAll(PDO::FETCH_COLUMN);

// Броим думите
$wordFreq = [];
$stopWords = ['се', 'и', 'на', 'да', 'в', 'с', 'за', 'но', 'от', 'че',
              'не', 'го', 'ми', 'си', 'то', 'му', 'е', 'съм', 'ще',
              'той', 'тя', 'те', 'ние', 'аз', 'ти', 'бях', 'беше',
              'днес', 'сега', 'много', 'малко', 'има', 'нямам', 'като'];

foreach ($negativeNotes as $note) {
    $note  = mb_strtolower($note, 'UTF-8');
    $note  = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $note);
    $words = preg_split('/\s+/u', trim($note), -1, PREG_SPLIT_NO_EMPTY);
    foreach ($words as $word) {
        if (mb_strlen($word, 'UTF-8') < 4) continue;
        if (in_array($word, $stopWords)) continue;
        $wordFreq[$word] = ($wordFreq[$word] ?? 0) + 1;
    }
}
arsort($wordFreq);
$triggerWords = array_slice($wordFreq, 0, 6, true);

// ── 3. Predictive прогноза ────────────────────────
$tomorrowDow = date('N', strtotime('+1 day')); // 1=Mon...7=Sun
$tomorrowName = date('l', strtotime('+1 day'));
$tomorrowNameBg = $dayNamesBg[$tomorrowName] ?? $tomorrowName;

$predictStmt = $pdo->prepare("
    SELECT AVG(sentiment_score) as avg_score, COUNT(*) as cnt
    FROM mood_entries
    WHERE user_id = :uid
      AND DAYOFWEEK(entry_date) = :dow
      AND sentiment_score IS NOT NULL
");
$predictStmt->execute([':uid' => $userId, ':dow' => ($tomorrowDow % 7) + 1]);
$predictData = $predictStmt->fetch(PDO::FETCH_ASSOC);
$predictScore = $predictData['cnt'] >= 2 ? round($predictData['avg_score']) : null;

// ── 4. Тренд сравнение (тази vs миналата седмица) ─
$thisWeekStmt = $pdo->prepare("
    SELECT AVG(sentiment_score) as avg
    FROM mood_entries
    WHERE user_id = :uid
      AND entry_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
      AND sentiment_score IS NOT NULL
");
$thisWeekStmt->execute([':uid' => $userId]);
$thisWeekAvg = round($thisWeekStmt->fetchColumn() ?? 0);

$lastWeekStmt = $pdo->prepare("
    SELECT AVG(sentiment_score) as avg
    FROM mood_entries
    WHERE user_id = :uid
      AND entry_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
      AND entry_date < DATE_SUB(CURDATE(), INTERVAL 7 DAY)
      AND sentiment_score IS NOT NULL
");
$lastWeekStmt->execute([':uid' => $userId]);
$lastWeekAvg  = round($lastWeekStmt->fetchColumn() ?? 0);
$trendDiff    = $thisWeekAvg - $lastWeekAvg;

// ── НАВИЦИ + КОРЕЛАЦИЯ ────────────────────────────
// Зареждаме навиците на потребителя
$habitsStmt = $pdo->prepare("SELECT * FROM habits WHERE user_id = :uid ORDER BY created_at ASC");
$habitsStmt->execute([':uid' => $userId]);
$userHabits = $habitsStmt->fetchAll(PDO::FETCH_ASSOC);

// Корелация: за всеки навик → среден sentiment score в дни с/без навика
$habitCorrelations = [];
foreach ($userHabits as $habit) {
    // Дни С навика
    $withStmt = $pdo->prepare("
        SELECT AVG(me.sentiment_score) as avg_score, COUNT(*) as cnt
        FROM mood_entries me
        INNER JOIN habit_logs hl ON hl.log_date = me.entry_date AND hl.habit_id = :hid
        WHERE me.user_id = :uid AND me.sentiment_score IS NOT NULL
    ");
    $withStmt->execute([':hid' => $habit['id'], ':uid' => $userId]);
    $withData = $withStmt->fetch(PDO::FETCH_ASSOC);

    // Дни БЕЗ навика
    $withoutStmt = $pdo->prepare("
        SELECT AVG(me.sentiment_score) as avg_score, COUNT(*) as cnt
        FROM mood_entries me
        WHERE me.user_id = :uid
          AND me.sentiment_score IS NOT NULL
          AND me.entry_date NOT IN (
              SELECT log_date FROM habit_logs WHERE habit_id = :hid
          )
    ");
    $withoutStmt->execute([':hid' => $habit['id'], ':uid' => $userId]);
    $withoutData = $withoutStmt->fetch(PDO::FETCH_ASSOC);

    if ($withData['cnt'] >= 1) {
        $habitCorrelations[] = [
            'name'         => $habit['name'],
            'icon'         => $habit['icon'],
            'with_score'   => round($withData['avg_score'] ?? 0),
            'without_score'=> round($withoutData['avg_score'] ?? 0),
            'with_cnt'     => (int)$withData['cnt'],
            'diff'         => round(($withData['avg_score'] ?? 0) - ($withoutData['avg_score'] ?? 0)),
        ];
    }
}

// Сортираме по най-голяма позитивна корелация
usort($habitCorrelations, fn($a, $b) => $b['diff'] <=> $a['diff']);
?>

<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Табло – MindTrack</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="images/favicon.png">
    <link rel="manifest" href="manifest.json">
    <!-- Chart.js от CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        /* ===== Графики ===== */
        .charts-section {
            margin-top: 2rem;
        }

        /* ===== Streak карта ===== */
        .stat-card-streak {
            background: linear-gradient(135deg, #fff7ed, #ffedd5);
            border: 1.5px solid #fed7aa;
        }

        .streak-number {
            background: linear-gradient(135deg, #ea580c, #f97316);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-sublabel {
            font-size: 0.72rem;
            color: #9a3412;
            margin-top: 2px;
        }

        /* ===== Седмично обобщение ===== */
        .weekly-summary {
            background: linear-gradient(135deg, #f0f9ff, #e0f2fe);
            border: 1.5px solid #bae6fd;
            border-radius: 18px;
            padding: 20px 24px;
            margin: 16px 0;
        }

        .weekly-summary-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }

        .weekly-icon {
            font-size: 1.8rem;
            flex-shrink: 0;
        }

        .weekly-summary-header h3 {
            font-size: 1rem;
            font-weight: 700;
            color: #0369a1;
            margin-bottom: 2px;
        }

        .weekly-period {
            font-size: 0.78rem;
            color: #7dd3fc;
        }

        .weekly-score {
            margin-left: auto;
            text-align: center;
            font-size: 1.3rem;
            font-weight: 700;
            line-height: 1;
        }

        .weekly-score span {
            display: block;
            font-size: 0.7rem;
            font-weight: 500;
            margin-top: 2px;
        }

        .weekly-score.positive { color: #16a34a; }
        .weekly-score.negative { color: #dc2626; }

        .weekly-text {
            font-size: 0.92rem;
            color: #0c4a6e;
            line-height: 1.6;
            margin-bottom: 14px;
        }

        .weekly-bars {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .weekly-bar-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .weekly-bar-label {
            font-size: 0.82rem;
            color: #0369a1;
            width: 100px;
            flex-shrink: 0;
            font-weight: 500;
        }

        .weekly-bar-track {
            flex: 1;
            height: 8px;
            background: rgba(255,255,255,0.6);
            border-radius: 999px;
            overflow: hidden;
        }

        .weekly-bar-fill {
            height: 100%;
            border-radius: 999px;
            transition: width 0.6s ease;
        }

        .weekly-bar-pct {
            font-size: 0.78rem;
            font-weight: 700;
            color: #0369a1;
            width: 36px;
            text-align: right;
            flex-shrink: 0;
        }

        .charts-section h2 {
            font-size: 1.3rem;
            color: var(--color-primary, #7c3aed);
            margin-bottom: 1.2rem;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        @media (max-width: 700px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        .chart-card {
            background: #fff;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 2px 12px rgba(124, 58, 237, 0.08);
            border: 1px solid #ede8fb;
            transition: background 0.3s, border-color 0.3s;
        }

        .chart-card h3 {
            font-size: 1rem;
            color: #4c1d95;
            margin-bottom: 1rem;
            font-weight: 600;
        }

        /* ── Chart cards dark mode ── */
        html.dark .chart-card {
            background: #1e293b;
            border-color: #334155;
            box-shadow: 0 2px 12px rgba(0,0,0,0.3);
        }
        html.dark .chart-card h3 { color: #a78bfa; }
        html.dark .charts-section h2 { color: #a78bfa; }
        html.dark .charts-section { background: rgba(15,23,42,0.95); border-color: #1e293b; }

        .chart-card.full-width {
            grid-column: 1 / -1;
        }

        /* ═══════════════════════════════
           🧠 AI МОДУЛ СТИЛОВЕ
           ═══════════════════════════════ */
        .ai-section {
            margin-top: 0;
        }

        .ai-section-header {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid #f1f5f9;
        }

        .ai-icon {
            font-size: 2.2rem;
            flex-shrink: 0;
        }

        .ai-section-header h2 {
            font-size: 1.3rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 2px;
        }

        .ai-subtitle {
            font-size: 0.82rem;
            color: #9ca3af;
        }

        .ai-section-empty {
            text-align: center;
            padding: 40px;
            color: #9ca3af;
        }

        .ai-section-empty h3 {
            font-size: 1.1rem;
            color: #374151;
            margin: 12px 0 8px;
        }

        .ai-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        @media (max-width: 700px) {
            .ai-grid { grid-template-columns: 1fr; }
        }

        .ai-card {
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 18px;
            padding: 20px;
            transition: transform 0.18s, box-shadow 0.18s;
        }

        .ai-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(15,23,42,0.08);
        }

        .ai-card-icon {
            font-size: 1.6rem;
            margin-bottom: 8px;
        }

        .ai-card h3 {
            font-size: 0.95rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 12px;
        }

        .ai-card-desc {
            font-size: 0.82rem;
            color: #9ca3af;
            margin-bottom: 10px;
        }

        .ai-insight {
            font-size: 0.82rem;
            color: #6b7280;
            background: #fff;
            border-radius: 10px;
            padding: 8px 12px;
            margin-top: 10px;
            border: 1px solid #e2e8f0;
        }

        /* Портрет */
        .ai-portrait-content { display: flex; flex-direction: column; gap: 10px; }

        .ai-portrait-row {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 12px;
            font-size: 0.88rem;
        }

        .ai-portrait-row.positive { background: #f0fdf4; border: 1px solid #bbf7d0; }
        .ai-portrait-row.negative { background: #fef2f2; border: 1px solid #fecaca; }

        .ai-portrait-emoji { font-size: 1.3rem; flex-shrink: 0; }

        .ai-score { font-weight: 700; margin-left: 4px; }
        .ai-score.positive { color: #16a34a; }
        .ai-score.negative { color: #dc2626; }

        /* Trigger думи */
        .trigger-words { display: flex; flex-wrap: wrap; gap: 6px; }

        .trigger-tag {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 999px;
            padding: 4px 12px;
            font-size: 0.82rem;
            color: #b91c1c;
            font-weight: 500;
        }

        .trigger-count {
            background: #dc2626;
            color: #fff;
            border-radius: 999px;
            padding: 1px 6px;
            font-size: 0.72rem;
            font-weight: 700;
        }

        /* Прогноза */
        .ai-card-predict { text-align: center; }
        .predict-positive { border-color: #bbf7d0; background: #f0fdf4; }
        .predict-neutral  { border-color: #ddd6fe; background: #f5f3ff; }
        .predict-negative { border-color: #fecaca; background: #fef2f2; }

        .predict-day {
            font-size: 1.1rem;
            font-weight: 700;
            color: #374151;
            margin-bottom: 4px;
        }

        .predict-score {
            font-size: 2.5rem;
            font-weight: 700;
            line-height: 1;
            margin-bottom: 8px;
            background: linear-gradient(135deg, #2563eb, #7c3aed);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .predict-text {
            font-size: 0.88rem;
            color: #374151;
            margin-bottom: 6px;
        }

        .predict-based {
            font-size: 0.75rem;
            color: #9ca3af;
        }

        /* Тренд */
        .trend-comparison {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }

        .trend-week {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
        }

        .trend-label {
            font-size: 0.75rem;
            color: #9ca3af;
        }

        .trend-value {
            font-size: 1.6rem;
            font-weight: 700;
        }

        .trend-value.positive { color: #16a34a; }
        .trend-value.negative { color: #dc2626; }

        .trend-arrow {
            font-size: 2rem;
            font-weight: 700;
            color: #6366f1;
        }

        /* Dark mode */
        html.dark .ai-section-header { border-bottom-color: rgba(99,102,241,0.15); }
        html.dark .ai-section-header h2 { color: #e2e8f0; }
        html.dark .ai-card { background: rgba(15,23,42,0.6); border-color: rgba(99,102,241,0.15); }
        html.dark .ai-card h3 { color: #e2e8f0; }
        html.dark .ai-insight { background: rgba(15,23,42,0.4); border-color: rgba(99,102,241,0.15); color: #94a3b8; }
        html.dark .ai-portrait-row.positive { background: rgba(20,83,45,0.3); border-color: rgba(134,239,172,0.2); }
        html.dark .ai-portrait-row.negative { background: rgba(127,29,29,0.3); border-color: rgba(252,165,165,0.2); }
        html.dark .trigger-tag { background: rgba(127,29,29,0.2); border-color: rgba(220,38,38,0.3); color: #fca5a5; }
        html.dark .predict-positive { border-color: rgba(134,239,172,0.2); background: rgba(20,83,45,0.2); }
        html.dark .predict-neutral  { border-color: rgba(167,139,250,0.2); background: rgba(76,29,149,0.2); }
        html.dark .predict-negative { border-color: rgba(252,165,165,0.2); background: rgba(127,29,29,0.2); }
        html.dark .predict-day, html.dark .predict-text { color: #e2e8f0; }
        html.dark .trend-label { color: #64748b; }

        .chart-wrapper {
            position: relative;
            height: 260px;
        }

        .chart-wrapper-doughnut {
            position: relative;
            height: 320px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .no-data-msg {
            text-align: center;
            color: #9ca3af;
            font-size: 0.95rem;
            padding: 2rem 0;
        }

        /* Легенда под doughnut */
        .doughnut-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 0.6rem;
            justify-content: center;
            margin-top: 1rem;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.88rem;
            color: #374151;
        }

        .legend-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        /* ═══════════════════════════════
           🏃 НАВИЦИ + КОРЕЛАЦИЯ
           ═══════════════════════════════ */
        .habits-section {
            background: rgba(255,255,255,0.94);
            border-radius: 24px;
            padding: 32px 36px;
            box-shadow: 0 20px 60px rgba(15,23,42,0.10);
        }
        .habits-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid #f1f5f9;
            flex-wrap: wrap;
            gap: 12px;
        }
        .habits-header-left { display: flex; align-items: center; gap: 12px; }
        .habits-icon { font-size: 2rem; }
        .habits-header h2 { font-size: 1.2rem; font-weight: 700; color: #0f172a; margin-bottom: 2px; }
        .habits-header p { font-size: 0.82rem; color: #9ca3af; }
        .correlation-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; }
        .correlation-card { background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 16px; padding: 18px; transition: transform 0.18s, box-shadow 0.18s; }
        .correlation-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(15,23,42,0.08); }
        .correlation-card.positive { border-color: #bbf7d0; background: #f0fdf4; }
        .correlation-card.negative { border-color: #fecaca; background: #fef2f2; }
        .correlation-card.neutral  { border-color: #ddd6fe; background: #f5f3ff; }
        .corr-header { display: flex; align-items: center; gap: 8px; margin-bottom: 12px; }
        .corr-icon { font-size: 1.4rem; }
        .corr-name { font-size: 0.95rem; font-weight: 600; color: #0f172a; }
        .corr-diff { margin-left: auto; font-size: 1rem; font-weight: 700; padding: 2px 10px; border-radius: 999px; }
        .corr-diff.positive { background: #dcfce7; color: #15803d; }
        .corr-diff.negative { background: #fee2e2; color: #dc2626; }
        .corr-diff.neutral  { background: #ede9fe; color: #6d28d9; }
        .corr-bars { display: flex; flex-direction: column; gap: 6px; }
        .corr-bar-row { display: flex; align-items: center; gap: 8px; font-size: 0.78rem; }
        .corr-bar-label { width: 60px; flex-shrink: 0; color: #6b7280; font-weight: 500; }
        .corr-bar-track { flex: 1; height: 6px; background: #e2e8f0; border-radius: 999px; overflow: hidden; }
        .corr-bar-fill { height: 100%; border-radius: 999px; }
        .corr-bar-val { width: 36px; text-align: right; font-weight: 600; font-size: 0.78rem; color: #374151; }
        .corr-insight { margin-top: 10px; font-size: 0.78rem; color: #6b7280; line-height: 1.4; }
        .no-habits-msg { text-align: center; padding: 40px 20px; color: #9ca3af; }
        .no-habits-msg h3 { font-size: 1rem; color: #374151; margin: 10px 0 6px; }
        html.dark .habits-section { background: rgba(30,27,75,0.85); border: 1px solid rgba(99,102,241,0.15); }
        html.dark .habits-header { border-bottom-color: rgba(99,102,241,0.15); }
        html.dark .habits-header h2 { color: #e2e8f0; }
        html.dark .correlation-card { background: rgba(15,23,42,0.6); border-color: rgba(99,102,241,0.15); }
        html.dark .correlation-card.positive { background: rgba(20,83,45,0.2); border-color: rgba(134,239,172,0.2); }
        html.dark .correlation-card.negative { background: rgba(127,29,29,0.2); border-color: rgba(252,165,165,0.2); }
        html.dark .corr-name { color: #e2e8f0; }
        html.dark .corr-bar-track { background: #1e293b; }
        html.dark .corr-bar-val { color: #94a3b8; }
    </style>
    <script src="darkmode.js"></script>
</head>
<body>
<?php include 'emoji_layer.php'; ?>
<div class="page-wrapper">
    <header class="main-header">
        <div class="logo">
            <span class="logo-icon">🧠</span>
            <span class="logo-text">MindTrack</span>
        </div>
        <nav class="main-nav">
            <a href="index.php">Начало</a>
            <a href="view_entries.php">История</a>
            <a href="dashboard.php" class="active">Табло</a>
            <a href="habits.php">🎯 Навици</a>
            <a href="profile.php">👤 Профил</a>
            <span class="nav-user">
                Здравей, <?php echo htmlspecialchars($userName); ?>
            </span>
            <a href="logout.php">Изход</a>
            <!-- Dark Mode Toggle -->
            <button class="dark-toggle" id="darkToggleBtn" title="Превключи тема">
                <span id="darkToggleIcon">🌙</span>
            </button>
        </nav>
    </header>

    <main class="main-content">
        <section class="card dashboard-card">
            <h1>Твоето табло</h1>
            <p class="section-intro">
                Малко обобщение на твоите записи в MindTrack.
            </p>

            <!-- Статистически карти -->
            <div class="stats-grid">
                <div class="stat-card">
                    <p class="stat-label">Общ брой записи</p>
                    <p class="stat-number"><?php echo $totalEntries; ?></p>
                </div>
                <div class="stat-card">
                    <p class="stat-label">😊 Щастлив</p>
                    <p class="stat-number"><?php echo $moodCounts['happy']; ?></p>
                </div>
                <div class="stat-card">
                    <p class="stat-label">😐 Неутрален</p>
                    <p class="stat-number"><?php echo $moodCounts['neutral']; ?></p>
                </div>
                <div class="stat-card">
                    <p class="stat-label">😢 Тъжен</p>
                    <p class="stat-number"><?php echo $moodCounts['sad']; ?></p>
                </div>
                <div class="stat-card">
                    <p class="stat-label">😤 Стресиран</p>
                    <p class="stat-number"><?php echo $moodCounts['stressed']; ?></p>
                </div>
                <div class="stat-card stat-card-streak">
                    <p class="stat-label">🔥 Streak</p>
                    <p class="stat-number streak-number"><?php echo $streak; ?></p>
                    <p class="stat-sublabel"><?php echo $streak === 1 ? 'ден поред' : 'дни поред'; ?></p>
                </div>
            </div>

            <!-- ===== СЕДМИЧНО ОБОБЩЕНИЕ ===== -->
            <?php if ($weekSummary): ?>
            <div class="weekly-summary">
                <div class="weekly-summary-header">
                    <span class="weekly-icon">📅</span>
                    <div>
                        <h3>Обобщение за тази седмица</h3>
                        <p class="weekly-period">
                            <?php echo date('d.m', strtotime('-6 days')); ?> –
                            <?php echo date('d.m.Y'); ?>
                        </p>
                    </div>
                    <?php if ($weekAvgScore !== 0): ?>
                    <div class="weekly-score <?php echo $weekAvgScore > 0 ? 'positive' : 'negative'; ?>">
                        <?php echo $weekAvgScore > 0 ? '+' : ''; ?><?php echo $weekAvgScore; ?>
                        <span>avg score</span>
                    </div>
                    <?php endif; ?>
                </div>
                <p class="weekly-text"><?php echo $weekSummary; ?></p>
                <?php if (!empty($weekData)): ?>
                <div class="weekly-bars">
                    <?php foreach ($weekData as $wd):
                        $pct = $weekTotal > 0 ? round($wd['cnt'] / $weekTotal * 100) : 0;
                        $colors = ['happy'=>'#34d399','neutral'=>'#a78bfa','sad'=>'#60a5fa','stressed'=>'#f87171'];
                        $color  = $colors[$wd['mood']] ?? '#9ca3af';
                        $label  = $moodLabels[$wd['mood']] ?? $wd['mood'];
                        $emoji  = $moodEmojis[$wd['mood']] ?? '';
                    ?>
                    <div class="weekly-bar-item">
                        <span class="weekly-bar-label"><?php echo $emoji . ' ' . ucfirst($label); ?></span>
                        <div class="weekly-bar-track">
                            <div class="weekly-bar-fill"
                                 style="width:<?php echo $pct; ?>%;background:<?php echo $color; ?>">
                            </div>
                        </div>
                        <span class="weekly-bar-pct"><?php echo $pct; ?>%</span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- ===== ГРАФИКИ ===== -->
            <div class="charts-section">
                <h2>📊 Визуализация на настроението</h2>
                <div class="charts-grid">

                    <!-- Линейна графика -->
                    <div class="chart-card full-width">
                        <h3>📈 Настроение през последните 30 дни</h3>
                        <?php if (count($lineScores) > 0): ?>
                            <div class="chart-wrapper">
                                <canvas id="lineChart"></canvas>
                            </div>
                        <?php else: ?>
                            <p class="no-data-msg">Все още нямаш записи за последните 30 дни.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Doughnut графика -->
                    <div class="chart-card">
                        <h3>🍩 Разпределение на настроенията</h3>
                        <?php if ($totalEntries > 0): ?>
                            <div class="chart-wrapper-doughnut">
                                <canvas id="doughnutChart"></canvas>
                            </div>
                            <div class="doughnut-legend">
                                <div class="legend-item">
                                    <div class="legend-dot" style="background:#34d399"></div>
                                    <span>Щастлив (<?php echo $moodCounts['happy']; ?>)</span>
                                </div>
                                <div class="legend-item">
                                    <div class="legend-dot" style="background:#a78bfa"></div>
                                    <span>Неутрален (<?php echo $moodCounts['neutral']; ?>)</span>
                                </div>
                                <div class="legend-item">
                                    <div class="legend-dot" style="background:#60a5fa"></div>
                                    <span>Тъжен (<?php echo $moodCounts['sad']; ?>)</span>
                                </div>
                                <div class="legend-item">
                                    <div class="legend-dot" style="background:#f87171"></div>
                                    <span>Стресиран (<?php echo $moodCounts['stressed']; ?>)</span>
                                </div>
                            </div>
                        <?php else: ?>
                            <p class="no-data-msg">Добави записи за да видиш разпределението.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Sentiment Trend графика -->
                    <?php if (count($sentScores) > 1): ?>
                    <div class="chart-card full-width">
                        <h3>🧠 Sentiment Score тренд (последните 30 дни)</h3>
                        <div class="chart-wrapper">
                            <canvas id="sentimentChart"></canvas>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Последни записи -->
                    <div class="chart-card">
                        <h3>📋 Последни 5 записа</h3>
                        <?php if ($recentEntries): ?>
                            <ul class="dash-recent-list">
                                <?php foreach ($recentEntries as $e): ?>
                                    <li>
                                        <span class="dash-recent-date">
                                            <?php echo htmlspecialchars($e['entry_date']); ?>
                                        </span>
                                        <span class="dash-recent-note">
                                            <?php echo htmlspecialchars(mb_strimwidth($e['note'], 0, 40, '...')); ?>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="no-data-msg">Няма записани дни за показване.</p>
                        <?php endif; ?>
                    </div>

                </div>
            </div>

            <!-- Последен запис -->
            <div class="dashboard-row" style="margin-top:1.5rem">
                <div class="dashboard-block">
                    <h2>Последен запис</h2>
                    <?php if ($lastEntry): ?>
                        <p class="dash-date"><?php echo htmlspecialchars($lastEntry['entry_date']); ?></p>
                        <p class="dash-note">
                            <?php echo nl2br(htmlspecialchars($lastEntry['note'])); ?>
                        </p>
                    <?php else: ?>
                        <p>Все още нямаш записи.</p>
                    <?php endif; ?>
                </div>
            </div>

        </section>

        <!-- ════════════════════════════════════════
             🧠 AI МОДУЛ
             ════════════════════════════════════════ -->
        <?php if ($totalEntries >= 3): ?>
        <section class="card ai-section">
            <div class="ai-section-header">
                <div class="ai-icon">🧠</div>
                <div>
                    <h2>AI Анализ на настроението</h2>
                    <p class="ai-subtitle">Базиран на <?php echo $totalEntries; ?> записа · Автоматично генериран</p>
                </div>
            </div>

            <div class="ai-grid">

                <!-- Емоционален портрет -->
                <?php if ($bestDay || $worstDay): ?>
                <div class="ai-card ai-card-portrait">
                    <div class="ai-card-icon">🎭</div>
                    <h3>Твоят емоционален портрет</h3>
                    <div class="ai-portrait-content">
                        <?php if ($bestDay): ?>
                        <div class="ai-portrait-row positive">
                            <span class="ai-portrait-emoji">😊</span>
                            <div>
                                <strong>Най-добър ден:</strong>
                                <?php echo $dayNamesBg[$bestDay['day_name']] ?? $bestDay['day_name']; ?>
                                <span class="ai-score positive">(+<?php echo round($bestDay['avg_score']); ?>)</span>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if ($worstDay && $worstDay !== $bestDay): ?>
                        <div class="ai-portrait-row negative">
                            <span class="ai-portrait-emoji">😤</span>
                            <div>
                                <strong>Най-труден ден:</strong>
                                <?php echo $dayNamesBg[$worstDay['day_name']] ?? $worstDay['day_name']; ?>
                                <span class="ai-score negative">(<?php echo round($worstDay['avg_score']); ?>)</span>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if ($bestDay && $worstDay && $bestDay !== $worstDay): ?>
                        <p class="ai-insight">
                            💡 Разликата между най-добрия и най-лошия ти ден е
                            <strong><?php echo round($bestDay['avg_score'] - $worstDay['avg_score']); ?> точки</strong>.
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Trigger думи -->
                <?php if (!empty($triggerWords)): ?>
                <div class="ai-card ai-card-triggers">
                    <div class="ai-card-icon">🔍</div>
                    <h3>Trigger думи</h3>
                    <p class="ai-card-desc">Най-честите думи в стресираните и тъжните ти дни:</p>
                    <div class="trigger-words">
                        <?php foreach ($triggerWords as $word => $count): ?>
                        <span class="trigger-tag">
                            <?php echo htmlspecialchars($word); ?>
                            <span class="trigger-count"><?php echo $count; ?>×</span>
                        </span>
                        <?php endforeach; ?>
                    </div>
                    <p class="ai-insight" style="margin-top:10px;">
                        💡 Ако виждаш повтаряща се тема, тя може да е ключов стресор.
                    </p>
                </div>
                <?php endif; ?>

                <!-- Predictive прогноза -->
                <?php if ($predictScore !== null): ?>
                <div class="ai-card ai-card-predict <?php echo $predictScore >= 5 ? 'predict-positive' : ($predictScore >= -30 ? 'predict-neutral' : 'predict-negative'); ?>">
                    <div class="ai-card-icon">🔮</div>
                    <h3>Прогноза за утре</h3>
                    <div class="predict-content">
                        <div class="predict-day"><?php echo $tomorrowNameBg; ?></div>
                        <div class="predict-score">
                            <?php echo $predictScore > 0 ? '+' : ''; ?><?php echo $predictScore; ?>
                        </div>
                        <p class="predict-text">
                            <?php
                            if ($predictScore >= 40) echo "Историята показва, че " . $tomorrowNameBg . " обикновено е добър ден за теб! 😊";
                            elseif ($predictScore >= 5) echo "Очаква се балансиран " . $tomorrowNameBg . ". 😐";
                            elseif ($predictScore >= -30) echo $tomorrowNameBg . " може да е по-труден. Планирай малко почивка. 😢";
                            else echo $tomorrowNameBg . " исторически е предизвикателен за теб. Погрижи се за себе си! 💙";
                            ?>
                        </p>
                        <p class="predict-based">Базирано на <?php echo (int)$predictData['cnt']; ?> предишни <?php echo $tomorrowNameBg . "-а"; ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Тренд сравнение -->
                <div class="ai-card ai-card-trend">
                    <div class="ai-card-icon">📈</div>
                    <h3>Седмичен тренд</h3>
                    <div class="trend-content">
                        <div class="trend-comparison">
                            <div class="trend-week">
                                <span class="trend-label">Тази седмица</span>
                                <span class="trend-value <?php echo $thisWeekAvg >= 0 ? 'positive' : 'negative'; ?>">
                                    <?php echo $thisWeekAvg > 0 ? '+' : ''; ?><?php echo $thisWeekAvg; ?>
                                </span>
                            </div>
                            <div class="trend-arrow">
                                <?php echo $trendDiff > 5 ? '↑' : ($trendDiff < -5 ? '↓' : '→'); ?>
                            </div>
                            <div class="trend-week">
                                <span class="trend-label">Миналата</span>
                                <span class="trend-value <?php echo $lastWeekAvg >= 0 ? 'positive' : 'negative'; ?>">
                                    <?php echo $lastWeekAvg > 0 ? '+' : ''; ?><?php echo $lastWeekAvg; ?>
                                </span>
                            </div>
                        </div>
                        <p class="ai-insight">
                            <?php
                            if ($trendDiff > 10) echo "🌟 Тази седмица се чувстваш значително по-добре от миналата!";
                            elseif ($trendDiff > 3) echo "📈 Лек подем спрямо миналата седмица.";
                            elseif ($trendDiff >= -3) echo "➡️ Стабилно настроение — без голяма промяна.";
                            elseif ($trendDiff >= -10) echo "📉 Малко по-трудна седмица от миналата.";
                            else echo "💙 Тази седмица е по-предизвикателна. Не забравяй да се грижиш за себе си.";
                            ?>
                        </p>
                    </div>
                </div>

            </div>
        </section>
        <?php else: ?>
        <section class="card ai-section ai-section-empty">
            <div class="ai-icon">🧠</div>
            <h3>AI Анализ</h3>
            <p>Добави поне <strong>3 записа</strong> за да активираш AI анализа на настроението си.</p>
            <a href="index.php" class="primary-btn" style="margin-top:12px;">Добави запис →</a>
        </section>
        <?php endif; ?>

        <!-- ════════════════════════════════════════
             🏃 НАВИЦИ + КОРЕЛАЦИЯ С НАСТРОЕНИЕТО
             ════════════════════════════════════════ -->
        <section class="habits-section">
            <div class="habits-header">
                <div class="habits-header-left">
                    <div class="habits-icon">🏃</div>
                    <div>
                        <h2>Навици & Настроение</h2>
                        <p>Как навиците ти влияят на емоционалното ти състояние</p>
                    </div>
                </div>
                <a href="habits.php" class="primary-btn" style="font-size:0.875rem;padding:8px 18px;">
                    Управлявай навиците →
                </a>
            </div>

            <?php if (empty($userHabits)): ?>
            <div class="no-habits-msg">
                <div style="font-size:3rem;">🌱</div>
                <h3>Нямаш добавени навици</h3>
                <p>Добави навици и след няколко дни ще видиш как влияят на настроението ти.</p>
                <a href="habits.php" class="primary-btn">Добави първия си навик →</a>
            </div>

            <?php elseif (empty($habitCorrelations)): ?>
            <div class="no-habits-msg">
                <div style="font-size:3rem;">📊</div>
                <h3>Все още няма данни за корелация</h3>
                <p>Отбелязвай навиците си всеки ден — след няколко дни ще видиш корелацията.</p>
                <a href="habits.php" class="primary-btn">Отбележи днешните навици →</a>
            </div>

            <?php else: ?>
            <div class="correlation-grid">
                <?php foreach ($habitCorrelations as $corr):
                    $cardClass = $corr['diff'] > 5 ? 'positive' : ($corr['diff'] < -5 ? 'negative' : 'neutral');
                    $diffSign  = $corr['diff'] > 0 ? '+' : '';
                    // Скалираме баровете (score от -100 до +100 → 0-100%)
                    $withPct    = min(100, max(0, (int)(($corr['with_score'] + 100) / 2)));
                    $withoutPct = min(100, max(0, (int)(($corr['without_score'] + 100) / 2)));
                    $barColor   = $corr['diff'] > 5 ? '#34d399' : ($corr['diff'] < -5 ? '#f87171' : '#a78bfa');
                ?>
                <div class="correlation-card <?php echo $cardClass; ?>">
                    <div class="corr-header">
                        <span class="corr-icon"><?php echo htmlspecialchars($corr['icon']); ?></span>
                        <span class="corr-name"><?php echo htmlspecialchars($corr['name']); ?></span>
                        <span class="corr-diff <?php echo $cardClass; ?>">
                            <?php echo $diffSign . $corr['diff']; ?>
                        </span>
                    </div>
                    <div class="corr-bars">
                        <div class="corr-bar-row">
                            <span class="corr-bar-label">✅ С навика</span>
                            <div class="corr-bar-track">
                                <div class="corr-bar-fill"
                                     style="width:<?php echo $withPct; ?>%;background:<?php echo $barColor; ?>">
                                </div>
                            </div>
                            <span class="corr-bar-val">
                                <?php echo $corr['with_score'] > 0 ? '+' : ''; ?><?php echo $corr['with_score']; ?>
                            </span>
                        </div>
                        <div class="corr-bar-row">
                            <span class="corr-bar-label">❌ Без него</span>
                            <div class="corr-bar-track">
                                <div class="corr-bar-fill"
                                     style="width:<?php echo $withoutPct; ?>%;background:#e2e8f0">
                                </div>
                            </div>
                            <span class="corr-bar-val">
                                <?php echo $corr['without_score'] > 0 ? '+' : ''; ?><?php echo $corr['without_score']; ?>
                            </span>
                        </div>
                    </div>
                    <p class="corr-insight">
                        <?php
                        if ($corr['diff'] > 10) {
                            echo "🌟 " . htmlspecialchars($corr['name']) . " значително подобрява настроението ти!";
                        } elseif ($corr['diff'] > 3) {
                            echo "📈 " . htmlspecialchars($corr['name']) . " има позитивен ефект.";
                        } elseif ($corr['diff'] >= -3) {
                            echo "➡️ " . htmlspecialchars($corr['name']) . " засега няма голямо влияние.";
                        } else {
                            echo "🤔 Интересно — провери дали има друг фактор.";
                        }
                        echo " (" . $corr['with_cnt'] . " дни данни)";
                        ?>
                    </p>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>

    </main>

    <footer class="main-footer">
        MindTrack &copy; 2026
    </footer>
</div>

<script>
// ============================================================
// Chart.js конфигурация
// ============================================================

// Данни от PHP
const lineLabels = <?php echo $lineLabelsJson; ?>;
const lineScores = <?php echo $lineScoresJson; ?>;
const doughnutData = <?php echo $doughnutJson; ?>;

// Emoji етикети за Y оста
const moodLabels = {1: '😤 Стресиран', 2: '😢 Тъжен', 3: '😐 Неутрален', 4: '😊 Щастлив'};

// ── Линейна графика ──────────────────────────────────────────
<?php if (count($lineScores) > 0): ?>
const lineCtx = document.getElementById('lineChart').getContext('2d');

// Градиент под линията
const gradient = lineCtx.createLinearGradient(0, 0, 0, 260);
gradient.addColorStop(0, 'rgba(167, 139, 250, 0.35)');
gradient.addColorStop(1, 'rgba(167, 139, 250, 0.0)');

new Chart(lineCtx, {
    type: 'line',
    data: {
        labels: lineLabels,
        datasets: [{
            label: 'Настроение',
            data: lineScores,
            borderColor: '#7c3aed',
            backgroundColor: gradient,
            borderWidth: 2.5,
            pointBackgroundColor: lineScores.map(s => {
                if (s === 4) return '#34d399';
                if (s === 3) return '#a78bfa';
                if (s === 2) return '#60a5fa';
                return '#f87171';
            }),
            pointRadius: 5,
            pointHoverRadius: 7,
            tension: 0.4,
            fill: true,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: ctx => moodLabels[ctx.parsed.y] || ctx.parsed.y
                }
            }
        },
        scales: {
            y: {
                min: 0.5,
                max: 4.5,
                ticks: {
                    stepSize: 1,
                    color: document.documentElement.classList.contains('dark') ? '#94a3b8' : '#6b7280',
                    callback: val => moodLabels[val] || ''
                },
                grid: { color: document.documentElement.classList.contains('dark') ? 'rgba(148,163,184,0.10)' : 'rgba(124,58,237,0.07)' }
            },
            x: {
                grid: { display: false },
                ticks: {
                    maxRotation: 45,
                    font: { size: 11 },
                    color: document.documentElement.classList.contains('dark') ? '#94a3b8' : '#6b7280'
                }
            }
        }
    }
});
<?php endif; ?>

// ── Doughnut графика ─────────────────────────────────────────
<?php if ($totalEntries > 0): ?>
const doughnutCtx = document.getElementById('doughnutChart').getContext('2d');
new Chart(doughnutCtx, {
    type: 'doughnut',
    data: {
        labels: ['Щастлив', 'Неутрален', 'Тъжен', 'Стресиран'],
        datasets: [{
            data: doughnutData,
            backgroundColor: ['#34d399', '#a78bfa', '#60a5fa', '#f87171'],
            borderColor: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
            borderWidth: 5,
            borderRadius: 10,
            hoverOffset: 14,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '45%',
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: ctx => {
                        const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                        const pct = total > 0 ? Math.round(ctx.parsed / total * 100) : 0;
                        return ` ${ctx.label}: ${ctx.parsed} (${pct}%)`;
                    }
                }
            }
        }
    }
});
<?php endif; ?>

// ── Sentiment Trend Chart ────────────────────────
<?php if (count($sentScores) > 1): ?>
const sentLabels = <?php echo $sentLabelsJson; ?>;
const sentScores = <?php echo $sentScoresJson; ?>;

const sentCtx = document.getElementById('sentimentChart').getContext('2d');
const sentGradient = sentCtx.createLinearGradient(0, 0, 0, 260);
sentGradient.addColorStop(0, 'rgba(52, 211, 153, 0.3)');
sentGradient.addColorStop(0.5, 'rgba(167, 139, 250, 0.15)');
sentGradient.addColorStop(1, 'rgba(248, 113, 113, 0.05)');

new Chart(sentCtx, {
    type: 'line',
    data: {
        labels: sentLabels,
        datasets: [{
            label: 'Sentiment Score',
            data: sentScores,
            borderColor: sentScores.map(s =>
                s >= 40 ? '#34d399' : s >= 5 ? '#a78bfa' : s >= -30 ? '#60a5fa' : '#f87171'
            ),
            borderWidth: 2.5,
            backgroundColor: sentGradient,
            pointBackgroundColor: sentScores.map(s =>
                s >= 40 ? '#34d399' : s >= 5 ? '#a78bfa' : s >= -30 ? '#60a5fa' : '#f87171'
            ),
            pointRadius: 5,
            pointHoverRadius: 7,
            tension: 0.4,
            fill: true,
            segment: {
                borderColor: ctx => {
                    const v = ctx.p1.parsed.y;
                    return v >= 40 ? '#34d399' : v >= 5 ? '#a78bfa' : v >= -30 ? '#60a5fa' : '#f87171';
                }
            }
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: ctx => {
                        const v = ctx.parsed.y;
                        const label = v >= 40 ? '😊 Щастлив' : v >= 5 ? '😐 Неутрален' :
                                      v >= -30 ? '😢 Тъжен' : '😤 Стресиран';
                        return ` Score: ${v > 0 ? '+' : ''}${v} · ${label}`;
                    }
                }
            }
        },
        scales: {
            y: {
                min: -100, max: 100,
                ticks: {
                    callback: val => val > 0 ? `+${val}` : val,
                    stepSize: 25,
                    color: document.documentElement.classList.contains('dark') ? '#94a3b8' : '#6b7280'
                },
                grid: { color: document.documentElement.classList.contains('dark') ? 'rgba(148,163,184,0.10)' : 'rgba(124,58,237,0.07)' }
            },
            x: {
                grid: { display: false },
                ticks: {
                    maxRotation: 45,
                    font: { size: 11 },
                    color: document.documentElement.classList.contains('dark') ? '#94a3b8' : '#6b7280'
                }
            }
        }
    }
});
<?php endif; ?>

// ── Регистрирай всички графики за dark mode manager ──
window._mtCharts = [];
<?php if (count($lineScores) > 0): ?>
window._mtCharts.push(Chart.getChart('lineChart'));
<?php endif; ?>
<?php if ($totalEntries > 0): ?>
window._mtCharts.push(Chart.getChart('doughnutChart'));
<?php endif; ?>
<?php if (count($sentScores) > 1): ?>
window._mtCharts.push(Chart.getChart('sentimentChart'));
<?php endif; ?>

// Прилагане на текущата тема веднага след зареждане на графиките
if (typeof window._mtApplyTheme !== 'undefined') {
    window._mtApplyTheme(document.documentElement.classList.contains('dark'));
}
</script>

</body>
</html>