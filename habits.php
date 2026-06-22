<?php
require_once 'config.php';
require_once 'csrf.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id   = (int)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? '';
$success   = '';
$errors    = [];

$ICONS = ['✅','🏃','😴','📚','🧘','🚶','💪','🥗','💧','🎵','🌿','🎨','✍️','🧹','🐕'];

// ── Добавяне на навик ─────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_habit') {
    if (!csrf_verify()) { $errors[] = 'Невалидна заявка.'; }
    else {
        $name = trim($_POST['habit_name'] ?? '');
        $icon = $_POST['habit_icon'] ?? '✅';
        if (!in_array($icon, $ICONS)) $icon = '✅';

        if (mb_strlen($name, 'UTF-8') < 2) {
            $errors[] = 'Името трябва да е поне 2 символа.';
        } else {
            // Проверка за дубликат
            $chk = $pdo->prepare("SELECT id FROM habits WHERE user_id=:uid AND name=:name");
            $chk->execute([':uid' => $user_id, ':name' => $name]);
            if ($chk->fetch()) {
                $errors[] = 'Вече имаш навик с това име.';
            } else {
                $pdo->prepare("INSERT INTO habits (user_id, name, icon) VALUES (:uid, :name, :icon)")
                    ->execute([':uid' => $user_id, ':name' => $name, ':icon' => $icon]);
                $success = 'Навикът е добавен! ✅';
            }
        }
    }
}

// ── Изтриване на навик ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_habit') {
    if (csrf_verify()) {
        $hid = (int)($_POST['habit_id'] ?? 0);
        if ($hid > 0) {
            $pdo->prepare("DELETE FROM habits WHERE id=:id AND user_id=:uid")
                ->execute([':id' => $hid, ':uid' => $user_id]);
            $success = 'Навикът е изтрит.';
        }
    }
}

// ── Отбелязване на навик за деня ─────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_habit') {
    if (csrf_verify()) {
        $hid  = (int)($_POST['habit_id'] ?? 0);
        $date = $_POST['log_date'] ?? date('Y-m-d');

        // Проверяваме дали навикът принадлежи на потребителя
        $own = $pdo->prepare("SELECT id FROM habits WHERE id=:id AND user_id=:uid");
        $own->execute([':id' => $hid, ':uid' => $user_id]);
        if ($own->fetch()) {
            // Toggle — ако е отбелязан → махаме, ако не → добавяме
            $exists = $pdo->prepare("SELECT id FROM habit_logs WHERE habit_id=:hid AND log_date=:date");
            $exists->execute([':hid' => $hid, ':date' => $date]);
            if ($exists->fetch()) {
                $pdo->prepare("DELETE FROM habit_logs WHERE habit_id=:hid AND log_date=:date AND user_id=:uid")
                    ->execute([':hid' => $hid, ':date' => $date, ':uid' => $user_id]);
            } else {
                $pdo->prepare("INSERT IGNORE INTO habit_logs (habit_id, user_id, log_date) VALUES (:hid,:uid,:date)")
                    ->execute([':hid' => $hid, ':uid' => $user_id, ':date' => $date]);
            }
        }
        // Redirect за да избегнем resubmit
        header('Location: habits.php');
        exit;
    }
}

// ── Зареждаме навиците ────────────────────────────
$habitsStmt = $pdo->prepare("SELECT * FROM habits WHERE user_id=:uid ORDER BY created_at ASC");
$habitsStmt->execute([':uid' => $user_id]);
$habits = $habitsStmt->fetchAll(PDO::FETCH_ASSOC);

// Отбелязаните навици за днес
$today = date('Y-m-d');
$todayLogsStmt = $pdo->prepare(
    "SELECT habit_id FROM habit_logs WHERE user_id=:uid AND log_date=:date"
);
$todayLogsStmt->execute([':uid' => $user_id, ':date' => $today]);
$todayLogs = array_column($todayLogsStmt->fetchAll(PDO::FETCH_ASSOC), 'habit_id');

