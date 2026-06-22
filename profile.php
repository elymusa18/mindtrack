<?php
require_once 'config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id   = (int)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? '';
$success   = '';
$errors    = [];

// ── Зареждаме потребителя ─────────────────────────
$stmtUser = $pdo->prepare("SELECT id, name, email, created_at FROM users WHERE id = :uid");
$stmtUser->execute([':uid' => $user_id]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: logout.php');
    exit;
}

// ── Статистики ────────────────────────────────────
$stmtStats = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(mood = 'happy') as happy,
        SUM(mood = 'neutral') as neutral,
        SUM(mood = 'sad') as sad,
        SUM(mood = 'stressed') as stressed,
        AVG(sentiment_score) as avg_score,
        MIN(entry_date) as first_entry,
        MAX(entry_date) as last_entry
    FROM mood_entries WHERE user_id = :uid
");
$stmtStats->execute([':uid' => $user_id]);
$stats = $stmtStats->fetch(PDO::FETCH_ASSOC);

// Streak
$streakStmt = $pdo->prepare("SELECT DISTINCT entry_date FROM mood_entries WHERE user_id = :uid ORDER BY entry_date DESC");
$streakStmt->execute([':uid' => $user_id]);
$streakDates = $streakStmt->fetchAll(PDO::FETCH_COLUMN);
$streak = 0;
$today  = new DateTime();
foreach ($streakDates as $i => $d) {
    $expected = (clone $today)->modify("-{$i} days")->format('Y-m-d');
    if ($d === $expected) $streak++;
    else break;
}

// ── Обработка на форми ────────────────────────────
$action = $_POST['action'] ?? '';

// Смяна на име
if ($action === 'update_name') {
    $newName = trim($_POST['name'] ?? '');
    if (!preg_match('/^[A-Za-zА-Яа-я\s]{2,50}$/u', $newName)) {
        $errors['name'] = 'Името трябва да е между 2 и 50 букви.';
    } else {
        $pdo->prepare("UPDATE users SET name = :name WHERE id = :uid")
            ->execute([':name' => $newName, ':uid' => $user_id]);
        $_SESSION['user_name'] = $newName;
        $user['name'] = $newName;
        $user_name    = $newName;
        $success = 'Името е обновено успешно! ✅';
    }
}

// Смяна на парола
if ($action === 'update_password') {
    $currentPw  = $_POST['current_password'] ?? '';
    $newPw      = $_POST['new_password'] ?? '';
    $confirmPw  = $_POST['confirm_password'] ?? '';

    $stmtPw = $pdo->prepare("SELECT password_hash FROM users WHERE id = :uid");
    $stmtPw->execute([':uid' => $user_id]);
    $hash = $stmtPw->fetchColumn();

    if (!password_verify($currentPw, $hash)) {
        $errors['password'] = 'Текущата парола е грешна.';
    } elseif (!preg_match('/^(?=.*[A-Za-zА-Яа-я])(?=.*\d).{6,}$/u', $newPw)) {
        $errors['password'] = 'Новата парола трябва да е поне 6 символа с букви и цифри.';
    } elseif ($newPw !== $confirmPw) {
        $errors['password'] = 'Новите пароли не съвпадат.';
    } else {
        $newHash = password_hash($newPw, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :uid")
            ->execute([':hash' => $newHash, ':uid' => $user_id]);
        $success = 'Паролата е сменена успешно! ✅';
    }
}

// Изтриване на акаунт
if ($action === 'delete_account') {
    $confirmPw = $_POST['delete_password'] ?? '';
    $stmtPw = $pdo->prepare("SELECT password_hash FROM users WHERE id = :uid");
    $stmtPw->execute([':uid' => $user_id]);
    $hash = $stmtPw->fetchColumn();

    if (!password_verify($confirmPw, $hash)) {
        $errors['delete'] = 'Грешна парола. Акаунтът не е изтрит.';
    } else {
        $pdo->prepare("DELETE FROM mood_entries WHERE user_id = :uid")->execute([':uid' => $user_id]);
        $pdo->prepare("DELETE FROM users WHERE id = :uid")->execute([':uid' => $user_id]);
        session_destroy();
        header('Location: index.php');
        exit;
    }
}

// Топ настроение
$topMood = 'happy';
$topCount = 0;
foreach (['happy', 'neutral', 'sad', 'stressed'] as $m) {
    if (($stats[$m] ?? 0) > $topCount) {
        $topCount = $stats[$m];
        $topMood  = $m;
    }
}
$moodEmojis  = ['happy' => '😊', 'neutral' => '😐', 'sad' => '😢', 'stressed' => '😤'];
$moodLabels  = ['happy' => 'Щастлив', 'neutral' => 'Неутрален', 'sad' => 'Тъжен', 'stressed' => 'Стресиран'];
$avgScore    = $stats['avg_score'] !== null ? round($stats['avg_score']) : null;
$memberSince = $user['created_at'] ? date('d.m.Y', strtotime($user['created_at'])) : '—';
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профил – MindTrack</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="images/favicon.png">
    <link rel="manifest" href="manifest.json">
    <script src="darkmode.js"></script>
    <style>
        /* ═══════════════════════════════
           PROFILE PAGE STYLES
           ═══════════════════════════════ */

        .profile-grid {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 24px;
            align-items: start;
        }

        @media (max-width: 768px) {
            .profile-grid { grid-template-columns: 1fr; }
        }

        /* ── Sidebar ── */
        .profile-sidebar {
            background: rgba(255,255,255,0.94);
            border-radius: 24px;
            padding: 32px 24px;
            box-shadow: 0 20px 60px rgba(15,23,42,0.12);
            text-align: center;
            position: sticky;
            top: 20px;
        }

        .profile-avatar {
            width: 88px;
            height: 88px;
            border-radius: 50%;
            background: linear-gradient(135deg, #2563eb, #7c3aed);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            font-weight: 700;
            color: #fff;
            margin: 0 auto 16px;
            box-shadow: 0 8px 24px rgba(37,99,235,0.3);
        }

        .profile-name {
            font-size: 1.2rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .profile-email {
            font-size: 0.85rem;
            color: #9ca3af;
            margin-bottom: 20px;
        }

        .profile-since {
            font-size: 0.78rem;
            color: #9ca3af;
            background: #f8fafc;
            border-radius: 999px;
            padding: 4px 12px;
            display: inline-block;
            margin-bottom: 24px;
        }

        .profile-mini-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 24px;
        }

        .mini-stat {
            background: #f8fafc;
            border-radius: 14px;
            padding: 12px 8px;
            text-align: center;
        }

        .mini-stat-number {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2563eb;
            line-height: 1;
        }

        .mini-stat-label {
            font-size: 0.7rem;
            color: #9ca3af;
            margin-top: 3px;
        }

        .mini-stat-streak .mini-stat-number {
            background: linear-gradient(135deg, #ea580c, #f97316);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .profile-nav {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .profile-nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 500;
            color: #374151;
            cursor: pointer;
            transition: all 0.15s;
            border: none;
            background: transparent;
            width: 100%;
            text-align: left;
            font-family: inherit;
            text-decoration: none;
        }

        .profile-nav-item:hover {
            background: #f0f9ff;
            color: #2563eb;
            text-decoration: none;
        }

        .profile-nav-item.active {
            background: #eff6ff;
            color: #2563eb;
            font-weight: 600;
        }

        .profile-nav-item.danger:hover {
            background: #fef2f2;
            color: #dc2626;
        }

        /* ── Main content ── */
        .profile-main {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .profile-section {
            background: rgba(255,255,255,0.94);
            border-radius: 24px;
            padding: 32px 36px;
            box-shadow: 0 20px 60px rgba(15,23,42,0.10);
        }

        .profile-section-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid #f1f5f9;
        }

        .profile-section-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .icon-blue   { background: #dbeafe; }
        .icon-purple { background: #ede9fe; }
        .icon-green  { background: #dcfce7; }
        .icon-red    { background: #fee2e2; }
        .icon-orange { background: #ffedd5; }

        .profile-section-header h2 {
            font-size: 1.1rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 2px;
        }

        .profile-section-header p {
            font-size: 0.82rem;
            color: #9ca3af;
        }

        /* ── Form fields ── */
        .profile-form {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .profile-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .profile-field label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
        }

        .profile-field input {
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            padding: 10px 14px;
            font-family: inherit;
            font-size: 0.95rem;
            background: #f8fafc;
            transition: border-color 0.15s, box-shadow 0.15s;
            width: 100%;
            margin-top: 0;
        }

        .profile-field input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.10);
            background: #fff;
        }

        .profile-field input[readonly] {
            background: #f1f5f9;
            color: #94a3b8;
            cursor: not-allowed;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            padding-top: 4px;
        }

        /* ── Success / Error messages ── */
        .success-msg {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-left: 4px solid #16a34a;
            color: #15803d;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 0.9rem;
            margin-bottom: 16px;
        }

        .error-msg {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-left: 4px solid #dc2626;
            color: #dc2626;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 0.9rem;
            margin-bottom: 16px;
        }

        /* ── Stats section ── */
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {
            .stats-overview { grid-template-columns: repeat(2, 1fr); }
        }

        .stat-overview-card {
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 16px;
            padding: 16px 12px;
            text-align: center;
        }

        .stat-overview-emoji {
            font-size: 1.6rem;
            margin-bottom: 6px;
        }

        .stat-overview-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1;
        }

        .stat-overview-label {
            font-size: 0.75rem;
            color: #9ca3af;
            margin-top: 4px;
        }

        /* ── Danger zone ── */
        .danger-zone {
            border: 1.5px solid #fecaca;
            background: #fff5f5;
        }

        .danger-zone .profile-section-header {
            border-bottom-color: #fecaca;
        }

        .danger-warning {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 0.875rem;
            color: #b91c1c;
            margin-bottom: 16px;
            line-height: 1.5;
        }

        .delete-btn {
            padding: 10px 24px;
            border-radius: 999px;
            border: 1.5px solid #dc2626;
            background: transparent;
            color: #dc2626;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            font-family: inherit;
            transition: all 0.15s;
        }

        .delete-btn:hover {
            background: #dc2626;
            color: #fff;
        }

        /* ── Dark mode additions ── */
        html.dark .profile-sidebar,
        html.dark .profile-section {
            background: rgba(30,27,75,0.85);
            border: 1px solid rgba(99,102,241,0.15);
        }

        html.dark .profile-name { color: #e2e8f0; }
        html.dark .profile-email,
        html.dark .profile-since { color: #64748b; }

        html.dark .mini-stat,
        html.dark .stat-overview-card {
            background: rgba(15,23,42,0.6);
            border-color: rgba(99,102,241,0.15);
        }

        html.dark .stat-overview-number { color: #e2e8f0; }

        html.dark .profile-section-header {
            border-bottom-color: rgba(99,102,241,0.15);
        }

        html.dark .profile-section-header h2 { color: #e2e8f0; }

        html.dark .profile-field label { color: #cbd5e1; }

        html.dark .profile-field input {
            background: #0f172a;
            border-color: #334155;
            color: #e2e8f0;
        }

        html.dark .profile-field input:focus {
            border-color: #6366f1;
            background: #1e293b;
        }

        html.dark .profile-field input[readonly] {
            background: #1e293b;
            color: #475569;
        }

        html.dark .profile-nav-item {
            color: #cbd5e1;
        }

        html.dark .profile-nav-item:hover,
        html.dark .profile-nav-item.active {
            background: rgba(99,102,241,0.15);
            color: #a5b4fc;
        }

        html.dark .danger-zone {
            border-color: rgba(220,38,38,0.3);
            background: rgba(127,29,29,0.15);
        }

        html.dark .danger-zone .profile-section-header {
            border-bottom-color: rgba(220,38,38,0.2);
        }

        html.dark .danger-warning {
            background: rgba(127,29,29,0.2);
            border-color: rgba(220,38,38,0.3);
            color: #fca5a5;
        }
    </style>
</head>
<body>
<?php include 'emoji_layer.php'; ?>
<div class="page-wrapper">

    <!-- HEADER -->
    <header class="main-header">
        <div class="logo">
            <img src="images/favicon.png" alt="MindTrack" style="width:28px;height:28px;border-radius:8px;">
            <span class="logo-text">MindTrack</span>
        </div>
        <nav class="main-nav">
            <a href="index.php">Начало</a>
            <a href="view_entries.php">История</a>
            <a href="dashboard.php">Табло</a>
            <a href="profile.php" class="active">👤 Профил</a>
            <span class="nav-user">Здравей, <?php echo htmlspecialchars($user_name); ?></span>
            <a href="logout.php">Изход</a>
            <button class="dark-toggle" id="darkToggleBtn" title="Превключи тема">
                <span id="darkToggleIcon">🌙</span>
            </button>
        </nav>
    </header>

    <main class="main-content">

        <?php if ($success): ?>
        <div class="success-msg">✅ <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div class="profile-grid">

            <!-- ══ SIDEBAR ══ -->
            <aside class="profile-sidebar">
                <!-- Аватар -->
                <div class="profile-avatar">
                    <?php echo mb_strtoupper(mb_substr($user['name'], 0, 1, 'UTF-8'), 'UTF-8'); ?>
                </div>
                <div class="profile-name"><?php echo htmlspecialchars($user['name']); ?></div>
                <div class="profile-email"><?php echo htmlspecialchars($user['email']); ?></div>
                <div class="profile-since">📅 Член от <?php echo $memberSince; ?></div>

                <!-- Мини статистики -->
                <div class="profile-mini-stats">
                    <div class="mini-stat">
                        <div class="mini-stat-number"><?php echo (int)($stats['total'] ?? 0); ?></div>
                        <div class="mini-stat-label">Записа</div>
                    </div>
                    <div class="mini-stat mini-stat-streak">
                        <div class="mini-stat-number"><?php echo $streak; ?>🔥</div>
                        <div class="mini-stat-label">Streak</div>
                    </div>
                    <div class="mini-stat">
                        <div class="mini-stat-number"><?php echo $moodEmojis[$topMood]; ?></div>
                        <div class="mini-stat-label"><?php echo $moodLabels[$topMood]; ?></div>
                    </div>
                    <div class="mini-stat">
                        <div class="mini-stat-number" style="font-size:1rem;">
                            <?php echo $avgScore !== null ? ($avgScore > 0 ? '+' : '') . $avgScore : '—'; ?>
                        </div>
                        <div class="mini-stat-label">Avg Score</div>
                    </div>
                </div>

                <!-- Навигация -->
                <nav class="profile-nav">
                    <a href="index.php" class="profile-nav-item">📝 Нов запис</a>
                    <a href="view_entries.php" class="profile-nav-item">📋 История</a>
                    <a href="dashboard.php" class="profile-nav-item">📊 Табло</a>
                    <a href="export.php?format=csv" class="profile-nav-item">📥 Изтегли данните</a>
                    <a href="logout.php" class="profile-nav-item danger">🚪 Изход</a>
                </nav>
            </aside>

            <!-- ══ MAIN ══ -->
            <div class="profile-main">

                <!-- Статистики -->
                <section class="profile-section">
                    <div class="profile-section-header">
                        <div class="profile-section-icon icon-purple">📊</div>
                        <div>
                            <h2>Статистики</h2>
                            <p>Обобщение на всички твои записи</p>
                        </div>
                    </div>
                    <div class="stats-overview">
                        <div class="stat-overview-card">
                            <div class="stat-overview-emoji">😊</div>
                            <div class="stat-overview-number"><?php echo (int)($stats['happy'] ?? 0); ?></div>
                            <div class="stat-overview-label">Щастлив</div>
                        </div>
                        <div class="stat-overview-card">
                            <div class="stat-overview-emoji">😐</div>
                            <div class="stat-overview-number"><?php echo (int)($stats['neutral'] ?? 0); ?></div>
                            <div class="stat-overview-label">Неутрален</div>
                        </div>
                        <div class="stat-overview-card">
                            <div class="stat-overview-emoji">😢</div>
                            <div class="stat-overview-number"><?php echo (int)($stats['sad'] ?? 0); ?></div>
                            <div class="stat-overview-label">Тъжен</div>
                        </div>
                        <div class="stat-overview-card">
                            <div class="stat-overview-emoji">😤</div>
                            <div class="stat-overview-number"><?php echo (int)($stats['stressed'] ?? 0); ?></div>
                            <div class="stat-overview-label">Стресиран</div>
                        </div>
                    </div>
                    <?php if ($stats['first_entry']): ?>
                    <p style="font-size:0.85rem;color:#9ca3af;text-align:center;">
                        Първи запис: <strong><?php echo date('d.m.Y', strtotime($stats['first_entry'])); ?></strong>
                        &nbsp;·&nbsp;
                        Последен: <strong><?php echo date('d.m.Y', strtotime($stats['last_entry'])); ?></strong>
                    </p>
                    <?php endif; ?>
                </section>

                <!-- Смяна на име -->
                <section class="profile-section">
                    <div class="profile-section-header">
                        <div class="profile-section-icon icon-blue">✏️</div>
                        <div>
                            <h2>Промени името си</h2>
                            <p>Актуализирай как се показваш в приложението</p>
                        </div>
                    </div>
                    <?php if (!empty($errors['name'])): ?>
                        <div class="error-msg">⚠️ <?php echo htmlspecialchars($errors['name']); ?></div>
                    <?php endif; ?>
                    <form method="post" class="profile-form">
                        <input type="hidden" name="action" value="update_name">
                        <div class="profile-field">
                            <label for="name">Ново име</label>
                            <input type="text" name="name" id="name"
                                   value="<?php echo htmlspecialchars($user['name']); ?>"
                                   placeholder="Твоето име" required>
                        </div>
                        <div class="profile-field">
                            <label>Имейл</label>
                            <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="primary-btn">Запази промените →</button>
                        </div>
                    </form>
                </section>

                <!-- Смяна на парола -->
                <section class="profile-section">
                    <div class="profile-section-header">
                        <div class="profile-section-icon icon-green">🔒</div>
                        <div>
                            <h2>Смяна на парола</h2>
                            <p>Препоръчваме парола с букви, цифри и символи</p>
                        </div>
                    </div>
                    <?php if (!empty($errors['password'])): ?>
                        <div class="error-msg">⚠️ <?php echo htmlspecialchars($errors['password']); ?></div>
                    <?php endif; ?>
                    <form method="post" class="profile-form">
                        <input type="hidden" name="action" value="update_password">
                        <div class="profile-field">
                            <label for="current_password">Текуща парола</label>
                            <input type="password" name="current_password" id="current_password"
                                   placeholder="••••••••" required>
                        </div>
                        <div class="profile-field">
                            <label for="new_password">Нова парола</label>
                            <input type="password" name="new_password" id="new_password"
                                   placeholder="Поне 6 символа с букви и цифри" required>
                        </div>
                        <div class="profile-field">
                            <label for="confirm_password">Потвърди новата парола</label>
                            <input type="password" name="confirm_password" id="confirm_password"
                                   placeholder="••••••••" required>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="primary-btn">Смени паролата →</button>
                        </div>
                    </form>
                </section>

                <!-- Danger zone -->
                <section class="profile-section danger-zone">
                    <div class="profile-section-header">
                        <div class="profile-section-icon icon-red">⚠️</div>
                        <div>
                            <h2>Изтриване на акаунт</h2>
                            <p>Това действие е необратимо</p>
                        </div>
                    </div>
                    <?php if (!empty($errors['delete'])): ?>
                        <div class="error-msg">⚠️ <?php echo htmlspecialchars($errors['delete']); ?></div>
                    <?php endif; ?>
                    <div class="danger-warning">
                        ⚠️ Изтриването на акаунта ще премахне <strong>всички твои записи завинаги</strong>.
                        Това действие не може да бъде отменено. Препоръчваме първо да изтеглиш данните си като CSV.
                    </div>
                    <form method="post" class="profile-form">
                        <input type="hidden" name="action" value="delete_account">
                        <div class="profile-field">
                            <label for="delete_password">Въведи паролата си за потвърждение</label>
                            <input type="password" name="delete_password" id="delete_password"
                                   placeholder="Паролата ти" required>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="delete-btn"
                                    onclick="return confirm('Сигурна ли си? Всички записи ще бъдат изтрити завинаги!')">
                                🗑️ Изтрий акаунта
                            </button>
                        </div>
                    </form>
                </section>

            </div>
        </div>
    </main>

    <footer class="main-footer">MindTrack &copy; 2026</footer>
</div>
<script src="script.js"></script>
</body>
</html>