// Последните 7 дни за calendar view
$last7 = [];
for ($i = 6; $i >= 0; $i--) {
    $last7[] = date('Y-m-d', strtotime("-{$i} days"));
}

// Logs за последните 7 дни
$logsStmt = $pdo->prepare("
    SELECT habit_id, log_date FROM habit_logs
    WHERE user_id=:uid AND log_date >= :from
");
$logsStmt->execute([':uid' => $user_id, ':from' => $last7[0]]);
$weekLogs = [];
foreach ($logsStmt->fetchAll(PDO::FETCH_ASSOC) as $log) {
    $weekLogs[$log['habit_id']][$log['log_date']] = true;
}
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Навици – MindTrack</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="images/favicon.png">
    <link rel="manifest" href="manifest.json">
    <script src="darkmode.js"></script>
    <style>
        .habits-page { max-width: 860px; margin: 0 auto; }

        /* ── Hero ── */
        .habits-hero {
            background: linear-gradient(135deg, #2563eb, #7c3aed);
            border-radius: 24px;
            padding: 36px 40px;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            box-shadow: 0 20px 50px rgba(37,99,235,0.3);
        }

        .habits-hero h1 { font-size: 1.8rem; font-weight: 700; margin-bottom: 6px; }
        .habits-hero p  { font-size: 0.95rem; opacity: 0.85; }

        .hero-stats {
            display: flex;
            gap: 20px;
            flex-shrink: 0;
        }

        .hero-stat {
            text-align: center;
            background: rgba(255,255,255,0.15);
            border-radius: 14px;
            padding: 12px 18px;
            backdrop-filter: blur(4px);
        }

        .hero-stat-num  { font-size: 1.8rem; font-weight: 700; line-height: 1; }
        .hero-stat-label{ font-size: 0.75rem; opacity: 0.8; margin-top: 3px; }

        /* ── Днешни навици ── */
        .today-section {
            background: rgba(255,255,255,0.94);
            border-radius: 24px;
            padding: 28px 32px;
            box-shadow: 0 16px 40px rgba(15,23,42,0.10);
        }

        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .section-subtitle {
            font-size: 0.82rem;
            color: #9ca3af;
            margin-bottom: 20px;
        }

        .habits-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .habit-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            border-radius: 14px;
            border: 1.5px solid #e2e8f0;
            background: #f8fafc;
            transition: all 0.15s;
        }

        .habit-item.done {
            border-color: #bbf7d0;
            background: #f0fdf4;
        }

        .habit-toggle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 2px solid #e2e8f0;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.15s;
            flex-shrink: 0;
        }

        .habit-item.done .habit-toggle {
            border-color: #16a34a;
            background: #16a34a;
            color: #fff;
        }

        .habit-icon-display { font-size: 1.4rem; flex-shrink: 0; }

        .habit-name {
            flex: 1;
            font-size: 0.95rem;
            font-weight: 500;
            color: #0f172a;
        }

        .habit-item.done .habit-name {
            color: #15803d;
            text-decoration: line-through;
            text-decoration-color: #86efac;
        }

        .habit-week {
            display: flex;
            gap: 4px;
            flex-shrink: 0;
        }

        .week-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #e2e8f0;
            cursor: default;
        }

        .week-dot.filled { background: #34d399; }
        .week-dot.today  { background: #2563eb; }

        .delete-habit-btn {
            background: transparent;
            border: none;
            cursor: pointer;
            color: #d1d5db;
            font-size: 1rem;
            padding: 4px;
            border-radius: 6px;
            transition: color 0.15s;
            flex-shrink: 0;
        }

        .delete-habit-btn:hover { color: #dc2626; }

        /* ── Добавяне ── */
        .add-habit-section {
            background: rgba(255,255,255,0.94);
            border-radius: 24px;
            padding: 28px 32px;
            box-shadow: 0 16px 40px rgba(15,23,42,0.10);
        }

        .add-form {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .icon-picker {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .icon-option {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 2px solid #e2e8f0;
            background: #f8fafc;
            font-size: 1.2rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s;
        }

        .icon-option:hover { border-color: #2563eb; background: #eff6ff; }
        .icon-option.selected { border-color: #2563eb; background: #eff6ff; box-shadow: 0 0 0 3px rgba(37,99,235,0.15); }

        .add-row {
            display: flex;
            gap: 12px;
            align-items: flex-end;
        }

        .add-row .field-group { flex: 1; }

        .field-group { display: flex; flex-direction: column; gap: 6px; }
        .field-group label { font-size: 0.875rem; font-weight: 600; color: #374151; }
        .field-group input {
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            padding: 10px 14px;
            font-family: inherit;
            font-size: 0.95rem;
            background: #f8fafc;
            width: 100%;
            transition: border-color 0.15s;
        }
        .field-group input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.10);
            background: #fff;
        }

        /* Success/Error */
        .success-msg { background: #f0fdf4; border: 1px solid #bbf7d0; border-left: 4px solid #16a34a; color: #15803d; border-radius: 12px; padding: 12px 16px; font-size: 0.9rem; }
        .error-msg   { background: #fef2f2; border: 1px solid #fecaca; border-left: 4px solid #dc2626; color: #dc2626; border-radius: 12px; padding: 12px 16px; font-size: 0.9rem; }

        /* Dark mode */
        html.dark .today-section,
        html.dark .add-habit-section { background: rgba(30,27,75,0.85); border: 1px solid rgba(99,102,241,0.15); }
        html.dark .section-title { color: #e2e8f0; }
        html.dark .habit-item { background: rgba(15,23,42,0.6); border-color: rgba(99,102,241,0.15); }
        html.dark .habit-item.done { background: rgba(20,83,45,0.2); border-color: rgba(134,239,172,0.2); }
        html.dark .habit-name { color: #e2e8f0; }
        html.dark .habit-toggle { background: #0f172a; border-color: #334155; }
        html.dark .field-group label { color: #cbd5e1; }
        html.dark .field-group input { background: #0f172a; border-color: #334155; color: #e2e8f0; }
        html.dark .icon-option { background: #0f172a; border-color: #334155; }

        @media (max-width: 600px) {
            .habits-hero { flex-direction: column; padding: 24px; }
            .hero-stats { width: 100%; justify-content: space-around; }
            .add-row { flex-direction: column; }
        }
    </style>
</head>
<body>
<?php include 'emoji_layer.php'; ?>
<div class="page-wrapper">
    <header class="main-header">
        <div class="logo">
            <img src="images/favicon.png" alt="MindTrack" style="width:28px;height:28px;border-radius:8px;">
            <span class="logo-text">MindTrack</span>
        </div>
        <nav class="main-nav">
            <a href="index.php">Начало</a>
            <a href="view_entries.php">История</a>
            <a href="dashboard.php">Табло</a>
            <a href="habits.php" class="active">🏃 Навици</a>
            <a href="profile.php">👤 Профил</a>
            <span class="nav-user">Здравей, <?php echo htmlspecialchars($user_name); ?></span>
            <a href="logout.php">Изход</a>
            <button class="dark-toggle" id="darkToggleBtn" title="Превключи тема">
                <span id="darkToggleIcon">🌙</span>
            </button>
        </nav>
    </header>

    <main class="main-content">
        <div class="habits-page">

            <?php if ($success): ?>
            <div class="success-msg">✅ <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            <?php if (!empty($errors)): ?>
            <div class="error-msg">⚠️ <?php echo htmlspecialchars(implode(' ', $errors)); ?></div>
            <?php endif; ?>

            <!-- Hero -->
            <section class="habits-hero">
                <div>
                    <h1>🏃 Моите навици</h1>
                    <p>Проследявай ежедневните си навици и виж как влияят на настроението ти.</p>
                </div>
                <div class="hero-stats">
                    <div class="hero-stat">
                        <div class="hero-stat-num"><?php echo count($habits); ?></div>
                        <div class="hero-stat-label">Навика</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-num"><?php echo count($todayLogs); ?></div>
                        <div class="hero-stat-label">Днес ✅</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-num">
                            <?php echo count($habits) > 0
                                ? round(count($todayLogs) / count($habits) * 100)
                                : 0; ?>%
                        </div>
                        <div class="hero-stat-label">Изпълнени</div>
                    </div>
                </div>
            </section>

            <!-- Днешни навици -->
            <section class="today-section">
                <h2 class="section-title">Днешните навици</h2>
                <p class="section-subtitle">
                    <?php echo date('d.m.Y'); ?> — отбележи изпълнените навици за днес
                </p>

                <?php if (empty($habits)): ?>
                <p style="color:#9ca3af;text-align:center;padding:20px;">
                    Нямаш добавени навици. Добави първия си навик по-долу!
                </p>
                <?php else: ?>
                <div class="habits-list">
                    <?php foreach ($habits as $habit):
                        $isDone = in_array($habit['id'], $todayLogs);
                    ?>
                    <div class="habit-item <?php echo $isDone ? 'done' : ''; ?>">
                        <!-- Toggle форма -->
                        <form method="post" style="margin:0;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="toggle_habit">
                            <input type="hidden" name="habit_id" value="<?php echo $habit['id']; ?>">
                            <input type="hidden" name="log_date" value="<?php echo $today; ?>">
                            <button type="submit" class="habit-toggle" title="Отбележи">
                                <?php echo $isDone ? '✓' : ''; ?>
                            </button>
                        </form>

                        <span class="habit-icon-display"><?php echo htmlspecialchars($habit['icon']); ?></span>
                        <span class="habit-name"><?php echo htmlspecialchars($habit['name']); ?></span>

                        <!-- 7-дневен преглед -->
                        <div class="habit-week">
                            <?php foreach ($last7 as $day):
                                $isToday  = $day === $today;
                                $hasDot   = isset($weekLogs[$habit['id']][$day]);
                                $dotClass = $isToday ? 'today' : ($hasDot ? 'filled' : '');
                                $dayLabel = date('D', strtotime($day));
                            ?>
                            <div class="week-dot <?php echo $dotClass; ?>" title="<?php echo $dayLabel; ?>"></div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Изтриване -->
                        <form method="post" style="margin:0;"
                              onsubmit="return confirm('Изтрий навика \'<?php echo htmlspecialchars($habit['name']); ?>\'?')">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="delete_habit">
                            <input type="hidden" name="habit_id" value="<?php echo $habit['id']; ?>">
                            <button type="submit" class="delete-habit-btn" title="Изтрий">🗑️</button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>

            <!-- Добавяне на навик -->
            <section class="add-habit-section">
                <h2 class="section-title">Добави нов навик</h2>
                <p class="section-subtitle">Избери икона и дай име на навика</p>

                <form method="post" class="add-form" id="addHabitForm">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="add_habit">
                    <input type="hidden" name="habit_icon" id="selectedIcon" value="✅">

                    <div>
                        <label style="font-size:0.875rem;font-weight:600;color:#374151;display:block;margin-bottom:8px;">
                            Избери икона
                        </label>
                        <div class="icon-picker">
                            <?php foreach ($ICONS as $ico): ?>
                            <button type="button"
                                    class="icon-option <?php echo $ico === '✅' ? 'selected' : ''; ?>"
                                    data-icon="<?php echo $ico; ?>"
                                    onclick="selectIcon(this)">
                                <?php echo $ico; ?>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="add-row">
                        <div class="field-group">
                            <label for="habit_name">Име на навика</label>
                            <input type="text" name="habit_name" id="habit_name"
                                   placeholder="напр. Сън 8 часа, Спорт, Четене..."
                                   maxlength="50" required>
                        </div>
                        <button type="submit" class="primary-btn" style="white-space:nowrap;">
                            Добави →
                        </button>
                    </div>
                </form>
            </section>

        </div>
    </main>

    <footer class="main-footer">MindTrack &copy; 2026</footer>
</div>

<script src="script.js"></script>
<script>
function selectIcon(btn) {
    document.querySelectorAll('.icon-option').forEach(b => b.classList.remove('selected'));
    btn.classList.add('selected');
    document.getElementById('selectedIcon').value = btn.dataset.icon;
}
</script>
</body>
</html>
